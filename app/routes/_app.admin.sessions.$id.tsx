import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { dateInputValue, fieldBoolean, fieldString, intent } from "~/utils";
import {
  Card,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  SubmitButton,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit academic session · RMS" }];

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

  const session = await prisma.academicSession.findUnique({ where: { id } });
  if (!session) throw new Response("Not Found", { status: 404 });

  return json({ session });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.academicSession.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/sessions", { status: "Academic session deleted." });
  }

  const name = fieldString(form, "name");
  const startDate = fieldString(form, "startDate");
  const endDate = fieldString(form, "endDate");
  const isCurrent = fieldBoolean(form, "isCurrent");

  const errors: Record<string, string> = {};
  if (!name) errors.name = "Name is required.";
  if (!startDate) errors.startDate = "Start date is required.";
  if (!endDate) errors.endDate = "End date is required.";
  if (startDate && endDate && new Date(endDate) < new Date(startDate)) {
    errors.endDate = "End date must be on or after the start date.";
  }
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    await prisma.$transaction(async (tx) => {
      await tx.academicSession.update({
        where: { id },
        data: {
          name,
          startDate: new Date(startDate),
          endDate: new Date(endDate),
          isCurrent,
        },
      });
      if (isCurrent) {
        await tx.academicSession.updateMany({
          where: { id: { not: id }, isCurrent: true },
          data: { isCurrent: false },
        });
      }
    });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        name: "That session name is already taken.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/sessions", { status: "Academic session updated." });
}

export default function EditAcademicSessionPage() {
  const { session } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit academic session"
        description={session.name}
        action={
          <Link to="/admin/sessions" className="text-brand-600 hover:underline">
            Back to sessions
          </Link>
        }
      />

      <Card title="Session details">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" defaultValue={session.name} required />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isCurrent"
                value="1"
                defaultChecked={session.isCurrent}
                className="h-4 w-4 rounded border-gray-300"
              />
              Set as current session
            </label>
          </div>
          <Field label="Start date" name="startDate" error={errors?.startDate}>
            <Input
              id="startDate"
              name="startDate"
              type="date"
              defaultValue={dateInputValue(session.startDate)}
              required
            />
          </Field>
          <Field label="End date" name="endDate" error={errors?.endDate}>
            <Input
              id="endDate"
              name="endDate"
              type="date"
              defaultValue={dateInputValue(session.endDate)}
              required
            />
          </Field>
          <div className="md:col-span-2">
            <SubmitButton>Save changes</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Delete session">
          <p className="mb-4 text-sm text-gray-600">
            Deleting this session removes its terms and related records.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Delete this academic session?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Delete session</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
