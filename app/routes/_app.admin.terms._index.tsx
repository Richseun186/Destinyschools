import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldNumber, fieldString, formatDate } from "~/utils";
import {
  Alert,
  Card,
  EmptyState,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  Select,
  SubmitButton,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Terms · RMS" }];

function isUniqueError(error: unknown): boolean {
  return (
    typeof error === "object" &&
    error !== null &&
    "code" in error &&
    (error as { code?: unknown }).code === "P2002"
  );
}

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);
  const { value, headers } = await readFlash(request);

  const [sessions, terms] = await Promise.all([
    prisma.academicSession.findMany({ orderBy: { startDate: "desc" } }),
    prisma.term.findMany({
      orderBy: [{ academicSessionId: "desc" }, { sequence: "asc" }],
      include: { academicSession: true },
    }),
  ]);

  return json({ sessions, terms, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);
  const form = await request.formData();

  const academicSessionId = fieldNumber(form, "academicSessionId");
  const name = fieldString(form, "name");
  const sequence = fieldNumber(form, "sequence");
  const startDate = fieldString(form, "startDate");
  const endDate = fieldString(form, "endDate");
  const isCurrent = fieldBoolean(form, "isCurrent");

  const errors: Record<string, string> = {};
  if (academicSessionId === null) errors.academicSessionId = "Academic session is required.";
  if (!name) errors.name = "Name is required.";
  if (sequence === null || !Number.isInteger(sequence)) {
    errors.sequence = "Sequence must be a whole number.";
  }
  if (startDate && endDate && new Date(endDate) < new Date(startDate)) {
    errors.endDate = "End date must be on or after the start date.";
  }
  if (academicSessionId !== null) {
    const session = await prisma.academicSession.findUnique({ where: { id: academicSessionId } });
    if (!session) errors.academicSessionId = "Selected academic session does not exist.";
  }
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  const sessionId = academicSessionId as number;
  const seq = sequence as number;

  try {
    await prisma.$transaction(async (tx) => {
      if (isCurrent) {
        await tx.term.updateMany({
          where: { academicSessionId: sessionId, isCurrent: true },
          data: { isCurrent: false },
        });
      }
      await tx.term.create({
        data: {
          academicSessionId: sessionId,
          name,
          sequence: seq,
          startDate: startDate ? new Date(startDate) : null,
          endDate: endDate ? new Date(endDate) : null,
          isCurrent,
        },
      });
    });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        name: "That term name or sequence is already used in this session.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/terms", { status: "Term created." });
}

export default function TermsPage() {
  const { sessions, terms, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader title="Terms" description="Create and manage terms within academic sessions." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Create term">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <Field label="Academic session" name="academicSessionId" error={errors?.academicSessionId}>
            <Select id="academicSessionId" name="academicSessionId" defaultValue="" required>
              <option value="">Select session…</option>
              {sessions.map((session) => (
                <option key={session.id} value={session.id}>
                  {session.name}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" required />
          </Field>
          <Field label="Sequence" name="sequence" error={errors?.sequence}>
            <Input id="sequence" name="sequence" type="number" min={1} required />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isCurrent"
                value="1"
                className="h-4 w-4 rounded border-gray-300"
              />
              Set as current term
            </label>
          </div>
          <Field label="Start date" name="startDate" error={errors?.startDate}>
            <Input id="startDate" name="startDate" type="date" />
          </Field>
          <Field label="End date" name="endDate" error={errors?.endDate}>
            <Input id="endDate" name="endDate" type="date" />
          </Field>
          <div className="md:col-span-2">
            <SubmitButton>Create term</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All terms">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Name</Th>
                <Th>Session</Th>
                <Th>Sequence</Th>
                <Th>Current</Th>
                <Th>Start</Th>
                <Th>End</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {terms.length === 0 ? (
                <EmptyState colSpan={7} message="No terms yet." />
              ) : (
                terms.map((term) => (
                  <tr key={term.id}>
                    <Td className="font-medium text-gray-900">{term.name}</Td>
                    <Td>{term.academicSession.name}</Td>
                    <Td>{term.sequence}</Td>
                    <Td>{term.isCurrent ? "Yes" : "No"}</Td>
                    <Td>{formatDate(term.startDate)}</Td>
                    <Td>{formatDate(term.endDate)}</Td>
                    <Td>
                      <Link
                        to={`/admin/terms/${term.id}`}
                        className="text-brand-600 hover:underline"
                      >
                        Edit
                      </Link>
                    </Td>
                  </tr>
                ))
              )}
            </tbody>
          </Table>
        </Card>
      </div>
    </>
  );
}
