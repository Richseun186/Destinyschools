import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldOptionalNumber, fieldOptionalString, fieldString } from "~/utils";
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

export const meta: MetaFunction = () => [{ title: "Classes · RMS" }];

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

  const classes = await prisma.schoolClass.findMany({
    orderBy: [{ level: "asc" }, { name: "asc" }],
    include: { _count: { select: { students: true } } },
  });

  return json({ classes, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);
  const form = await request.formData();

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
    await prisma.schoolClass.create({ data: { name, section, level } });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        name: "A class with that name and section already exists.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/classes", { status: "Class created." });
}

export default function ClassesPage() {
  const { classes, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader title="Classes" description="Create and manage school classes." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Create class">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-3">
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" required />
          </Field>
          <Field label="Section" name="section" error={errors?.section} hint="Optional">
            <Input id="section" name="section" />
          </Field>
          <Field label="Level" name="level" error={errors?.level} hint="Optional">
            <Input id="level" name="level" type="number" min={1} />
          </Field>
          <div className="md:col-span-3">
            <SubmitButton>Create class</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All classes">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Name</Th>
                <Th>Section</Th>
                <Th>Level</Th>
                <Th>Students</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {classes.length === 0 ? (
                <EmptyState colSpan={5} message="No classes yet." />
              ) : (
                classes.map((schoolClass) => (
                  <tr key={schoolClass.id}>
                    <Td className="font-medium text-gray-900">{schoolClass.name}</Td>
                    <Td>{schoolClass.section ?? "—"}</Td>
                    <Td>{schoolClass.level ?? "—"}</Td>
                    <Td>{schoolClass._count.students}</Td>
                    <Td>
                      <Link
                        to={`/admin/classes/${schoolClass.id}`}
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
