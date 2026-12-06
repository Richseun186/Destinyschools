import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requirePermission, requireRole } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { redirectWithFlash } from "~/session.server";
import { classLabel, fieldNumber, fieldString, intent } from "~/utils";
import { PublishingService } from "~/services/publishing.server";
import {
  Card,
  EmptyState,
  Field,
  Input,
  PageHeader,
  Select,
  StatusBadge,
  SubmitButton,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Publication · RMS" }];

function numberParam(value: string | null): number | null {
  if (value === null || value === "") return null;
  const parsed = Number(value);
  return Number.isInteger(parsed) ? parsed : null;
}

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);
  await requirePermission(request, [PERMISSIONS.PUBLISH_RESULTS]);

  const url = new URL(request.url);

  const sessions = await prisma.academicSession.findMany({ orderBy: { name: "desc" } });
  const currentSession = sessions.find((session) => session.isCurrent) ?? sessions[0] ?? null;

  const academicSessionId =
    numberParam(url.searchParams.get("academicSessionId")) ?? currentSession?.id ?? null;
  const termId = numberParam(url.searchParams.get("termId"));
  const schoolClassId = numberParam(url.searchParams.get("schoolClassId"));

  const [terms, classes] = await Promise.all([
    academicSessionId
      ? prisma.term.findMany({
          where: { academicSessionId },
          orderBy: [{ sequence: "asc" }, { id: "asc" }],
        })
      : Promise.resolve([]),
    prisma.schoolClass.findMany({ orderBy: [{ name: "asc" }, { section: "asc" }] }),
  ]);

  const sheets = await prisma.resultSheet.findMany({
    where: {
      ...(academicSessionId ? { academicSessionId } : {}),
      ...(termId ? { termId } : {}),
      ...(schoolClassId ? { schoolClassId } : {}),
    },
    include: { schoolClass: true, subject: true, teacher: true, term: true },
    orderBy: [{ schoolClassId: "asc" }, { subjectId: "asc" }],
  });

  const counts: Record<string, number> = { draft: 0, submitted: 0, approved: 0, published: 0 };
  for (const sheet of sheets) {
    counts[sheet.status] = (counts[sheet.status] ?? 0) + 1;
  }

  return json({
    sessions: sessions.map((session) => ({
      id: session.id,
      name: session.name,
      isCurrent: session.isCurrent,
    })),
    terms: terms.map((term) => ({ id: term.id, name: term.name })),
    classes: classes.map((schoolClass) => ({
      id: schoolClass.id,
      label: classLabel(schoolClass),
    })),
    filters: { academicSessionId, termId, schoolClassId },
    sheets: sheets.map((sheet) => ({
      id: sheet.id,
      classLabel: classLabel(sheet.schoolClass),
      subjectName: sheet.subject.name,
      teacherName: sheet.teacher?.name ?? null,
      termName: sheet.term.name,
      status: sheet.status,
    })),
    counts,
  });
}

export async function action({ request }: ActionFunctionArgs) {
  const user = await requireRole(request, ["admin"]);
  await requirePermission(request, [PERMISSIONS.PUBLISH_RESULTS]);

  const form = await request.formData();
  const action_ = intent(form);
  const publishing = new PublishingService();
  const redirectTo = "/admin/publication";

  if (action_ === "approve") {
    const id = fieldNumber(form, "id");
    if (id === null) return json({ errors: { id: "Missing result sheet." } }, { status: 422 });
    await publishing.approve(id, user.id);
    return redirectWithFlash(request, redirectTo, { status: "Result sheet approved." });
  }

  if (action_ === "publish") {
    const id = fieldNumber(form, "id");
    if (id === null) return json({ errors: { id: "Missing result sheet." } }, { status: 422 });
    await publishing.publishSheet(id, user.id);
    return redirectWithFlash(request, redirectTo, { status: "Result sheet published." });
  }

  if (action_ === "unlock") {
    const id = fieldNumber(form, "id");
    const reason = fieldString(form, "reason");
    if (id === null) return json({ errors: { id: "Missing result sheet." } }, { status: 422 });
    if (reason.length < 5) {
      return json({ errors: { reason: "Reason must be at least 5 characters." } }, { status: 422 });
    }
    await publishing.unlock(id, user.id, reason);
    return redirectWithFlash(request, redirectTo, { status: "Result sheet unlocked for editing." });
  }

  if (action_ === "publish-term") {
    const classId = fieldNumber(form, "schoolClassId");
    const sessionId = fieldNumber(form, "academicSessionId");
    const termId = fieldNumber(form, "termId");
    if (classId === null || sessionId === null || termId === null) {
      return json(
        { errors: { form: "Class, session and term are required." } },
        { status: 422 },
      );
    }
    const count = await publishing.publishTerm(classId, sessionId, termId, user.id);
    return redirectWithFlash(request, redirectTo, {
      status: `${count} result sheet(s) published for the term.`,
    });
  }

  return json({ errors: { form: "Unknown action." } }, { status: 422 });
}

