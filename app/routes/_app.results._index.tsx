import type { LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useLoaderData } from "@remix-run/react";
import type { Prisma } from "@prisma/client";

import { prisma } from "~/db.server";
import { requirePermission, userCan } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { classLabel } from "~/utils";
import {
  Card,
  EmptyState,
  Field,
  PageHeader,
  Select,
  StatusBadge,
  SubmitButton,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Results · RMS" }];

type ResultWithRelations = Prisma.TermResultGetPayload<{
  include: { student: true; schoolClass: true; term: { include: { academicSession: true } } };
}>;

function fullName(student: {
  firstName: string;
  lastName: string;
  otherNames: string | null;
}): string {
  return [student.lastName, student.firstName, student.otherNames].filter(Boolean).join(" ").trim();
}

function toRow(result: ResultWithRelations) {
  return {
    id: result.id,
    studentName: fullName(result.student),
    admissionNumber: result.student.admissionNumber,
    classLabel: classLabel(result.schoolClass),
    sessionName: result.term?.academicSession?.name ?? "—",
    termName: result.term?.name ?? "—",
    average: result.average,
    grade: result.grade,
    classPosition: result.classPosition,
    classSize: result.classSize,
  };
}

type ResultRow = ReturnType<typeof toRow>;

function numberParam(url: URL, key: string): number | null {
  const raw = url.searchParams.get(key);
  if (!raw) return null;
  const value = Number(raw);
  return Number.isInteger(value) ? value : null;
}

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requirePermission(request, [
    PERMISSIONS.VIEW_RESULTS,
    PERMISSIONS.VIEW_OWN_RESULTS,
  ]);
  const url = new URL(request.url);

  if (userCan(user, PERMISSIONS.VIEW_RESULTS)) {
    const academicSessionId = numberParam(url, "academicSessionId");
    const termId = numberParam(url, "termId");
    const schoolClassId = numberParam(url, "schoolClassId");

    const where: Prisma.TermResultWhereInput = {
      status: "published",
      ...(academicSessionId ? { academicSessionId } : {}),
      ...(termId ? { termId } : {}),
      ...(schoolClassId ? { schoolClassId } : {}),
    };

    const [results, sessions, terms, classes] = await Promise.all([
      prisma.termResult.findMany({
        where,
        include: {
          student: true,
          schoolClass: true,
          term: { include: { academicSession: true } },
        },
        orderBy: [{ academicSessionId: "desc" }, { termId: "desc" }, { classPosition: "asc" }],
      }),
      prisma.academicSession.findMany({ orderBy: { startDate: "desc" } }),
      prisma.term.findMany({
        where: academicSessionId ? { academicSessionId } : {},
        include: { academicSession: true },
        orderBy: [{ academicSessionId: "desc" }, { sequence: "asc" }],
      }),
      prisma.schoolClass.findMany({ orderBy: [{ name: "asc" }, { section: "asc" }] }),
    ]);

    return json({
      mode: "all" as const,
      filters: { academicSessionId, termId, schoolClassId },
      results: results.map(toRow),
      sessions: sessions.map((session) => ({ id: session.id, name: session.name })),
      terms: terms.map((term) => ({
        id: term.id,
        name: term.name,
        sessionName: term.academicSession.name,
      })),
      classes: classes.map((schoolClass) => ({ id: schoolClass.id, label: classLabel(schoolClass) })),
    });
  }

  let student = user.student
    ? await prisma.student.findUnique({
        where: { id: user.student.id },
        include: { schoolClass: true },
      })
    : null;

  if (!student) {
    const ward = await prisma.parentStudent.findFirst({
      where: { userId: user.id },
      orderBy: { id: "asc" },
      include: { student: { include: { schoolClass: true } } },
    });
    student = ward?.student ?? null;
  }

  if (!student) {
    const empty: ResultRow[] = [];
    return json({ mode: "own" as const, student: null, results: empty });
  }

  const results = await prisma.termResult.findMany({
    where: { studentId: student.id, status: "published" },
    include: {
      student: true,
      schoolClass: true,
      term: { include: { academicSession: true } },
    },
    orderBy: [{ academicSessionId: "asc" }, { termId: "asc" }],
  });

  return json({
    mode: "own" as const,
    student: {
      id: student.id,
      name: fullName(student),
      admissionNumber: student.admissionNumber,
      classLabel: classLabel(student.schoolClass),
    },
    results: results.map(toRow),
  });
}

export default function ResultsIndexPage() {
  const data = useLoaderData<typeof loader>();
  const filters = data.mode === "all" ? data.filters : null;
  const rows: ResultRow[] = data.results;

  return (
    <>
      <PageHeader title="Results" description="View and download published term results." />

      {data.mode === "all" ? (
        <Card className="mb-6">
          <Form method="get" className="flex flex-wrap items-end gap-3">
            <Field label="Academic session" name="academicSessionId">
              <Select
                id="academicSessionId"
                name="academicSessionId"
                defaultValue={filters?.academicSessionId?.toString() ?? ""}
                onChange={(event) => event.currentTarget.form?.requestSubmit()}
              >
                <option value="">All sessions</option>
                {data.sessions.map((session) => (
                  <option key={session.id} value={session.id}>
                    {session.name}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Term" name="termId">
              <Select
                id="termId"
                name="termId"
                defaultValue={filters?.termId?.toString() ?? ""}
                onChange={(event) => event.currentTarget.form?.requestSubmit()}
              >
                <option value="">All terms</option>
                {data.terms.map((term) => (
                  <option key={term.id} value={term.id}>
                    {term.sessionName} · {term.name}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Class" name="schoolClassId">
              <Select
                id="schoolClassId"
                name="schoolClassId"
                defaultValue={filters?.schoolClassId?.toString() ?? ""}
                onChange={(event) => event.currentTarget.form?.requestSubmit()}
              >
                <option value="">All classes</option>
                {data.classes.map((schoolClass) => (
                  <option key={schoolClass.id} value={schoolClass.id}>
                    {schoolClass.label}
                  </option>
                ))}
              </Select>
            </Field>
            <SubmitButton variant="secondary">Filter</SubmitButton>
          </Form>
        </Card>
      ) : null}

      <Card
        title={
          data.mode === "own" && data.student
            ? `Published results for ${data.student.name}`
            : "Published results"
        }
      >
        <Table>
          <thead className="bg-gray-50">
            <tr>
              <Th>Student</Th>
              <Th>Class</Th>
              <Th>Session / Term</Th>
              <Th>Average</Th>
              <Th>Grade</Th>
              <Th>Position</Th>
              <Th />
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {rows.length === 0 ? (
              <EmptyState colSpan={7} message="No published results available yet." />
            ) : (
              rows.map((result) => (
                <tr key={result.id}>
                  <Td>
                    <span className="font-medium text-gray-800">{result.studentName}</span>
                  </Td>
                  <Td>{result.classLabel}</Td>
                  <Td>
                    {result.sessionName} · {result.termName}
                  </Td>
                  <Td>{result.average.toFixed(2)}%</Td>
                  <Td>
                    <StatusBadge status={result.grade ?? "n/a"} />
                  </Td>
                  <Td>
                    {result.classPosition ?? "—"}
                    {result.classSize ? ` / ${result.classSize}` : ""}
                  </Td>
                  <Td>
                    <Link to={`/results/${result.id}`} className="text-brand-600 hover:underline">
                      View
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
