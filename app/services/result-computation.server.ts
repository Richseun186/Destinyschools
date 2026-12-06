import { prisma } from "~/db.server";
import { GradingService, defaultGradingService } from "./grading.server";
import { rank } from "./ranking.server";
import { round2 } from "./utils";

interface AnnualSummary {
  terms: Array<{
    termId: number;
    termName: string | null;
    sequence: number;
    totalScore: number;
    totalObtainable: number;
    average: number;
    grade: string | null;
    gradePoint: number | null;
    classPosition: number | null;
    classSize: number | null;
  }>;
  totalScore: number;
  totalObtainable: number;
  average: number;
  grade: string | null;
  gradePoint: number | null;
  termsCount: number;
}

/**
 * Port of App\Services\ResultComputationService.
 * Computes subject results, term results and annual summaries.
 */
export class ResultComputationService {
  constructor(private grading: GradingService = defaultGradingService()) {}

  private activeStudents(classId: number) {
    return prisma.student.findMany({
      where: { schoolClassId: classId, status: "active" },
      orderBy: { id: "asc" },
      select: { id: true },
    });
  }

  /** Compute per-subject totals, grades and subject positions for a class/term. */
  async computeSubjectResults(
    classId: number,
    sessionId: number,
    termId: number,
  ): Promise<void> {
    const students = await this.activeStudents(classId);
    if (students.length === 0) return;

    const studentIds = students.map((s) => s.id);
    const classSubjects = await prisma.classSubject.findMany({
      where: { schoolClassId: classId },
    });

    for (const classSubject of classSubjects) {
      const aggregates = await prisma.score.groupBy({
        by: ["studentId"],
        where: {
          schoolClassId: classId,
          termId,
          subjectId: classSubject.subjectId,
          studentId: { in: studentIds },
        },
        _sum: { score: true, maxScore: true },
      });

      const byStudent = new Map(aggregates.map((a) => [a.studentId, a]));
      const values: Record<string, number> = {};
      const computed: Record<
        number,
        {
          total: number;
          obtainable: number;
          grade: string | null;
          gradePoint: number | null;
          remark: string | null;
          offered: boolean;
        }
      > = {};

      for (const student of students) {
        const aggregate = byStudent.get(student.id);
        const total = aggregate?._sum.score ?? 0;
        const obtainable = aggregate?._sum.maxScore ?? 0;
        const percentage = obtainable > 0 ? (total / obtainable) * 100 : 0;
        const scale = await this.grading.resolve(percentage);

        values[student.id] = total;
        computed[student.id] = {
          total: round2(total),
          obtainable: round2(obtainable),
          grade: scale?.grade ?? null,
          gradePoint: scale?.gradePoint ?? null,
          remark: scale?.remark ?? null,
          offered: obtainable > 0,
        };
      }

      const positions = rank(values);

      for (const student of students) {
        const row = computed[student.id];
        const data = {
          schoolClassId: classId,
          academicSessionId: sessionId,
          totalScore: row.total,
          obtainable: row.obtainable,
          grade: row.grade,
          gradePoint: row.gradePoint,
          remark: row.remark,
          subjectPosition: row.offered ? positions[student.id] ?? null : null,
          isOffered: row.offered,
        };

        await prisma.subjectResult.upsert({
          where: {
            studentId_subjectId_termId: {
              studentId: student.id,
              subjectId: classSubject.subjectId,
              termId,
            },
          },
          create: {
            studentId: student.id,
            subjectId: classSubject.subjectId,
            termId,
            ...data,
          },
          update: data,
        });
      }
    }
  }

