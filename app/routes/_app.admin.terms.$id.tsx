import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { dateInputValue, fieldBoolean, fieldNumber, fieldString, intent } from "~/utils";
import {
  Card,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  Select,
  SubmitButton,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit term · RMS" }];

function isUniqueError(error: unknown): boolean {
  return (
    typeof error === "object" &&
    error !== null &&
    "code" in error &&
    (error as { code?: unknown }).code === "P2002"
  );
}

export async function loader({ params, request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const [term, sessions] = await Promise.all([
    prisma.term.findUnique({ where: { id } }),
    prisma.academicSession.findMany({ orderBy: { startDate: "desc" } }),
  ]);
  if (!term) throw new Response("Not Found", { status: 404 });

  return json({ term, sessions });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.term.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/terms", { status: "Term deleted." });
  }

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
      await tx.term.update({
        where: { id },
        data: {
          academicSessionId: sessionId,
          name,
          sequence: seq,
          startDate: startDate ? new Date(startDate) : null,
          endDate: endDate ? new Date(endDate) : null,
          isCurrent,
        },
      });
      if (isCurrent) {
        await tx.term.updateMany({
          where: { academicSessionId: sessionId, id: { not: id }, isCurrent: true },
          data: { isCurrent: false },
        });
      }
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

  return redirectWithFlash(request, "/admin/terms", { status: "Term updated." });
}

export default function EditTermPage() {
  const { term, sessions } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit term"
        description={term.name}
        action={
          <Link to="/admin/terms" className="text-brand-600 hover:underline">
            Back to terms
          </Link>
        }
      />

      <Card title="Term details">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Academic session" name="academicSessionId" error={errors?.academicSessionId}>
            <Select
              id="academicSessionId"
              name="academicSessionId"
              defaultValue={String(term.academicSessionId)}
              required
            >
              <option value="">Select session…</option>
              {sessions.map((session) => (
                <option key={session.id} value={session.id}>
                  {session.name}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" defaultValue={term.name} required />
          </Field>
          <Field label="Sequence" name="sequence" error={errors?.sequence}>
            <Input
              id="sequence"
              name="sequence"
              type="number"
              min={1}
              defaultValue={term.sequence}
              required
            />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isCurrent"
                value="1"
                defaultChecked={term.isCurrent}
                className="h-4 w-4 rounded border-gray-300"
              />
              Set as current term
            </label>
          </div>
          <Field label="Start date" name="startDate" error={errors?.startDate}>
            <Input
              id="startDate"
              name="startDate"
              type="date"
              defaultValue={dateInputValue(term.startDate)}
            />
          </Field>
          <Field label="End date" name="endDate" error={errors?.endDate}>
            <Input
              id="endDate"
              name="endDate"
              type="date"
              defaultValue={dateInputValue(term.endDate)}
            />
          </Field>
          <div className="md:col-span-2">
            <SubmitButton>Save changes</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Delete term">
          <p className="mb-4 text-sm text-gray-600">
            Deleting this term removes its related scores and result records.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Delete this term?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Delete term</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
