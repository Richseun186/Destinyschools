import type { LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Link, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireUser, roleNames } from "~/auth.server";
import { ResultComputationService } from "~/services/result-computation.server";
import {
  Card,
  PageHeader,
  StatusBadge,
  Table,
  Td,
  Th,
  EmptyState,
} from "~/components/ui";
import { classLabel, formatDate } from "~/utils";

export const meta: MetaFunction = () => [{ title: "Dashboard · RMS" }];

async function currentContext() {
  const session = await prisma.academicSession.findFirst({ where: { isCurrent: true } });
  const term = session
    ? await prisma.term.findFirst({
        where: { academicSessionId: session.id, isCurrent: true },
      })
    : null;
  return { session, term };
}

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requireUser(request);
  const roles = roleNames(user);

  if (roles.includes("admin")) {
    const { session, term } = await currentContext();
    const [students, classes, subjects, teachers] = await Promise.all([
      prisma.student.count({ where: { status: "active" } }),
      prisma.schoolClass.count(),
      prisma.subject.count(),
      prisma.user.count({ where: { roles: { some: { role: { name: "teacher" } } } } }),
    ]);

    const grouped = await prisma.resultSheet.groupBy({
      by: ["status"],
      where: session ? { academicSessionId: session.id } : undefined,
      _count: { _all: true },
    });
    const sheetsByStatus: Record<string, number> = {};
    for (const row of grouped) sheetsByStatus[row.status] = row._count._all;

    const recentActivity = await prisma.activityLog.findMany({
      orderBy: { createdAt: "desc" },
      take: 10,
      include: { causer: true },
    });

    return json({
      kind: "admin" as const,
      stats: { students, classes, subjects, teachers },
      sheetsByStatus,
      recentActivity: recentActivity.map((log) => ({
        id: log.id,
        description: log.description,
        logName: log.logName,
        causer: log.causer?.name ?? "System",
        createdAt: log.createdAt,
      })),
      session: session ? { name: session.name } : null,
      term: term ? { name: term.name } : null,
    });
  }

  if (roles.includes("teacher")) {
    const { session, term } = await currentContext();
    const assignments = await prisma.classSubject.findMany({
      where: { teacherId: user.id },
      include: { schoolClass: true, subject: true },
    });

    const sheets = await prisma.resultSheet.findMany({
      where: {
        teacherId: user.id,
        ...(session ? { academicSessionId: session.id } : {}),
        ...(term ? { termId: term.id } : {}),
      },
    });
    const sheetMap = new Map(sheets.map((s) => [`${s.schoolClassId}-${s.subjectId}`, s]));
    const pending = sheets.filter(
      (s) => s.status === "draft" || s.status === "submitted",
    ).length;

    return json({
      kind: "teacher" as const,
      assignments: assignments.map((a) => ({
        id: a.id,
        classLabel: classLabel(a.schoolClass),
        subject: a.subject.name,
        schoolClassId: a.schoolClassId,
        subjectId: a.subjectId,
        status: sheetMap.get(`${a.schoolClassId}-${a.subjectId}`)?.status ?? "not-started",
      })),
      pending,
      session: session ? { name: session.name } : null,
      term: term ? { name: term.name } : null,
    });
  }

  const student = user.student
    ? await prisma.student.findUnique({
        where: { id: user.student.id },
        include: { schoolClass: true },
      })
    : await prisma.student.findFirst({
        where: { guardians: { some: { userId: user.id } } },
        include: { schoolClass: true },
      });

  const { session } = await currentContext();

  let results: Array<{
    id: number;
    termName: string;
    average: number;
    grade: string | null;
    classPosition: number | null;
    classSize: number | null;
  }> = [];
  let annual = null;

  if (student) {
    const rows = await prisma.termResult.findMany({
      where: { studentId: student.id, status: "published" },
      include: { term: true },
    });
    rows.sort((a, b) => (a.term?.sequence ?? 0) - (b.term?.sequence ?? 0));
    results = rows.map((r) => ({
      id: r.id,
      termName: r.term?.name ?? "—",
      average: r.average,
      grade: r.grade,
      classPosition: r.classPosition,
      classSize: r.classSize,
    }));

    if (session) {
      annual = await new ResultComputationService().annualSummary(student.id, session.id);
    }
  }

  return json({
    kind: "student" as const,
    student: student
      ? {
          id: student.id,
          name: [student.lastName, student.firstName].filter(Boolean).join(", "),
          admissionNumber: student.admissionNumber,
          classLabel: classLabel(student.schoolClass),
        }
      : null,
    results,
    annual: annual
      ? { average: annual.average, grade: annual.grade, termsCount: annual.termsCount }
      : null,
    session: session ? { name: session.name } : null,
  });
}

