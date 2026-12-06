import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";
import { Prisma } from "@prisma/client";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import {
  classLabel,
  dateInputValue,
  fieldNumber,
  fieldOptionalString,
  fieldString,
  intent,
} from "~/utils";
import {
  Alert,
  Card,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  Select,
  StatusBadge,
  SubmitButton,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit student · RMS" }];

const STATUSES = ["active", "graduated", "withdrawn"];
const GENDERS = ["male", "female", "other"];

function parseDate(value: string | null | undefined): Date | null {
  if (!value) return null;
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? null : date;
}

export async function loader({ request, params }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const student = await prisma.student.findUnique({
    where: { id },
    include: { schoolClass: true },
  });
  if (!student || student.deletedAt) throw new Response("Not Found", { status: 404 });

  const [classes, studentUsers] = await Promise.all([
    prisma.schoolClass.findMany({ orderBy: [{ name: "asc" }, { section: "asc" }] }),
    prisma.user.findMany({
      where: { roles: { some: { role: { name: "student" } } } },
      orderBy: { name: "asc" },
    }),
  ]);

  const { value, headers } = await readFlash(request);

  return json(
    {
      student: {
        id: student.id,
        admissionNumber: student.admissionNumber,
        firstName: student.firstName,
        lastName: student.lastName,
        otherNames: student.otherNames,
        gender: student.gender,
        dateOfBirth: student.dateOfBirth,
        schoolClassId: student.schoolClassId,
        guardianName: student.guardianName,
        guardianPhone: student.guardianPhone,
        guardianEmail: student.guardianEmail,
        address: student.address,
        status: student.status,
        enrolledAt: student.enrolledAt,
        userId: student.userId,
        className: classLabel(student.schoolClass),
      },
      classes: classes.map((schoolClass) => ({
        id: schoolClass.id,
        label: classLabel(schoolClass),
      })),
      studentUsers: studentUsers.map((user) => ({ id: user.id, name: user.name })),
      statuses: STATUSES,
      genders: GENDERS,
      status: value,
    },
    { headers },
  );
}

export async function action({ request, params }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();
  const action_ = intent(form);

  if (action_ === "delete") {
    await prisma.student.update({
      where: { id },
      data: { deletedAt: new Date(), status: "withdrawn" },
    });
    return redirectWithFlash(request, "/admin/students", { status: "Student archived." });
  }

  const admissionNumber = fieldString(form, "admissionNumber");
  const firstName = fieldString(form, "firstName");
  const lastName = fieldString(form, "lastName");

  const errors: Record<string, string> = {};
  if (!admissionNumber) errors.admissionNumber = "Admission number is required.";
  if (!firstName) errors.firstName = "First name is required.";
  if (!lastName) errors.lastName = "Last name is required.";
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  const statusValue = fieldString(form, "status") || "active";

  try {
    await prisma.student.update({
      where: { id },
      data: {
        admissionNumber,
        firstName,
        lastName,
        otherNames: fieldOptionalString(form, "otherNames"),
        gender: fieldOptionalString(form, "gender"),
        dateOfBirth: parseDate(fieldOptionalString(form, "dateOfBirth")),
        schoolClassId: fieldNumber(form, "schoolClassId"),
        guardianName: fieldOptionalString(form, "guardianName"),
        guardianPhone: fieldOptionalString(form, "guardianPhone"),
        guardianEmail: fieldOptionalString(form, "guardianEmail"),
        address: fieldOptionalString(form, "address"),
        status: statusValue,
        enrolledAt: parseDate(fieldOptionalString(form, "enrolledAt")),
        userId: fieldNumber(form, "userId"),
      },
    });
  } catch (error) {
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === "P2002") {
      const uniqueErrors: Record<string, string> = {
        admissionNumber: "That admission number is already in use.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/students", { status: "Student updated." });
}

export default function EditStudentPage() {
  const { student, classes, studentUsers, statuses, genders, status } =
    useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit student"
        description={`${student.firstName} ${student.lastName}${
          student.className !== "—" ? ` · ${student.className}` : ""
        }`}
        action={
          <Link to="/admin/students" className="text-sm text-brand-600 hover:text-brand-500">
            Back to students
          </Link>
        }
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="lg:col-span-2">
          <Card title="Student details">
            <ErrorSummary errors={errors} />
            <Form method="post" className="space-y-4">
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="Admission number" name="admissionNumber" error={errors?.admissionNumber}>
                  <Input
                    id="admissionNumber"
                    name="admissionNumber"
                    defaultValue={student.admissionNumber}
                    required
                  />
                </Field>
                <Field label="Class" name="schoolClassId">
                  <Select
                    id="schoolClassId"
                    name="schoolClassId"
                    defaultValue={student.schoolClassId ? String(student.schoolClassId) : ""}
                  >
                    <option value="">Unassigned</option>
                    {classes.map((schoolClass) => (
                      <option key={schoolClass.id} value={schoolClass.id}>
                        {schoolClass.label}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="First name" name="firstName" error={errors?.firstName}>
                  <Input id="firstName" name="firstName" defaultValue={student.firstName} required />
                </Field>
                <Field label="Last name" name="lastName" error={errors?.lastName}>
                  <Input id="lastName" name="lastName" defaultValue={student.lastName} required />
                </Field>
                <Field label="Other names" name="otherNames">
                  <Input id="otherNames" name="otherNames" defaultValue={student.otherNames ?? ""} />
                </Field>
                <Field label="Gender" name="gender">
                  <Select id="gender" name="gender" defaultValue={student.gender ?? ""}>
                    <option value="">Select…</option>
                    {genders.map((value) => (
                      <option key={value} value={value}>
                        {value}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Date of birth" name="dateOfBirth">
                  <Input
                    id="dateOfBirth"
                    name="dateOfBirth"
                    type="date"
                    defaultValue={dateInputValue(student.dateOfBirth)}
                  />
                </Field>
                <Field label="Enrolled on" name="enrolledAt">
                  <Input
                    id="enrolledAt"
                    name="enrolledAt"
                    type="date"
                    defaultValue={dateInputValue(student.enrolledAt)}
                  />
                </Field>
                <Field label="Status" name="status">
                  <Select id="status" name="status" defaultValue={student.status}>
                    {statuses.map((value) => (
                      <option key={value} value={value}>
                        {value}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Linked user" name="userId">
                  <Select
                    id="userId"
                    name="userId"
                    defaultValue={student.userId ? String(student.userId) : ""}
                  >
                    <option value="">None</option>
                    {studentUsers.map((user) => (
                      <option key={user.id} value={user.id}>
                        {user.name}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Guardian name" name="guardianName">
                  <Input id="guardianName" name="guardianName" defaultValue={student.guardianName ?? ""} />
                </Field>
                <Field label="Guardian phone" name="guardianPhone">
                  <Input id="guardianPhone" name="guardianPhone" defaultValue={student.guardianPhone ?? ""} />
                </Field>
                <Field label="Guardian email" name="guardianEmail">
                  <Input
                    id="guardianEmail"
                    name="guardianEmail"
                    type="email"
                    defaultValue={student.guardianEmail ?? ""}
                  />
                </Field>
                <div className="sm:col-span-2">
                  <Field label="Address" name="address">
                    <Input id="address" name="address" defaultValue={student.address ?? ""} />
                  </Field>
                </div>
              </div>
              <SubmitButton>Save changes</SubmitButton>
            </Form>
          </Card>
        </div>

        <div>
          <Card title="Status">
            <div className="flex items-center gap-2 text-sm text-gray-600">
              Current status: <StatusBadge status={student.status} />
            </div>
          </Card>

          <div className="mt-6">
            <Card title="Archive student">
              <p className="mb-4 text-sm text-gray-600">
                Archiving marks the student as withdrawn and hides them from the active list.
              </p>
              <Form
                method="post"
                onSubmit={(event) => {
                  if (!window.confirm("Are you sure you want to archive this student?")) {
                    event.preventDefault();
                  }
                }}
              >
                <input type="hidden" name="_intent" value="delete" />
                <SubmitButton variant="danger">Archive student</SubmitButton>
              </Form>
            </Card>
          </div>
        </div>
      </div>
    </>
  );
}