export default function AdminPublicationPage() {
  const { sheets, counts, sessions, terms, classes, filters } = useLoaderData<typeof loader>();

  return (
    <>
      <PageHeader title="Result Publication" description="Approve, publish and unlock result sheets." />

      <div className="mb-6">
        <Card title="Publish an Entire Term">
          <Form method="post" className="flex flex-wrap items-end gap-3">
            <input type="hidden" name="_intent" value="publish-term" />
            <Field label="Class" name="term-schoolClassId">
              <Select
                id="term-schoolClassId"
                name="schoolClassId"
                required
                defaultValue={filters.schoolClassId ?? ""}
              >
                <option value="">Select class…</option>
                {classes.map((schoolClass) => (
                  <option key={schoolClass.id} value={schoolClass.id}>
                    {schoolClass.label}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Session" name="term-academicSessionId">
              <Select
                id="term-academicSessionId"
                name="academicSessionId"
                required
                defaultValue={filters.academicSessionId ?? ""}
              >
                <option value="">Select session…</option>
                {sessions.map((session) => (
                  <option key={session.id} value={session.id}>
                    {session.name}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Term" name="term-termId">
              <Select id="term-termId" name="termId" required defaultValue={filters.termId ?? ""}>
                <option value="">Select term…</option>
                {terms.map((term) => (
                  <option key={term.id} value={term.id}>
                    {term.name}
                  </option>
                ))}
              </Select>
            </Field>
            <SubmitButton>Publish Term</SubmitButton>
          </Form>
        </Card>
      </div>

      <Card title="Result Sheets">
        <Form method="get" className="mb-4 flex flex-wrap items-end gap-3">
          <Field label="Session" name="filter-academicSessionId">
            <Select
              id="filter-academicSessionId"
              name="academicSessionId"
              defaultValue={filters.academicSessionId ?? ""}
            >
              <option value="">All sessions</option>
              {sessions.map((session) => (
                <option key={session.id} value={session.id}>
                  {session.name}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Term" name="filter-termId">
            <Select id="filter-termId" name="termId" defaultValue={filters.termId ?? ""}>
              <option value="">All terms</option>
              {terms.map((term) => (
                <option key={term.id} value={term.id}>
                  {term.name}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Class" name="filter-schoolClassId">
            <Select
              id="filter-schoolClassId"
              name="schoolClassId"
              defaultValue={filters.schoolClassId ?? ""}
            >
              <option value="">All classes</option>
              {classes.map((schoolClass) => (
                <option key={schoolClass.id} value={schoolClass.id}>
                  {schoolClass.label}
                </option>
              ))}
            </Select>
          </Field>
          <SubmitButton variant="secondary">Filter</SubmitButton>
        </Form>

        <div className="mb-4 flex flex-wrap gap-4 text-xs text-gray-600">
          {["draft", "submitted", "approved", "published"].map((status) => (
            <span key={status} className="flex items-center gap-2">
              <StatusBadge status={status} />
              <span className="font-medium text-gray-900">{counts[status] ?? 0}</span>
            </span>
          ))}
        </div>

        <Table>
          <thead className="bg-gray-50">
            <tr>
              <Th>Class</Th>
              <Th>Subject</Th>
              <Th>Teacher</Th>
              <Th>Term</Th>
              <Th>Status</Th>
              <Th />
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-100">
            {sheets.length === 0 ? (
              <EmptyState colSpan={6} message="No result sheets found." />
            ) : (
              sheets.map((sheet) => (
                <tr key={sheet.id}>
                  <Td className="font-medium text-gray-800">{sheet.classLabel}</Td>
                  <Td>{sheet.subjectName}</Td>
                  <Td>{sheet.teacherName ?? "—"}</Td>
                  <Td>{sheet.termName}</Td>
                  <Td>
                    <StatusBadge status={sheet.status} />
                  </Td>
                  <Td>
                    <div className="flex flex-wrap items-center justify-end gap-2">
                      {sheet.status === "submitted" ? (
                        <Form method="post">
                          <input type="hidden" name="_intent" value="approve" />
                          <input type="hidden" name="id" value={sheet.id} />
                          <SubmitButton className="px-3 py-1 text-xs">Approve</SubmitButton>
                        </Form>
                      ) : null}

                      {sheet.status === "approved" ? (
                        <Form method="post">
                          <input type="hidden" name="_intent" value="publish" />
                          <input type="hidden" name="id" value={sheet.id} />
                          <SubmitButton className="px-3 py-1 text-xs">Publish</SubmitButton>
                        </Form>
                      ) : null}

                      {sheet.status === "published" ? (
                        <Form method="post" className="flex items-end gap-2">
                          <input type="hidden" name="_intent" value="unlock" />
                          <input type="hidden" name="id" value={sheet.id} />
                          <Input
                            name="reason"
                            required
                            minLength={5}
                            placeholder="Reason (min 5)"
                            className="w-40 text-xs"
                          />
                          <SubmitButton variant="secondary" className="px-3 py-1 text-xs">
                            Unlock
                          </SubmitButton>
                        </Form>
                      ) : null}
                    </div>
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
