import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldNumber, fieldOptionalNumber, fieldString } from "~/utils";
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

export const meta: MetaFunction = () => [{ title: "Assessment components · RMS" }];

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

  const components = await prisma.assessmentComponent.findMany({
    orderBy: [{ sortOrder: "asc" }, { id: "asc" }],
  });

  return json({ components, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);
  const form = await request.formData();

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
    await prisma.assessmentComponent.create({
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
    status: "Assessment component created.",
  });
}

export default function AssessmentComponentsPage() {
  const { components, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Assessment components"
        description="Define the components (tests, exams, etc.) used when entering scores."
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Create assessment component">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" required />
          </Field>
          <Field label="Maximum score" name="maxScore" error={errors?.maxScore}>
            <Input id="maxScore" name="maxScore" type="number" step="any" required />
          </Field>
          <Field label="Sort order" name="sortOrder" error={errors?.sortOrder} hint="Defaults to 0">
            <Input id="sortOrder" name="sortOrder" type="number" min={0} defaultValue={0} />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isExam"
                value="1"
                className="h-4 w-4 rounded border-gray-300"
              />
              This component is an exam
            </label>
          </div>
          <div className="md:col-span-2">
            <SubmitButton>Create component</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All components">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Name</Th>
                <Th>Max score</Th>
                <Th>Sort order</Th>
                <Th>Exam</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {components.length === 0 ? (
                <EmptyState colSpan={5} message="No assessment components yet." />
              ) : (
                components.map((component) => (
                  <tr key={component.id}>
                    <Td className="font-medium text-gray-900">{component.name}</Td>
                    <Td>{component.maxScore}</Td>
                    <Td>{component.sortOrder}</Td>
                    <Td>{component.isExam ? "Yes" : "No"}</Td>
                    <Td>
                      <Link
                        to={`/admin/assessment-components/${component.id}`}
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
