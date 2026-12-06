import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";
import { Prisma } from "@prisma/client";
import Papa from "papaparse";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import {
  classLabel,
  fieldNumber,
  fieldOptionalString,
  fieldString,
  intent,
} from "~/utils";
import { StudentPromotionService } from "~/services/promotion.server";
import {
  Alert,
  Card,
  EmptyState,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  Select,
  StatusBadge,
  SubmitButton,
  Table,
  Td,
  Textarea,
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Students · RMS" }];

const STATUSES = ["active", "graduated", "withdrawn"];
const GENDERS = ["male", "female", "other"];

function parseDate(value: string | null | undefined): Date | null {
  if (!value) return null;
  const date = new Date(value);
  return Number.isNaN(date.getTime()) ? null : date;
}

/** Resolve a "school_class" CSV value (name + optional section) to a class id. */
async function resolveClassId(value: string | null | undefined): Promise<number | null> {
  if (!value) return null;
  const trimmed = value.trim();
  if (!trimmed) return null;
  const parts = trimmed.split(/\s+/);
  const name = parts[0];
  const section = parts.length > 1 ? parts.slice(1).join(" ") : null;
  const schoolClass = await prisma.schoolClass.findFirst({
    where: section ? { name, section } : { name },
  });
  return schoolClass?.id ?? null;
}

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const url = new URL(request.url);
  const q = url.searchParams.get("q")?.trim() ?? "";
  const classIdRaw = url.searchParams.get("schoolClassId") ?? "";
  const schoolClassId = classIdRaw === "" ? null : Number(classIdRaw);
  const status = url.searchParams.get("status")?.trim() ?? "";

  const where: Prisma.StudentWhereInput = { deletedAt: null };
  if (q) {
    where.OR = [
      { firstName: { contains: q, mode: "insensitive" } },
      { lastName: { contains: q, mode: "insensitive" } },
      { admissionNumber: { contains: q, mode: "insensitive" } },
    ];
  }
  if (schoolClassId !== null && Number.isInteger(schoolClassId)) {
    where.schoolClassId = schoolClassId;
  }
  if (status) where.status = status;

  const [students, classes, sessions, studentUsers] = await Promise.all([
    prisma.student.findMany({
      where,
      include: { schoolClass: true },
      orderBy: [{ lastName: "asc" }, { firstName: "asc" }],
    }),
    prisma.schoolClass.findMany({ orderBy: [{ name: "asc" }, { section: "asc" }] }),
    prisma.academicSession.findMany({ orderBy: [{ name: "desc" }] }),
    prisma.user.findMany({
      where: { roles: { some: { role: { name: "student" } } } },
      orderBy: { name: "asc" },
    }),
  ]);

  const { value, headers } = await readFlash(request);

  return json(
    {
      students: students.map((student) => ({
        id: student.id,
        admissionNumber: student.admissionNumber,
        fullName: [student.lastName, student.firstName, student.otherNames]
          .filter(Boolean)
          .join(" "),
        className: classLabel(student.schoolClass),
        status: student.status,
        guardianName: student.guardianName,
      })),
      classes: classes.map((schoolClass) => ({
        id: schoolClass.id,
        label: classLabel(schoolClass),
      })),
      sessions: sessions.map((session) => ({ id: session.id, name: session.name })),
      studentUsers: studentUsers.map((user) => ({ id: user.id, name: user.name })),
      filters: { q, schoolClassId: schoolClassId ?? "", status },
      statuses: STATUSES,
      genders: GENDERS,
      status: value,
    },
    { headers },
  );
}

