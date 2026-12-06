import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { fieldOptionalNumber, fieldOptionalString, fieldString, intent } from "~/utils";
import { Card, ErrorSummary, Field, Input, PageHeader, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit class · RMS" }];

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

  const schoolClass = await prisma.schoolClass.findUnique({ where: { id } });
  if (!schoolClass) throw new Response("Not Found", { status: 404 });

  return json({ schoolClass });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.schoolClass.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/classes", { status: "Class deleted." });
  }

  const name = fieldString(form, "name");
  const section = fieldOptionalString(form, "section");
  const level = fieldOptionalNumber(form, "level");

  const errors: Record<string, string> = {};
  if (!name) errors.name = "Name is required.";
  if (level !== null && !Number.isInteger(level)) {
    errors.level = "Level must be a whole number.";
  }
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    await prisma.schoolClass.update({ where: { id }, data: { name, section, level } });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        name: "A class with that name and section already exists.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/classes", { status: "Class updated." });
}

export default function EditClassPage() {
  const { schoolClass } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit class"
        description={schoolClass.name}
        action={
          <Link to="/admin/classes" className="text-brand-600 hover:underline">
            Back to classes
          </Link>
        }
      />

      <Card title="Class details">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-3">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" defaultValue={schoolClass.name} required />
          </Field>
          <Field label="Section" name="section" error={errors?.section} hint="Optional">
            <Input id="section" name="section" defaultValue={schoolClass.section ?? ""} />
          </Field>
          <Field label="Level" name="level" error={errors?.level} hint="Optional">
            <Input
              id="level"
              name="level"
              type="number"
              min={1}
              defaultValue={schoolClass.level ?? ""}
            />
          </Field>
          <div className="md:col-span-3">
            <SubmitButton>Save changes</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Delete class">
          <p className="mb-4 text-sm text-gray-600">
            Deleting this class removes its subject assignments and related records.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Delete this class?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Delete class</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
