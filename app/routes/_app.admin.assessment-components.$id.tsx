import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldNumber, fieldOptionalNumber, fieldString, intent } from "~/utils";
import { Card, ErrorSummary, Field, Input, PageHeader, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit assessment component · RMS" }];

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

  const component = await prisma.assessmentComponent.findUnique({ where: { id } });
  if (!component) throw new Response("Not Found", { status: 404 });

  return json({ component });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.assessmentComponent.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/assessment-components", {
      status: "Assessment component deleted.",
    });
  }

  const name = fieldString(form, "name");
  const maxScore = fieldNumber(form, "maxScore");
  const sortOrder = fieldOptionalNumber(form, "sortOrder");
  const isExam = fieldBoolean(form, "isExam");

  const errors: Record<string, string> = {};
  if (!name) errors.name = "Name is required.";
  if (maxScore === null) errors.maxScore = "Maximum score is required.";
  if (sortOrder !== null && !Number.isInteger(sortOrder)) {
    errors.sortOrder = "Sort order must be a whole number.";
  }
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    await prisma.assessmentComponent.update({
      where: { id },
      data: {
        name,
        maxScore: maxScore as number,
        sortOrder: sortOrder ?? 0,
        isExam,
      },
    });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        name: "An assessment component with that name already exists.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/assessment-components", {
    status: "Assessment component updated.",
  });
}

export default function EditAssessmentComponentPage() {
  const { component } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit assessment component"
        description={component.name}
        action={
          <Link to="/admin/assessment-components" className="text-brand-600 hover:underline">
            Back to components
          </Link>
        }
      />

      <Card title="Component details">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" defaultValue={component.name} required />
          </Field>
          <Field label="Maximum score" name="maxScore" error={errors?.maxScore}>
            <Input
              id="maxScore"
              name="maxScore"
              type="number"
              step="any"
              defaultValue={component.maxScore}
              required
            />
          </Field>
          <Field label="Sort order" name="sortOrder" error={errors?.sortOrder} hint="Defaults to 0">
            <Input
              id="sortOrder"
              name="sortOrder"
              type="number"
              min={0}
              defaultValue={component.sortOrder}
            />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isExam"
                value="1"
                defaultChecked={component.isExam}
                className="h-4 w-4 rounded border-gray-300"
              />
              This component is an exam
            </label>
          </div>
          <div className="md:col-span-2">
            <SubmitButton>Save changes</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Delete component">
          <p className="mb-4 text-sm text-gray-600">
            Deleting this component removes its related scores.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Delete this assessment component?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Delete component</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
