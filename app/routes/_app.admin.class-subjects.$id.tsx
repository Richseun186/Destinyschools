import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { redirectWithFlash } from "~/session.server";
import { classLabel, fieldOptionalNumber, intent } from "~/utils";
import { Card, ErrorSummary, Field, PageHeader, Select, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit class subject · RMS" }];

export async function loader({ params, request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const [assignment, teachers] = await Promise.all([
    prisma.classSubject.findUnique({
      where: { id },
      include: { schoolClass: true, subject: true, teacher: true },
    }),
    prisma.user.findMany({
      where: { roles: { some: { role: { name: "teacher" } } } },
      orderBy: { name: "asc" },
    }),
  ]);
  if (!assignment) throw new Response("Not Found", { status: 404 });

  return json({ assignment, teachers });
}

export async function action({ params, request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();

  if (intent(form) === "delete") {
    await prisma.classSubject.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/class-subjects", {
      status: "Assignment removed.",
    });
  }

  const teacherId = fieldOptionalNumber(form, "teacherId");
  const errors: Record<string, string> = {};
  if (teacherId !== null) {
    const teacher = await prisma.user.findUnique({ where: { id: teacherId } });
    if (!teacher) errors.teacherId = "Selected teacher does not exist.";
  }
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  await prisma.classSubject.update({ where: { id }, data: { teacherId } });

  return redirectWithFlash(request, "/admin/class-subjects", { status: "Assignment updated." });
}

export default function EditClassSubjectPage() {
  const { assignment, teachers } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit class subject"
        description={`${classLabel(assignment.schoolClass)} · ${assignment.subject.name}`}
        action={
          <Link to="/admin/class-subjects" className="text-brand-600 hover:underline">
            Back to assignments
          </Link>
        }
      />

      <Card title="Assignment details">
        <dl className="mb-4 grid gap-2 text-sm md:grid-cols-2">
          <div>
            <dt className="text-gray-500">Class</dt>
            <dd className="font-medium text-gray-900">{classLabel(assignment.schoolClass)}</dd>
          </div>
          <div>
            <dt className="text-gray-500">Subject</dt>
            <dd className="font-medium text-gray-900">{assignment.subject.name}</dd>
          </div>
        </dl>
        <ErrorSummary errors={errors} />
        <Form method="post" className="space-y-4">
          <input type="hidden" name="_intent" value="update" />
          <Field label="Teacher" name="teacherId" error={errors?.teacherId} hint="Optional">
            <Select
              id="teacherId"
              name="teacherId"
              defaultValue={assignment.teacherId ? String(assignment.teacherId) : ""}
            >
              <option value="">Unassigned</option>
              {teachers.map((teacher) => (
                <option key={teacher.id} value={teacher.id}>
                  {teacher.name}
                </option>
              ))}
            </Select>
          </Field>
          <SubmitButton>Save changes</SubmitButton>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="Remove assignment">
          <p className="mb-4 text-sm text-gray-600">
            This removes the subject from the class and cannot be undone.
          </p>
          <Form
            method="post"
            onSubmit={(event) => {
              if (!window.confirm("Remove this assignment?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <SubmitButton variant="danger">Remove assignment</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
