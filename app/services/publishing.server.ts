import { prisma } from "~/db.server";
import { logActivity, notifyUser } from "./activity.server";
import { invalidTransition } from "./errors.server";
import {
  ResultComputationService,
  defaultResultComputationService,
} from "./result-computation.server";

const RESULT_SHEET = "result-sheet";

/** Port of App\Services\PublishingService (draft → submitted → approved → published). */
export class PublishingService {
  constructor(
    private computation: ResultComputationService = defaultResultComputationService(),
  ) {}

  /** Teacher marks a sheet as submitted for review. */
  async submit(sheetId: number, actorId: number) {
    const sheet = await prisma.resultSheet.findUniqueOrThrow({ where: { id: sheetId } });
    if (sheet.status !== "draft") {
      throw invalidTransition(sheet.status, "submitted");
    }

    await this.computation.computeSubjectResults(
      sheet.schoolClassId,
      sheet.academicSessionId,
      sheet.termId,
    );

    const updated = await prisma.resultSheet.update({
      where: { id: sheetId },
      data: { status: "submitted", submittedAt: new Date() },
    });

    await this.log("submitted results", updated, actorId);
    return updated;
  }

  /** Admin approves a submitted sheet. */
  async approve(sheetId: number, actorId: number) {
    const sheet = await prisma.resultSheet.findUniqueOrThrow({ where: { id: sheetId } });
    if (sheet.status !== "submitted") {
      throw invalidTransition(sheet.status, "approved");
    }

    const updated = await prisma.resultSheet.update({
      where: { id: sheetId },
      data: { status: "approved", approvedBy: actorId, approvedAt: new Date() },
    });

    await this.log("approved results", updated, actorId);
    return updated;
  }

  /** Admin publishes an approved sheet. */
  async publishSheet(sheetId: number, actorId: number) {
    const sheet = await prisma.resultSheet.findUniqueOrThrow({ where: { id: sheetId } });
    if (sheet.status !== "approved") {
      throw invalidTransition(sheet.status, "published");
    }

    const updated = await prisma.resultSheet.update({
      where: { id: sheetId },
      data: { status: "published", publishedBy: actorId, publishedAt: new Date() },
    });

    await this.log("published results", updated, actorId);
    return updated;
  }

  /**
   * Publish every approved sheet for a class/term and release term results.
   * Returns the number of sheets newly published.
   */
  async publishTerm(
    classId: number,
    sessionId: number,
    termId: number,
    actorId: number,
  ): Promise<number> {
    const sheets = await prisma.resultSheet.findMany({
      where: { schoolClassId: classId, academicSessionId: sessionId, termId },
    });

    const incomplete = sheets.some(
      (s) => s.status !== "approved" && s.status !== "published",
    );

    if (sheets.length === 0 || incomplete) {
      throw invalidTransition("incomplete", "published");
    }

    // Ensure subject + term results exist before releasing the term.
    await this.computation.computeClassResults(classId, sessionId, termId);

    const published = await prisma.$transaction(async (tx) => {
      let count = 0;
      for (const sheet of sheets) {
        if (sheet.status !== "published") {
          await tx.resultSheet.update({
            where: { id: sheet.id },
            data: { status: "published", publishedBy: actorId, publishedAt: new Date() },
          });
          await this.log("published results", sheet, actorId);
          count += 1;
        }
      }

      await tx.termResult.updateMany({
        where: { schoolClassId: classId, academicSessionId: sessionId, termId },
        data: { status: "published", publishedBy: actorId, publishedAt: new Date() },
      });

      return count;
    });

    await this.notifyRecipients(classId, sessionId, termId);
    return published;
  }

  /** Admin unlocks a published sheet so it can be edited again (audited). */
  async unlock(sheetId: number, actorId: number, reason: string) {
    const sheet = await prisma.resultSheet.findUniqueOrThrow({ where: { id: sheetId } });
    if (sheet.status !== "published") {
      throw invalidTransition(sheet.status, "approved");
    }

    const updated = await prisma.resultSheet.update({
      where: { id: sheetId },
      data: { status: "approved", unlockedAt: new Date(), unlockReason: reason },
    });

    await this.log("unlocked published results", updated, actorId, { reason });
    return updated;
  }

  /** Replaces NotifyStudentsOfPublishedResults: notify students + guardians. */
  private async notifyRecipients(
    classId: number,
    sessionId: number,
    termId: number,
  ): Promise<void> {
    const [schoolClass, session, term, students] = await Promise.all([
      prisma.schoolClass.findUniqueOrThrow({ where: { id: classId } }),
      prisma.academicSession.findUniqueOrThrow({ where: { id: sessionId } }),
      prisma.term.findUniqueOrThrow({ where: { id: termId } }),
      prisma.student.findMany({
        where: { schoolClassId: classId, status: "active" },
        include: { user: true, guardians: true },
      }),
    ]);

    const classLabel = [schoolClass.name, schoolClass.section].filter(Boolean).join(" ");

    const recipients = new Set<number>();
    for (const student of students) {
      if (student.user) recipients.add(student.user.id);
      for (const guardian of student.guardians) recipients.add(guardian.userId);
    }

    const data = {
      title: "Results published",
      schoolClassId: classId,
      academicSessionId: sessionId,
      termId,
      message: `Results for ${classLabel} (${term.name}) are now available.`,
    };

    for (const userId of recipients) {
      await notifyUser(userId, "results-published", data);
    }
  }

  private async log(
    description: string,
    sheet: { id: number; schoolClassId: number; subjectId: number; termId: number },
    actorId: number,
    properties: Record<string, unknown> = {},
  ): Promise<void> {
    await logActivity({
      logName: RESULT_SHEET,
      description,
      subjectType: "ResultSheet",
      subjectId: sheet.id,
      causerId: actorId,
      properties: {
        class_id: sheet.schoolClassId,
        subject_id: sheet.subjectId,
        term_id: sheet.termId,
        ...properties,
      },
    });
  }
}

export function defaultPublishingService(): PublishingService {
  return new PublishingService();
}
