import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { fieldNumber, fieldOptionalNumber, fieldOptionalString, fieldString, intent } from "~/utils";
import { Card, ErrorSummary, Field, Input, PageHeader, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit grading scale · RMS" }];

export async function loader({ params, request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const scale = await prisma.gradingScale.findUnique({ where: { id } });
  if (!scale) throw new Response("Not Found", { status: 404 });

  return json({ scale });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.gradingScale.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/grading-scales", {
      status: "Grading scale deleted.",
    });
  }

  const name = fieldOptionalString(form, "name");
  const minScore = fieldNumber(form, "minScore");
  const maxScore = fieldNumber(form, "maxScore");
  const grade = fieldString(form, "grade");
  const remark = fieldString(form, "remark");
  const gradePoint = fieldOptionalNumber(form, "gradePoint");

  const errors: Record<string, string> = {};
  if (minScore === null) errors.minScore = "Minimum score is required.";
  if (maxScore === null) errors.maxScore = "Maximum score is required.";
  if (minScore !== null && maxScore !== null && minScore > maxScore) {
    errors.maxScore = "Maximum score must be greater than or equal to the minimum score.";
  }
  if (!grade) errors.grade = "Grade is required.";
  if (!remark) errors.remark = "Remark is required.";
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  await prisma.gradingScale.update({
    where: { id },
    data: {
      name,
      minScore: minScore as number,
      maxScore: maxScore as number,
      grade,
      remark,
      gradePoint,
    },
  });

  return redirectWithFlash(request, "/admin/grading-scales", { status: "Grading scale updated." });
}

export default function EditGradingScalePage() {
  const { scale } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit grading scale"
        description={scale.grade}
        action={
          <Link to="/admin/grading-scales" className="text-brand-600 hover:underline">
            Back to grading scales
          </Link>
        }
      />

      <Card title="Grading scale details">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-3">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Name" name="name" error={errors?.name} hint="Optional">
            <Input id="name" name="name" defaultValue={scale.name ?? ""} />
          </Field>
          <Field label="Minimum score" name="minScore" error={errors?.minScore}>
            <Input
              id="minScore"
              name="minScore"
              type="number"
              step="any"
              defaultValue={scale.minScore}
              required
            />
          </Field>
          <Field label="Maximum score" name="maxScore" error={errors?.maxScore}>
            <Input
              id="maxScore"
              name="maxScore"
              type="number"
              step="any"
              defaultValue={scale.maxScore}
              required
            />
          </Field>
          <Field label="Grade" name="grade" error={errors?.grade}>
            <Input id="grade" name="grade" defaultValue={scale.grade} required />
          </Field>
          <Field label="Grade point" name="gradePoint" error={errors?.gradePoint} hint="Optional">
            <Input
              id="gradePoint"
              name="gradePoint"
              type="number"
              step="any"
              defaultValue={scale.gradePoint ?? ""}
            />
          </Field>
          <Field label="Remark" name="remark" error={errors?.remark}>
            <Input id="remark" name="remark" defaultValue={scale.remark} required />
          </Field>
          <div className="md:col-span-3">
            <SubmitButton>Save changes</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Delete grading scale">
          <p className="mb-4 text-sm text-gray-600">
            Deleting this grading scale cannot be undone.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Delete this grading scale?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Delete grading scale</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
