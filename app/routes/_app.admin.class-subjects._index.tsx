import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { classLabel, fieldNumber, fieldOptionalNumber } from "~/utils";
import {
  Alert,
  Card,
  EmptyState,
  ErrorSummary,
  Field,
  PageHeader,
  Select,
  SubmitButton,
  Table,
  Td,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Class subjects · RMS" }];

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

  const [assignments, classes, subjects, teachers] = await Promise.all([
    prisma.classSubject.findMany({
      orderBy: [{ schoolClassId: "asc" }, { subjectId: "asc" }],
      include: { schoolClass: true, subject: true, teacher: true },
    }),
    prisma.schoolClass.findMany({ orderBy: { name: "asc" } }),
    prisma.subject.findMany({ orderBy: { name: "asc" } }),
    prisma.user.findMany({
      where: { roles: { some: { role: { name: "teacher" } } } },
      orderBy: { name: "asc" },
    }),
  ]);

  return json({ assignments, classes, subjects, teachers, status: value }, { headers });
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);
  const form = await request.formData();

  const schoolClassId = fieldNumber(form, "schoolClassId");
  const subjectId = fieldNumber(form, "subjectId");
  const teacherId = fieldOptionalNumber(form, "teacherId");

  const errors: Record<string, string> = {};
  if (schoolClassId === null) errors.schoolClassId = "Class is required.";
  if (subjectId === null) errors.subjectId = "Subject is required.";
  if (schoolClassId !== null) {
    const schoolClass = await prisma.schoolClass.findUnique({ where: { id: schoolClassId } });
    if (!schoolClass) errors.schoolClassId = "Selected class does not exist.";
  }
  if (subjectId !== null) {
    const subject = await prisma.subject.findUnique({ where: { id: subjectId } });
    if (!subject) errors.subjectId = "Selected subject does not exist.";
  }
  if (teacherId !== null) {
    const teacher = await prisma.user.findUnique({ where: { id: teacherId } });
    if (!teacher) errors.teacherId = "Selected teacher does not exist.";
  }
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    await prisma.classSubject.create({
      data: {
        schoolClassId: schoolClassId as number,
        subjectId: subjectId as number,
        teacherId,
      },
    });
  } catch (error) {
    if (isUniqueError(error)) {
      const uniqueErrors: Record<string, string> = {
        subjectId: "That subject is already assigned to this class.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/class-subjects", {
    status: "Subject assigned to class.",
  });
}

export default function ClassSubjectsPage() {
  const { assignments, classes, subjects, teachers, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Class subjects"
        description="Assign subjects to classes and optionally a teacher."
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Assign subject to class">
        <ErrorSummary errors={errors} />
        <Form method="post" className="grid gap-4 md:grid-cols-3">
          <Field label="Class" name="schoolClassId" error={errors?.schoolClassId}>
            <Select id="schoolClassId" name="schoolClassId" defaultValue="" required>
              <option value="">Select class…</option>
              {classes.map((schoolClass) => (
                <option key={schoolClass.id} value={schoolClass.id}>
                  {classLabel(schoolClass)}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Subject" name="subjectId" error={errors?.subjectId}>
            <Select id="subjectId" name="subjectId" defaultValue="" required>
              <option value="">Select subject…</option>
              {subjects.map((subject) => (
                <option key={subject.id} value={subject.id}>
                  {subject.name}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Teacher" name="teacherId" error={errors?.teacherId} hint="Optional">
            <Select id="teacherId" name="teacherId" defaultValue="">
              <option value="">Unassigned</option>
              {teachers.map((teacher) => (
                <option key={teacher.id} value={teacher.id}>
                  {teacher.name}
                </option>
              ))}
            </Select>
          </Field>
          <div className="md:col-span-3">
            <SubmitButton>Assign subject</SubmitButton>
          </div>
        </Form>
      </Card>

      <div className="mt-6">
        <Card title="All assignments">
          <Table>
            <thead className="bg-gray-50">
              <tr>
                <Th>Class</Th>
                <Th>Subject</Th>
                <Th>Teacher</Th>
                <Th />
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-100">
              {assignments.length === 0 ? (
                <EmptyState colSpan={4} message="No subject assignments yet." />
              ) : (
                assignments.map((assignment) => (
                  <tr key={assignment.id}>
                    <Td className="font-medium text-gray-900">
                      {classLabel(assignment.schoolClass)}
                    </Td>
                    <Td>{assignment.subject.name}</Td>
                    <Td>{assignment.teacher?.name ?? "—"}</Td>
                    <Td>
                      <Link
                        to={`/admin/class-subjects/${assignment.id}`}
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
