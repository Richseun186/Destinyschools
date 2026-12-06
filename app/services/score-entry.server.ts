import { prisma } from "~/db.server";
import { resultsLocked } from "./errors.server";

/** [studentId => [componentId => raw score]] submitted from the entry grid. */
export type ScoreGrid = Record<string, Record<string, string | number | null>>;

export interface StoreResult {
  stored: number;
  errors: Record<string, string>;
}

/** Port of App\Services\ScoreEntryService. */
export class ScoreEntryService {
  /** Locate (or create) the result sheet for a class-subject-term. */
  async ensureSheet(
    classId: number,
    subjectId: number,
    sessionId: number,
    termId: number,
    teacherId?: number | null,
  ) {
    let resolvedTeacherId = teacherId ?? null;
    if (resolvedTeacherId == null) {
      const classSubject = await prisma.classSubject.findFirst({
        where: { schoolClassId: classId, subjectId },
        select: { teacherId: true },
      });
      resolvedTeacherId = classSubject?.teacherId ?? null;
    }

    return prisma.resultSheet.upsert({
      where: {
        schoolClassId_subjectId_termId: { schoolClassId: classId, subjectId, termId },
      },
      create: {
        schoolClassId: classId,
        subjectId,
        termId,
        academicSessionId: sessionId,
        teacherId: resolvedTeacherId,
        status: "draft",
      },
      update: {},
    });
  }

  /**
   * Persist a bulk entry grid. Validates every cell first (all-or-nothing),
   * then writes the accepted rows inside a transaction.
   */
  async store(
    sheet: { id: number; subjectId: number; termId: number; schoolClassId: number; academicSessionId: number; status: string },
    grid: ScoreGrid,
    actorId: number,
  ): Promise<StoreResult> {
    if (sheet.status === "published") {
      const subject = await prisma.subject.findUnique({
        where: { id: sheet.subjectId },
        select: { name: true },
      });
      throw resultsLocked(subject?.name);
    }

    const components = await prisma.assessmentComponent.findMany({
      select: { id: true, maxScore: true },
    });
    const maxByComponent = new Map(components.map((c) => [c.id, c.maxScore]));

    const students = await prisma.student.findMany({
      where: { schoolClassId: sheet.schoolClassId, status: "active" },
      select: { id: true },
    });
    const studentIdSet = new Set(students.map((s) => s.id));

    const errors: Record<string, string> = {};
    const rows: Array<{
      studentId: number;
      componentId: number;
      score: number;
      maxScore: number;
    }> = [];

    for (const [studentIdRaw, componentScores] of Object.entries(grid)) {
      const studentId = Number(studentIdRaw);
      if (!studentIdSet.has(studentId)) continue;

      for (const [componentIdRaw, score] of Object.entries(componentScores ?? {})) {
        if (score === null || score === "") continue;

        const componentId = Number(componentIdRaw);
        const max = maxByComponent.get(componentId) ?? 0;
        const value = typeof score === "number" ? score : Number(score);

        if (Number.isNaN(value)) {
          errors[`grid.${studentId}.${componentId}`] = "Score must be a number.";
          continue;
        }

        if (value < 0 || value > max) {
          errors[`grid.${studentId}.${componentId}`] = `Score must be between 0 and ${max}.`;
          continue;
        }

        rows.push({ studentId, componentId, score: value, maxScore: max });
      }
    }

    if (Object.keys(errors).length > 0) {
      return { stored: 0, errors };
    }

    const totalObtainable = components.reduce((sum, c) => sum + c.maxScore, 0);
    let stored = 0;

    await prisma.$transaction(async (tx) => {
      for (const row of rows) {
        await tx.score.upsert({
          where: {
            studentId_subjectId_termId_assessmentComponentId: {
              studentId: row.studentId,
              subjectId: sheet.subjectId,
              termId: sheet.termId,
              assessmentComponentId: row.componentId,
            },
          },
          create: {
            studentId: row.studentId,
            subjectId: sheet.subjectId,
            termId: sheet.termId,
            assessmentComponentId: row.componentId,
            schoolClassId: sheet.schoolClassId,
            academicSessionId: sheet.academicSessionId,
            score: row.score,
            maxScore: row.maxScore,
            enteredBy: actorId,
          },
          update: {
            schoolClassId: sheet.schoolClassId,
            academicSessionId: sheet.academicSessionId,
            score: row.score,
            maxScore: row.maxScore,
            enteredBy: actorId,
          },
        });
        stored += 1;
      }

      await tx.resultSheet.update({
        where: { id: sheet.id },
        data: { totalObtainable },
      });
    });

    return { stored, errors };
  }
}

export function defaultScoreEntryService(): ScoreEntryService {
  return new ScoreEntryService();
}
