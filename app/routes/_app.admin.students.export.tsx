import type { LoaderFunctionArgs } from "@remix-run/node";
import Papa from "papaparse";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { classLabel, dateInputValue } from "~/utils";

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const students = await prisma.student.findMany({
    where: { deletedAt: null },
    include: { schoolClass: true },
    orderBy: [{ lastName: "asc" }, { firstName: "asc" }],
  });

  const rows = students.map((student) => ({
    admission_number: student.admissionNumber,
    first_name: student.firstName,
    last_name: student.lastName,
    other_names: student.otherNames ?? "",
    gender: student.gender ?? "",
    date_of_birth: student.dateOfBirth ? dateInputValue(student.dateOfBirth) : "",
    class: student.schoolClass ? classLabel(student.schoolClass) : "",
    guardian_name: student.guardianName ?? "",
    guardian_phone: student.guardianPhone ?? "",
    guardian_email: student.guardianEmail ?? "",
    address: student.address ?? "",
    status: student.status,
    enrolled_at: student.enrolledAt ? dateInputValue(student.enrolledAt) : "",
  }));

  const csv = Papa.unparse(rows);

  return new Response(csv, {
    headers: {
      "Content-Type": "text/csv; charset=utf-8",
      "Content-Disposition": 'attachment; filename="students.csv"',
    },
  });
}
