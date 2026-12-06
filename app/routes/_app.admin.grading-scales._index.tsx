import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldNumber, fieldOptionalNumber, fieldOptionalString, fieldString } from "~/utils";
import {
  Alert,
  Card,
  EmptyState,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  SubmitButton,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Grading scales · RMS" }];

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);
  const { value, headers } = await readFlash(request);

  const scales = await prisma.gradingScale.findMany({ orderBy: { minScore: "desc" } });

  return json({ scales, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);
  const form = await request.formData();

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

  await prisma.gradingScale.create({
    data: {
      name,
      minScore: minScore as number,
      maxScore: maxScore as number,
      grade,
      remark,
      gradePoint,
    },
  });

  return redirectWithFlash(request, "/admin/grading-scales", { status: "Grading scale created." });
}

export default function GradingScalesPage() {
  const { scales, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader title="Grading scales" description="Define the grade boundaries used for results." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Create grading scale">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-3">
          <Field label="Name" name="name" error={errors?.name} hint="Optional">
            <Input id="name" name="name" />
          </Field>
          <Field label="Minimum score" name="minScore" error={errors?.minScore}>
            <Input id="minScore" name="minScore" type="number" step="any" required />
          </Field>
          <Field label="Maximum score" name="maxScore" error={errors?.maxScore}>
            <Input id="maxScore" name="maxScore" type="number" step="any" required />
          </Field>
          <Field label="Grade" name="grade" error={errors?.grade}>
            <Input id="grade" name="grade" required />
          </Field>
          <Field label="Grade point" name="gradePoint" error={errors?.gradePoint} hint="Optional">
            <Input id="gradePoint" name="gradePoint" type="number" step="any" />
          </Field>
          <Field label="Remark" name="remark" error={errors?.remark}>
            <Input id="remark" name="remark" required />
          </Field>
          <div className="md:col-span-3">
            <SubmitButton>Create grading scale</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All grading scales">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Name</Th>
                <Th>Min</Th>
                <Th>Max</Th>
                <Th>Grade</Th>
                <Th>Grade point</Th>
                <Th>Remark</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {scales.length === 0 ? (
                <EmptyState colSpan={7} message="No grading scales yet." />
              ) : (
                scales.map((scale) => (
                  <tr key={scale.id}>
                    <Td className="font-medium text-gray-900">{scale.name ?? "—"}</Td>
                    <Td>{scale.minScore}</Td>
                    <Td>{scale.maxScore}</Td>
                    <Td>{scale.grade}</Td>
                    <Td>{scale.gradePoint ?? "—"}</Td>
                    <Td>{scale.remark}</Td>
                    <Td>
                      <Link
                        to={`/admin/grading-scales/${scale.id}`}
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
