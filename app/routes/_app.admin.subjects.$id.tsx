import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldString, intent } from "~/utils";
import { Card, ErrorSummary, Field, Input, PageHeader, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit subject · RMS" }];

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

  const subject = await prisma.subject.findUnique({ where: { id } });
  if (!subject) throw new Response("Not Found", { status: 404 });

  return json({ subject });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.subject.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/subjects", { status: "Subject deleted." });
  }

  const name = fieldString(form, "name");
  const code = fieldString(form, "code");
  const isCore = fieldBoolean(form, "isCore");

  const errors: Record<string, string> = {};
  if (!name) errors.name = "Name is required.";
  if (!code) errors.code = "Code is required.";
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    await prisma.subject.update({ where: { id }, data: { name, code, isCore } });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        code: "That subject code is already taken.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/subjects", { status: "Subject updated." });
}

export default function EditSubjectPage() {
  const { subject } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit subject"
        description={subject.name}
        action={
          <Link to="/admin/subjects" className="text-brand-600 hover:underline">
            Back to subjects
          </Link>
        }
      />

      <Card title="Subject details">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" defaultValue={subject.name} required />
          </Field>
          <Field label="Code" name="code" error={errors?.code}>
            <Input id="code" name="code" defaultValue={subject.code} required />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isCore"
                value="1"
                defaultChecked={subject.isCore}
                className="h-4 w-4 rounded border-gray-300"
              />
              Core subject
            </label>
          </div>
          <div className="md:col-span-2">
            <SubmitButton>Save changes</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Delete subject">
          <p className="mb-4 text-sm text-gray-600">
            Deleting this subject removes its class assignments and related records.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Delete this subject?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Delete subject</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
