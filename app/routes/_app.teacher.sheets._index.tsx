import type { LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Link, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requirePermission } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { readFlash } from "~/session.server";
import { classLabel } from "~/utils";
import {
  Alert,
  Card,
  EmptyState,
  PageHeader,
  StatusBadge,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Score Entry · RMS" }];

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requirePermission(request, [PERMISSIONS.ENTER_SCORES]);
  const { value: status, headers } = await readFlash(request);

  const session = await prisma.academicSession.findFirst({ where: { isCurrent: true } });
  const term = session
    ? await prisma.term.findFirst({
        where: { academicSessionId: session.id, isCurrent: true },
      })
    : null;

  const assignments = await prisma.classSubject.findMany({
    where: { teacherId: user.id },
    include: { schoolClass: true, subject: true },
    orderBy: [{ schoolClassId: "asc" }, { subjectId: "asc" }],
  });

  const sheets = term
    ? await prisma.resultSheet.findMany({ where: { teacherId: user.id, termId: term.id } })
    : [];
  const sheetMap = new Map(
    sheets.map((sheet) => [`${sheet.schoolClassId}-${sheet.subjectId}`, sheet] as const),
  );

  const rows = assignments.map((assignment) => ({
    classSubjectId: assignment.id,
    classLabel: classLabel(assignment.schoolClass),
    subjectName: assignment.subject.name,
    schoolClassId: assignment.schoolClassId,
    subjectId: assignment.subjectId,
    status: sheetMap.get(`${assignment.schoolClassId}-${assignment.subjectId}`)?.status ?? "not-started",
  }));

  return json(
    {
      rows,
      sessionName: session?.name ?? null,
      termName: term?.name ?? null,
      status,
    },
    { headers },
  );
}

export default function TeacherSheetsIndexPage() {
  const { rows, sessionName, termName, status } = useLoaderData<typeof loader>();

  return (
    <>
      <PageHeader
        title="Score Entry"
        description={sessionName ? `${sessionName}${termName ? ` · ${termName}` : ""}` : "No current session set."}
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      {!sessionName || !termName ? (
        <Card>
          <p className="text-sm text-gray-500">
            An administrator must set a current session and term before scores can be entered.
          </p>
        </Card>
      ) : rows.length === 0 ? (
        <Card>
          <p className="text-sm text-gray-500">You have no class-subject assignments.</p>
        </Card>
      ) : (
        <Card title="My Assigned Subjects">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Class</Th>
                <Th>Subject</Th>
                <Th>Status</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {rows.length === 0 ? (
                <EmptyState colSpan={4} message="You have no class-subject assignments." />
              ) : (
                rows.map((row) => (
                  <tr key={row.classSubjectId}>
                    <Td className="font-medium text-gray-800">{row.classLabel}</Td>
                    <Td>{row.subjectName}</Td>
                    <Td>
                      <StatusBadge status={row.status} />
                    </Td>
                    <Td>
                      <Link
                        to={`/teacher/sheets/open?classId=${row.schoolClassId}&subjectId=${row.subjectId}`}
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
      )}
    </>
  );
}
