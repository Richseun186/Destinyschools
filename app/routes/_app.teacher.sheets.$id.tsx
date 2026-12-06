import { useState } from "react";
import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requirePermission, roleNames } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { redirectWithFlash } from "~/session.server";
import { intent } from "~/utils";
import { ScoreEntryService } from "~/services/score-entry.server";
import { PublishingService } from "~/services/publishing.server";
import {
  Alert,
  Card,
  EmptyState,
  ErrorSummary,
  Input,
  PageHeader,
  StatusBadge,
  SubmitButton,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Enter Scores · RMS" }];

export async function loader({ request, params }: LoaderFunctionArgs) {
  const user = await requirePermission(request, [PERMISSIONS.ENTER_SCORES]);
  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Result sheet not found.", { status: 404 });

  const sheet = await prisma.resultSheet.findUnique({
    where: { id },
    include: { schoolClass: true, subject: true, academicSession: true, term: true },
  });

  const isAdmin = roleNames(user).includes("admin");
  if (!sheet) throw new Response("Result sheet not found.", { status: 404 });
  if (!isAdmin && sheet.teacherId !== user.id) {
    throw new Response("Forbidden", { status: 403 });
  }

  const [students, components, scoreRows] = await Promise.all([
    prisma.student.findMany({
      where: { schoolClassId: sheet.schoolClassId, status: "active" },
      orderBy: [{ lastName: "asc" }, { firstName: "asc" }],
    }),
    prisma.assessmentComponent.findMany({ orderBy: [{ sortOrder: "asc" }, { id: "asc" }] }),
    prisma.score.findMany({
      where: {
        schoolClassId: sheet.schoolClassId,
        subjectId: sheet.subjectId,
        termId: sheet.termId,
      },
    }),
  ]);

  const scores: Record<string, number | null> = {};
  for (const row of scoreRows) {
    scores[`${row.studentId}-${row.assessmentComponentId}`] = row.score;
  }

  const totalObtainable = components.reduce((sum, component) => sum + component.maxScore, 0);

  return json({
    sheet: {
      id: sheet.id,
      status: sheet.status,
      classLabel: [sheet.schoolClass.name, sheet.schoolClass.section].filter(Boolean).join(" "),
      subjectName: sheet.subject.name,
      sessionName: sheet.academicSession.name,
      termName: sheet.term.name,
    },
    students: students.map((student) => ({
      id: student.id,
      name: [student.lastName, student.firstName, student.otherNames]
        .filter(Boolean)
        .join(" "),
      admissionNumber: student.admissionNumber,
    })),
    components: components.map((component) => ({
      id: component.id,
      name: component.name,
      maxScore: component.maxScore,
      isExam: component.isExam,
    })),
    scores,
    totalObtainable,
  });
}

export async function action({ request, params }: ActionFunctionArgs) {
  const user = await requirePermission(request, [PERMISSIONS.ENTER_SCORES]);
  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Result sheet not found.", { status: 404 });

  const sheet = await prisma.resultSheet.findUnique({ where: { id } });
  const isAdmin = roleNames(user).includes("admin");
  if (!sheet) throw new Response("Result sheet not found.", { status: 404 });
  if (!isAdmin && sheet.teacherId !== user.id) {
    throw new Response("Forbidden", { status: 403 });
  }

  const form = await request.formData();
  const action_ = intent(form);

  if (action_ === "submit") {
    await new PublishingService().submit(sheet.id, user.id);
    return redirectWithFlash(request, "/teacher/sheets", { status: "Sheet submitted for review." });
  }

  const grid: Record<string, Record<string, string>> = {};
  for (const [key, rawValue] of form.entries()) {
    const match = /^score\[(\d+)\]\[(\d+)\]$/.exec(key);
    if (!match) continue;
    const value = typeof rawValue === "string" ? rawValue.trim() : "";
    if (value === "") continue;
    const studentId = match[1];
    const componentId = match[2];
    grid[studentId] = grid[studentId] ?? {};
    grid[studentId][componentId] = value;
  }

  const result = await new ScoreEntryService().store(sheet, grid, user.id);
  if (Object.keys(result.errors).length > 0) {
    return json({ errors: result.errors }, { status: 422 });
  }

  return redirectWithFlash(request, `/teacher/sheets/${sheet.id}`, { status: "Scores saved." });
}

export default function ScoreSheetPage() {
  const { sheet, students, components, scores, totalObtainable } =
    useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;
  const locked = sheet.status === "published";

  const [grid, setGrid] = useState<Record<string, string>>(() => {
    const initial: Record<string, string> = {};
    for (const [key, value] of Object.entries(scores)) {
      initial[key] = value === null ? "" : String(value);
    }
    return initial;
  });

  function rowTotal(studentId: number): number {
    return components.reduce((sum, component) => {
      const value = Number(grid[`${studentId}-${component.id}`] ?? "");
      return sum + (Number.isNaN(value) ? 0 : value);
    }, 0);
  }

  return (
    <>
      <PageHeader
        title={`${sheet.classLabel} · ${sheet.subjectName}`}
        description={`${sheet.sessionName} · ${sheet.termName}`}
        action={<StatusBadge status={sheet.status} />}
      />

      {locked ? (
        <div className="mb-6">
          <Alert variant="error">
            This result sheet has been published and is locked. Contact an administrator to unlock
            it before making changes.
          </Alert>
        </div>
      ) : null}

      <Card title="Score Grid">
        <ErrorSummary errors={errors} />

        <Form method="post">
          {students.length === 0 ? (
            <Table>
              <tbody>
                <EmptyState colSpan={components.length + 2} message="No active students in this class." />
              </tbody>
            </Table>
          ) : (
            <Table>
              <thead className="bg-gray-50">
                <tr>
                  <Th>Student</Th>
                  {components.map((component) => (
                    <Th key={component.id}>
                      <span className="block text-center">{component.name}</span>
                      <span className="block text-center text-[10px] font-normal normal-case text-gray-400">
                        max {component.maxScore}
                      </span>
                    </Th>
                  ))}
                  <Th>Total</Th>
                  <Th>Grade</Th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {students.map((student) => (
                  <tr key={student.id}>
                    <Td>
                      <span className="block font-medium text-gray-800">{student.name}</span>
                      <span className="block text-xs text-gray-400">{student.admissionNumber}</span>
                    </Td>
                    {components.map((component) => {
                      const key = `${student.id}-${component.id}`;
                      return (
                        <Td key={component.id}>
                          <Input
                            type="number"
                            step="0.01"
                            min={0}
                            max={component.maxScore}
                            disabled={locked}
                            name={`score[${student.id}][${component.id}]`}
                            value={grid[key] ?? ""}
                            onChange={(event) =>
                              setGrid((prev) => ({ ...prev, [key]: event.target.value }))
                            }
                            className="w-20 text-center"
                          />
                        </Td>
                      );
                    })}
                    <Td className="text-center font-medium text-gray-700">
                      {rowTotal(student.id).toFixed(2)}
                      <span className="ml-1 text-xs text-gray-400">/ {totalObtainable}</span>
                    </Td>
                    <Td className="text-center text-gray-400">—</Td>
                  </tr>
                ))}
              </tbody>
            </Table>
          )}

          {!locked && students.length > 0 ? (
            <div className="mt-5 flex items-center gap-3">
              <SubmitButton name="_intent" value="store">
                Save
              </SubmitButton>
              <SubmitButton name="_intent" value="submit" variant="secondary">
                Submit for review
              </SubmitButton>
              <span className="text-xs text-gray-400">
                Scores are saved as a draft until submitted.
              </span>
            </div>
          ) : null}
        </Form>
      </Card>
    </>
  );
}
