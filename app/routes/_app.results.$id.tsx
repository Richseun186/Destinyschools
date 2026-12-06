import type { LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Link, useLoaderData } from "@remix-run/react";
import type { UserWithRoles } from "~/auth.server";

import { prisma } from "~/db.server";
import { requirePermission, userCan } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { classLabel } from "~/utils";
import { Card, EmptyState, PageHeader, Table, Td, Th } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Result Details · RMS" }];

function fullName(student: {
  firstName: string;
  lastName: string;
  otherNames: string | null;
}): string {
  return [student.lastName, student.firstName, student.otherNames].filter(Boolean).join(" ").trim();
}

async function assertCanView(user: UserWithRoles, studentId: number): Promise<void> {
  if (userCan(user, PERMISSIONS.VIEW_RESULTS)) return;

  const allowed = new Set<number>();
  if (user.student) allowed.add(user.student.id);
  const links = await prisma.parentStudent.findMany({ where: { userId: user.id } });
  for (const link of links) allowed.add(link.studentId);

  if (!allowed.has(studentId)) {
    throw new Response("Forbidden", { status: 403 });
  }
}

export async function loader({ request, params }: LoaderFunctionArgs) {
  const user = await requirePermission(request, [
    PERMISSIONS.VIEW_RESULTS,
    PERMISSIONS.VIEW_OWN_RESULTS,
  ]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) {
    throw new Response("Not Found", { status: 404 });
  }

  const result = await prisma.termResult.findUnique({
    where: { id },
    include: {
      student: { include: { schoolClass: true } },
      schoolClass: true,
      term: { include: { academicSession: true } },
    },
  });

  if (!result) {
    throw new Response("Not Found", { status: 404 });
  }

  await assertCanView(user, result.studentId);

  const [subjectResults, settings] = await Promise.all([
    prisma.subjectResult.findMany({
      where: { studentId: result.studentId, termId: result.termId },
      include: { subject: true },
      orderBy: { subjectId: "asc" },
    }),
    prisma.schoolSetting.findUnique({ where: { id: 1 } }),
  ]);

  return json({
    result: {
      id: result.id,
      studentName: fullName(result.student),
      admissionNumber: result.student.admissionNumber,
      classLabel: classLabel(result.schoolClass ?? result.student.schoolClass),
      sessionName: result.term?.academicSession?.name ?? "—",
      termName: result.term?.name ?? "—",
      subjectsOffered: result.subjectsOffered,
      totalScore: result.totalScore,
      totalObtainable: result.totalObtainable,
      average: result.average,
      grade: result.grade,
      gradePoint: result.gradePoint,
      classPosition: result.classPosition,
      classSize: result.classSize,
      teacherComment: result.teacherComment,
      principalComment: result.principalComment,
    },
    subjectResults: subjectResults.map((row) => ({
      id: row.id,
      subjectName: row.subject.name,
      totalScore: row.totalScore,
      obtainable: row.obtainable,
      grade: row.grade,
      gradePoint: row.gradePoint,
      remark: row.remark,
      subjectPosition: row.subjectPosition,
    })),
    settings: settings
      ? {
          name: settings.name,
          motto: settings.motto,
          address: settings.address,
          phone: settings.phone,
          email: settings.email,
        }
      : null,
  });
}

export default function ResultShowPage() {
  const { result, subjectResults } = useLoaderData<typeof loader>();

  return (
    <>
      <PageHeader
        title={result.studentName}
        description={`${result.classLabel} · ${result.sessionName} · ${result.termName}`}
        action={
          <>
            <Link to={`/results/${result.id}/report-card`} className="btn-primary">
              Download Report Card
            </Link>
            <Link to={`/results`} className="btn-secondary">
              Back
            </Link>
          </>
        }
      />

      <Card title="Subject Breakdown">
        <Table>
          <thead className="bg-gray-50">
            <tr>
              <Th>Subject</Th>
              <Th>Total</Th>
              <Th>Obtainable</Th>
              <Th>Grade</Th>
              <Th>Grade Point</Th>
              <Th>Remark</Th>
              <Th>Position</Th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {subjectResults.length === 0 ? (
              <EmptyState colSpan={7} message="No subject results recorded." />
            ) : (
              subjectResults.map((row) => (
                <tr key={row.id}>
                  <Td>
                    <span className="font-medium text-gray-800">{row.subjectName}</span>
                  </Td>
                  <Td>{row.totalScore.toFixed(2)}</Td>
                  <Td>{row.obtainable.toFixed(2)}</Td>
                  <Td>{row.grade ?? "—"}</Td>
                  <Td>{row.gradePoint === null ? "—" : row.gradePoint.toFixed(2)}</Td>
                  <Td>{row.remark ?? "—"}</Td>
                  <Td>{row.subjectPosition ?? "—"}</Td>
                </tr>
              ))
            )}
          </tbody>
          {subjectResults.length > 0 ? (
            <tfoot>
              <tr className="border-t border-gray-200 font-semibold text-gray-800">
                <Td>Total</Td>
                <Td>{result.totalScore.toFixed(2)}</Td>
                <Td>{result.totalObtainable.toFixed(2)}</Td>
                <Td>{result.grade ?? "—"}</Td>
                <Td />
                <Td />
                <Td />
              </tr>
            </tfoot>
          ) : null}
        </Table>
      </Card>

      <div className="mt-6">
        <Card title="Summary">
          <dl className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div>
              <dt className="text-gray-500">Subjects offered</dt>
              <dd className="font-medium text-gray-900">{result.subjectsOffered}</dd>
            </div>
            <div>
              <dt className="text-gray-500">Total</dt>
              <dd className="font-medium text-gray-900">
                {result.totalScore.toFixed(2)} / {result.totalObtainable.toFixed(2)}
              </dd>
            </div>
            <div>
              <dt className="text-gray-500">Average</dt>
              <dd className="font-medium text-gray-900">{result.average.toFixed(2)}%</dd>
            </div>
            <div>
              <dt className="text-gray-500">Grade</dt>
              <dd className="font-medium text-gray-900">{result.grade ?? "—"}</dd>
            </div>
            <div>
              <dt className="text-gray-500">Class position</dt>
              <dd className="font-medium text-gray-900">
                {result.classPosition ?? "—"}
                {result.classSize ? ` / ${result.classSize}` : ""}
              </dd>
            </div>
          </dl>

          <div className="mt-6 grid gap-6 lg:grid-cols-2">
            <div>
              <h3 className="text-sm font-medium text-gray-900">Teacher's comment</h3>
              <p className="mt-1 text-sm text-gray-700">{result.teacherComment ?? "—"}</p>
            </div>
            <div>
              <h3 className="text-sm font-medium text-gray-900">Principal's comment</h3>
              <p className="mt-1 text-sm text-gray-700">{result.principalComment ?? "—"}</p>
            </div>
          </div>
        </Card>
      </div>
    </>
  );
}