export default function DashboardPage() {
  const data = useLoaderData<typeof loader>();

  if (data.kind === "admin") {
    return (
      <>
        <PageHeader
          title="Administrator dashboard"
          description={
            data.session ? `${data.session.name}${data.term ? ` · ${data.term.name}` : ""}` : undefined
          }
        />
        <div className="grid grid-cols-2 gap-4 md:grid-cols-4">
          <StatCard label="Active students" value={data.stats.students} />
          <StatCard label="Classes" value={data.stats.classes} />
          <StatCard label="Subjects" value={data.stats.subjects} />
          <StatCard label="Teachers" value={data.stats.teachers} />
        </div>

        <div className="mt-6 grid gap-6 lg:grid-cols-2">
          <Card title="Result sheets by status">
            <ul className="space-y-2">
              {["draft", "submitted", "approved", "published"].map((status) => (
                <li key={status} className="flex items-center justify-between">
                  <StatusBadge status={status} />
                  <span className="text-sm font-medium text-gray-900">
                    {data.sheetsByStatus[status] ?? 0}
                  </span>
                </li>
              ))}
            </ul>
          </Card>
          <Card title="Recent activity">
            {data.recentActivity.length === 0 ? (
              <p className="text-sm text-gray-500">No activity yet.</p>
            ) : (
              <ul className="space-y-2 text-sm">
                {data.recentActivity.map((log) => (
                  <li key={log.id} className="flex justify-between gap-4">
                    <span className="text-gray-700">
                      <strong className="font-medium">{log.causer}</strong> {log.description}
                    </span>
                    <span className="shrink-0 text-xs text-gray-400">
                      {formatDate(log.createdAt)}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </Card>
        </div>
      </>
    );
  }

  if (data.kind === "teacher") {
    return (
      <>
        <PageHeader
          title="Teacher dashboard"
          description={`${data.pending} sheet(s) awaiting action${
            data.term ? ` · ${data.term.name}` : ""
          }`}
        />
        <Card title="My classes & subjects">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Class</Th>
                <Th>Subject</Th>
                <Th>Sheet status</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {data.assignments.length === 0 ? (
                <EmptyState colSpan={4} message="No subject assignments yet." />
              ) : (
                data.assignments.map((a) => (
                  <tr key={a.id}>
                    <Td>{a.classLabel}</Td>
                    <Td>{a.subject}</Td>
                    <Td>
                      <StatusBadge status={a.status} />
                    </Td>
                    <Td>
                      <Link
                        to={`/teacher/sheets/open?classId=${a.schoolClassId}&subjectId=${a.subjectId}`}
                        className="text-brand-600 hover:underline"
                      >
                        Enter scores
                      </Link>
                    </Td>
                  </tr>
                ))
              )}
            </tbody>
          </Table>
        </Card>
      </>
    );
  }

  return (
    <>
      <PageHeader
        title="My results"
        description={data.student ? `${data.student.name} · ${data.student.classLabel}` : undefined}
      />
      {!data.student ? (
        <Card>
          <p className="text-sm text-gray-600">
            No student record is linked to your account yet.
          </p>
        </Card>
      ) : (
        <div className="grid gap-6 lg:grid-cols-3">
          <div className="lg:col-span-2">
            <Card title="Published terms">
              <Table>
                <thead className="bg-gray-50">
                  <tr>
                    <Th>Term</Th>
                    <Th>Average</Th>
                    <Th>Grade</Th>
                    <Th>Position</Th>
                    <Th />
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100">
                  {data.results.length === 0 ? (
                    <EmptyState colSpan={5} message="No published results yet." />
                  ) : (
                    data.results.map((r) => (
                      <tr key={r.id}>
                        <Td>{r.termName}</Td>
                        <Td>{r.average.toFixed(2)}</Td>
                        <Td>{r.grade ?? "—"}</Td>
                        <Td>
                          {r.classPosition ? `${r.classPosition} / ${r.classSize}` : "—"}
                        </Td>
                        <Td>
                          <Link
                            to={`/results/${r.id}`}
                            className="text-brand-600 hover:underline"
                          >
                            View
                          </Link>
                        </Td>
                      </tr>
                    ))
                  )}
                </tbody>
              </Table>
            </Card>
          </div>
          <div>
            <Card title="Annual summary">
              {data.annual ? (
                <dl className="space-y-3 text-sm">
                  <div className="flex justify-between">
                    <dt className="text-gray-500">Terms</dt>
                    <dd className="font-medium">{data.annual.termsCount}</dd>
                  </div>
                  <div className="flex justify-between">
                    <dt className="text-gray-500">Average</dt>
                    <dd className="font-medium">{data.annual.average.toFixed(2)}</dd>
                  </div>
                  <div className="flex justify-between">
                    <dt className="text-gray-500">Grade</dt>
                    <dd className="font-medium">{data.annual.grade ?? "—"}</dd>
                  </div>
                </dl>
              ) : (
                <p className="text-sm text-gray-500">No summary available.</p>
              )}
            </Card>
          </div>
        </div>
      )}
    </>
  );
}

function StatCard({ label, value }: { label: string; value: number }) {
  return (
    <div className="card">
      <p className="text-sm text-gray-500">{label}</p>
      <p className="mt-2 text-3xl font-semibold text-gray-900">{value}</p>
    </div>
  );
}