  /** Compute totals, averages and tie-aware class positions for a class/term. */
  async computeTermResults(
    classId: number,
    sessionId: number,
    termId: number,
  ): Promise<void> {
    const students = await this.activeStudents(classId);
    if (students.length === 0) return;

    const studentIds = students.map((s) => s.id);
    const subjectRows = await prisma.subjectResult.findMany({
      where: { schoolClassId: classId, termId, studentId: { in: studentIds } },
      orderBy: { id: "asc" },
    });

    const grouped = new Map<number, typeof subjectRows>();
    for (const row of subjectRows) {
      const list = grouped.get(row.studentId) ?? [];
      list.push(row);
      grouped.set(row.studentId, list);
    }

    const values: Record<string, number> = {};
    const computed: Record<
      number,
      {
        subjectsOffered: number;
        total: number;
        obtainable: number;
        average: number;
        grade: string | null;
        gradePoint: number | null;
      }
    > = {};

    for (const student of students) {
      const rows = (grouped.get(student.id) ?? []).filter((r) => r.isOffered);
      const total = rows.reduce((sum, r) => sum + r.totalScore, 0);
      const obtainable = rows.reduce((sum, r) => sum + r.obtainable, 0);
      const average = obtainable > 0 ? (total / obtainable) * 100 : 0;
      const scale = await this.grading.resolve(average);

      computed[student.id] = {
        subjectsOffered: rows.length,
        total: round2(total),
        obtainable: round2(obtainable),
        average: round2(average),
        grade: scale?.grade ?? null,
        gradePoint: scale?.gradePoint ?? null,
      };

      if (rows.length > 0) {
        values[student.id] = total;
      }
    }

    const positions = rank(values);
    const classSize = Object.keys(values).length;

    for (const student of students) {
      const row = computed[student.id];
      const hasRanking = student.id in values;
      const data = {
        schoolClassId: classId,
        subjectsOffered: row.subjectsOffered,
        totalScore: row.total,
        totalObtainable: row.obtainable,
        average: row.average,
        grade: row.grade,
        gradePoint: row.gradePoint,
        classPosition: hasRanking ? positions[student.id] ?? null : null,
        classSize,
      };

      await prisma.termResult.upsert({
        where: {
          studentId_academicSessionId_termId: {
            studentId: student.id,
            academicSessionId: sessionId,
            termId,
          },
        },
        create: {
          studentId: student.id,
          academicSessionId: sessionId,
          termId,
          ...data,
        },
        update: data,
      });
    }
  }

  /** Compute both subject and term results for a class/term in one transaction. */
  async computeClassResults(
    classId: number,
    sessionId: number,
    termId: number,
  ): Promise<void> {
    await prisma.$transaction(async () => {
      await this.computeSubjectResults(classId, sessionId, termId);
      await this.computeTermResults(classId, sessionId, termId);
    });
  }

  /** Cumulative/annual summary for a student across all terms of a session. */
  async annualSummary(studentId: number, sessionId: number): Promise<AnnualSummary> {
    const results = await prisma.termResult.findMany({
      where: { studentId, academicSessionId: sessionId },
      include: { term: true },
    });

    results.sort((a, b) => (a.term?.sequence ?? 0) - (b.term?.sequence ?? 0));

    const total = results.reduce((sum, r) => sum + r.totalScore, 0);
    const obtainable = results.reduce((sum, r) => sum + r.totalObtainable, 0);
    const average = obtainable > 0 ? round2((total / obtainable) * 100) : 0;
    const scale = await this.grading.resolve(average);

    return {
      terms: results.map((r) => ({
        termId: r.termId,
        termName: r.term?.name ?? null,
        sequence: r.term?.sequence ?? 0,
        totalScore: round2(r.totalScore),
        totalObtainable: round2(r.totalObtainable),
        average: round2(r.average),
        grade: r.grade,
        gradePoint: r.gradePoint,
        classPosition: r.classPosition,
        classSize: r.classSize,
      })),
      totalScore: round2(total),
      totalObtainable: round2(obtainable),
      average,
      grade: scale?.grade ?? null,
      gradePoint: scale?.gradePoint ?? null,
      termsCount: results.length,
    };
  }
}

export function defaultResultComputationService(): ResultComputationService {
  return new ResultComputationService();
}
