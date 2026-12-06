import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldString, formatDate } from "~/utils";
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

export const meta: MetaFunction = () => [{ title: "Academic sessions · RMS" }];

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

  const sessions = await prisma.academicSession.findMany({
    orderBy: { startDate: "desc" },
    include: { _count: { select: { terms: true } } },
  });

  return json({ sessions, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  const user = await requireRole(request, ["admin"]);
  const form = await request.formData();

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
      if (isCurrent) {
        await tx.academicSession.updateMany({
          where: { isCurrent: true },
          data: { isCurrent: false },
        });
      }
      await tx.academicSession.create({
        data: {
          name,
          startDate: new Date(startDate),
          endDate: new Date(endDate),
          isCurrent,
          createdBy: user.id,
        },
      });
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

  return redirectWithFlash(request, "/admin/sessions", { status: "Academic session created." });
}

export default function AcademicSessionsPage() {
  const { sessions, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader title="Academic sessions" description="Create and manage academic sessions." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Create academic session">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-2">
          <Field label="Name" name="name" error={errors?.name}>
            <Input id="name" name="name" required />
          </Field>
          <div className="flex items-end pb-2">
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isCurrent"
                value="1"
                className="h-4 w-4 rounded border-gray-300"
              />
              Set as current session
            </label>
          </div>
          <Field label="Start date" name="startDate" error={errors?.startDate}>
            <Input id="startDate" name="startDate" type="date" required />
          </Field>
          <Field label="End date" name="endDate" error={errors?.endDate}>
            <Input id="endDate" name="endDate" type="date" required />
          </Field>
          <div className="md:col-span-2">
            <SubmitButton>Create session</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All sessions">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Name</Th>
                <Th>Start</Th>
                <Th>End</Th>
                <Th>Current</Th>
                <Th>Terms</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {sessions.length === 0 ? (
                <EmptyState colSpan={6} message="No academic sessions yet." />
              ) : (
                sessions.map((session) => (
                  <tr key={session.id}>
                    <Td className="font-medium text-gray-900">{session.name}</Td>
                    <Td>{formatDate(session.startDate)}</Td>
                    <Td>{formatDate(session.endDate)}</Td>
                    <Td>{session.isCurrent ? "Yes" : "No"}</Td>
                    <Td>{session._count.terms}</Td>
                    <Td>
                      <Link
                        to={`/admin/sessions/${session.id}`}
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