export async function action({ request }: ActionFunctionArgs) {
  const currentUser = await requireRole(request, ["admin"]);
  const form = await request.formData();
  const action_ = intent(form);

  if (action_ === "create") {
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
      await prisma.student.create({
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

    return redirectWithFlash(request, "/admin/students", { status: "Student created." });
  }

  if (action_ === "import") {
    const file = form.get("file");
    if (!(file instanceof File) || file.size === 0) {
      const importErrors: Record<string, string> = {
        file: "Please choose a CSV file to import.",
      };
      return json({ errors: importErrors }, { status: 422 });
    }

    const text = await file.text();
    const parsed = Papa.parse<Record<string, string>>(text, {
      header: true,
      skipEmptyLines: true,
    });

    let imported = 0;
    for (const row of parsed.data) {
      const admissionNumber = String(row.admission_number ?? "").trim();
      const firstName = String(row.first_name ?? "").trim();
      const lastName = String(row.last_name ?? "").trim();
      if (!admissionNumber || !firstName || !lastName) continue;

      const otherNames = String(row.other_names ?? "").trim() || null;
      const gender = String(row.gender ?? "").trim() || null;
      const dateOfBirth = parseDate(String(row.date_of_birth ?? "").trim() || null);
      const schoolClassId = await resolveClassId(row.school_class);
      const guardianName = String(row.guardian_name ?? "").trim() || null;
      const guardianPhone = String(row.guardian_phone ?? "").trim() || null;
      const guardianEmail = String(row.guardian_email ?? "").trim() || null;
      const address = String(row.address ?? "").trim() || null;
      const statusValue = String(row.status ?? "").trim() || "active";

      const data = {
        firstName,
        lastName,
        otherNames,
        gender,
        dateOfBirth,
        schoolClassId,
        guardianName,
        guardianPhone,
        guardianEmail,
        address,
        status: statusValue,
      };

      await prisma.student.upsert({
        where: { admissionNumber },
        create: { admissionNumber, ...data },
        update: data,
      });
      imported += 1;
    }

    return redirectWithFlash(request, "/admin/students", {
      status: `${imported} student(s) imported.`,
    });
  }

  if (action_ === "promote") {
    const fromClassId = fieldNumber(form, "fromClassId");
    const toClassId = fieldNumber(form, "toClassId");
    const academicSessionId = fieldNumber(form, "academicSessionId");
    const remarks = fieldOptionalString(form, "remarks");
    const studentIds = form
      .getAll("studentIds")
      .map((value) => Number(value))
      .filter((value) => Number.isInteger(value));

    const service = new StudentPromotionService();
    let promoted = 0;

    if (fromClassId !== null) {
      promoted = await service.promoteClass(
        fromClassId,
        toClassId,
        academicSessionId,
        currentUser.id,
        remarks,
      );
    } else if (studentIds.length > 0) {
      promoted = await service.promote(
        studentIds,
        toClassId,
        academicSessionId,
        currentUser.id,
        remarks,
      );
    }

    return redirectWithFlash(request, "/admin/students", {
      status: `${promoted} student(s) promoted.`,
    });
  }

  const unknownErrors: Record<string, string> = { _form: "Unknown action." };
  return json({ errors: unknownErrors }, { status: 400 });
}

export default function StudentsIndexPage() {
  const { students, classes, sessions, studentUsers, filters, statuses, genders, status } =
    useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Students"
        description="Manage student records, import and promotion."
        action={
          <Link
            to="/admin/students/export"
            className="rounded-md bg-white px-4 py-2 text-sm font-medium text-gray-700 ring-1 ring-gray-300 hover:bg-gray-50"
          >
            Export CSV
          </Link>
        }
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card title="Filter">
        <Form method="get" className="flex flex-wrap items-end gap-3">
          <Field label="Search" name="q">
            <Input id="q" name="q" defaultValue={filters.q} placeholder="Name or admission no." />
          </Field>
          <Field label="Class" name="schoolClassId">
            <Select id="schoolClassId" name="schoolClassId" defaultValue={String(filters.schoolClassId)}>
              <option value="">All classes</option>
              {classes.map((schoolClass) => (
                <option key={schoolClass.id} value={schoolClass.id}>
                  {schoolClass.label}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Status" name="status">
            <Select id="status" name="status" defaultValue={filters.status}>
              <option value="">All statuses</option>
              {statuses.map((value) => (
                <option key={value} value={value}>
                  {value}
                </option>
              ))}
            </Select>
          </Field>
          <SubmitButton variant="secondary">Apply</SubmitButton>
        </Form>
      </Card>

      <div className="mt-6 grid gap-6 lg:grid-cols-2">
        <Card title="Add student">
          <ErrorSummary errors={errors} />
          <Form method="post" className="space-y-4">
            <input type="hidden" name="_intent" value="create" />
            <div className="grid gap-4 sm:grid-cols-2">
              <Field label="Admission number" name="admissionNumber" error={errors?.admissionNumber}>
                <Input id="admissionNumber" name="admissionNumber" required />
              </Field>
              <Field label="Class" name="schoolClassId" error={errors?.schoolClassId}>
                <Select id="create-schoolClassId" name="schoolClassId">
                  <option value="">Unassigned</option>
                  {classes.map((schoolClass) => (
                    <option key={schoolClass.id} value={schoolClass.id}>
                      {schoolClass.label}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="First name" name="firstName" error={errors?.firstName}>
                <Input id="firstName" name="firstName" required />
              </Field>
              <Field label="Last name" name="lastName" error={errors?.lastName}>
                <Input id="lastName" name="lastName" required />
              </Field>
              <Field label="Other names" name="otherNames">
                <Input id="otherNames" name="otherNames" />
              </Field>
              <Field label="Gender" name="gender">
                <Select id="gender" name="gender">
                  <option value="">Select…</option>
                  {genders.map((value) => (
                    <option key={value} value={value}>
                      {value}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Date of birth" name="dateOfBirth">
                <Input id="dateOfBirth" name="dateOfBirth" type="date" />
              </Field>
              <Field label="Enrolled on" name="enrolledAt">
                <Input id="enrolledAt" name="enrolledAt" type="date" />
              </Field>
              <Field label="Status" name="status">
                <Select id="create-status" name="status" defaultValue="active">
                  {statuses.map((value) => (
                    <option key={value} value={value}>
                      {value}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Linked user" name="userId">
                <Select id="userId" name="userId">
                  <option value="">None</option>
                  {studentUsers.map((user) => (
                    <option key={user.id} value={user.id}>
                      {user.name}
                    </option>
                  ))}
                </Select>
              </Field>
              <Field label="Guardian name" name="guardianName">
                <Input id="guardianName" name="guardianName" />
              </Field>
              <Field label="Guardian phone" name="guardianPhone">
                <Input id="guardianPhone" name="guardianPhone" />
              </Field>
              <Field label="Guardian email" name="guardianEmail">
                <Input id="guardianEmail" name="guardianEmail" type="email" />
              </Field>
              <div className="sm:col-span-2">
                <Field label="Address" name="address">
                  <Input id="address" name="address" />
                </Field>
              </div>
            </div>
            <SubmitButton>Create student</SubmitButton>
          </Form>
        </Card>

        <div className="space-y-6">
          <Card title="Import students (CSV)">
            <ErrorSummary errors={errors?.file ? { file: errors.file } : undefined} />
            <Form method="post" encType="multipart/form-data" className="flex flex-wrap items-end gap-3">
              <input type="hidden" name="_intent" value="import" />
              <Field label="Spreadsheet" name="file">
                <input
                  id="file"
                  type="file"
                  name="file"
                  accept=".csv"
                  className="mt-1 block w-full text-sm text-gray-700"
                />
              </Field>
              <SubmitButton>Import</SubmitButton>
            </Form>
          </Card>

          <Card title="Promote students">
            <Form method="post" className="space-y-4">
              <input type="hidden" name="_intent" value="promote" />
              <p className="text-sm text-gray-600">
                Promote every active student from one class, or select individual students below.
              </p>
              <div className="grid gap-4 sm:grid-cols-2">
                <Field label="From class" name="fromClassId">
                  <Select id="fromClassId" name="fromClassId">
                    <option value="">Selected students</option>
                    {classes.map((schoolClass) => (
                      <option key={schoolClass.id} value={schoolClass.id}>
                        {schoolClass.label}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="To class" name="toClassId">
                  <Select id="toClassId" name="toClassId">
                    <option value="">Unassigned</option>
                    {classes.map((schoolClass) => (
                      <option key={schoolClass.id} value={schoolClass.id}>
                        {schoolClass.label}
                      </option>
                    ))}
                  </Select>
                </Field>
                <Field label="Academic session" name="academicSessionId">
                  <Select id="academicSessionId" name="academicSessionId">
                    <option value="">None</option>
                    {sessions.map((session) => (
                      <option key={session.id} value={session.id}>
                        {session.name}
                      </option>
                    ))}
                  </Select>
                </Field>
              </div>
              <Field label="Remarks" name="remarks">
                <Textarea id="remarks" name="remarks" rows={2} />
              </Field>

              <Table>
                <thead>
                  <tr>
                    <Th />
                    <Th>Admission No.</Th>
                    <Th>Name</Th>
                    <Th>Class</Th>
                    <Th>Status</Th>
                    <Th>Guardian</Th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-100">
                  {students.length === 0 ? (
                    <EmptyState message="No students found." colSpan={6} />
                  ) : (
                    students.map((student) => (
                      <tr key={student.id}>
                        <Td>
                          <input
                            type="checkbox"
                            name="studentIds"
                            value={student.id}
                            className="rounded border-gray-300"
                          />
                        </Td>
                        <Td>{student.admissionNumber}</Td>
                        <Td className="font-medium text-gray-900">
                          <Link
                            to={`/admin/students/${student.id}`}
                            className="text-brand-600 hover:text-brand-500"
                          >
                            {student.fullName}
                          </Link>
                        </Td>
                        <Td>{student.className}</Td>
                        <Td>
                          <StatusBadge status={student.status} />
                        </Td>
                        <Td>{student.guardianName ?? "—"}</Td>
                      </tr>
                    ))
                  )}
                </tbody>
              </Table>

              <SubmitButton>Promote</SubmitButton>
            </Form>
          </Card>
        </div>
      </div>
    </>
  );
}
