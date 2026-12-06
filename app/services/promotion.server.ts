import { prisma } from "~/db.server";
import { logActivity } from "./activity.server";

/** Port of App\Services\StudentPromotionService. */
export class StudentPromotionService {
  /** Promote a batch of students to a new class. Returns the number promoted. */
  async promote(
    studentIds: number[],
    toClassId: number | null,
    sessionId: number | null,
    actorId: number,
    remarks?: string | null,
  ): Promise<number> {
    if (studentIds.length === 0) return 0;

    const students = await prisma.student.findMany({
      where: { id: { in: studentIds } },
    });

    let promoted = 0;

    await prisma.$transaction(async (tx) => {
      for (const student of students) {
        const fromClassId = student.schoolClassId;

        await tx.studentPromotion.create({
          data: {
            studentId: student.id,
            fromClassId,
            toClassId,
            academicSessionId: sessionId,
            promotedBy: actorId,
            remarks: remarks ?? null,
            promotedAt: new Date(),
          },
        });

        await tx.student.update({
          where: { id: student.id },
          data: { schoolClassId: toClassId },
        });

        promoted += 1;

        await logActivity({
          logName: "student",
          description: "promoted student",
          subjectType: "Student",
          subjectId: student.id,
          causerId: actorId,
          properties: { from_class_id: fromClassId, to_class_id: toClassId },
        });
      }
    });

    return promoted;
  }

  /** Promote every active student of one class to another class. */
  async promoteClass(
    fromClassId: number,
    toClassId: number | null,
    sessionId: number | null,
    actorId: number,
    remarks?: string | null,
  ): Promise<number> {
    const students = await prisma.student.findMany({
      where: { schoolClassId: fromClassId, status: "active" },
      select: { id: true },
    });

    return this.promote(
      students.map((s) => s.id),
      toClassId,
      sessionId,
      actorId,
      remarks,
    );
  }
}

export function defaultStudentPromotionService(): StudentPromotionService {
  return new StudentPromotionService();
}
