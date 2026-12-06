import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldString } from "~/utils";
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

export const meta: MetaFunction = () => [{ title: "Subjects · RMS" }];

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

  const subjects = await prisma.subject.findMany({ orderBy: { name: "asc" } });

  return json({ subjects, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);
  const form = await request.formData();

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
    await prisma.subject.create({ data: { name, code, isCore } });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        code: "That subject code is already taken.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/subjects", { status: "Subject created." });
}

export default function SubjectsPage() {
  const { subjects, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader title="Subjects" description="Create and manage subjects." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Create subject">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" required />
          </Field>
          <Field label="Code" name="code" error={errors?.code}>
            <Input id="code" name="code" required />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isCore"
                value="1"
                defaultChecked
                className="h-4 w-4 rounded border-gray-300"
              />
              Core subject
            </label>
          </div>
          <div className="md:col-span-2">
            <SubmitButton>Create subject</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All subjects">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Name</Th>
                <Th>Code</Th>
                <Th>Core</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {subjects.length === 0 ? (
                <EmptyState colSpan={4} message="No subjects yet." />
              ) : (
                subjects.map((subject) => (
                  <tr key={subject.id}>
                    <Td className="font-medium text-gray-900">{subject.name}</Td>
                    <Td>{subject.code}</Td>
                    <Td>{subject.isCore ? "Yes" : "No"}</Td>
                    <Td>
                      <Link
                        to={`/admin/subjects/${subject.id}`}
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
