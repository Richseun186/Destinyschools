import type { LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { PDFDocument, StandardFonts, rgb } from "pdf-lib";
import type { PDFFont, PDFPage } from "pdf-lib";
import type { UserWithRoles } from "~/auth.server";

import { prisma } from "~/db.server";
import { requirePermission, userCan } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { classLabel, formatDate } from "~/utils";

export const meta: MetaFunction = () => [{ title: "Report Card · RMS" }];

function fullName(student: {
  firstName: string;
  lastName: string;
  otherNames: string | null;
}): string {
  return [student.lastName, student.firstName, student.otherNames].filter(Boolean).join(" ").trim();
}

async function assertCanView(user: UserWithRoles, studentId: number): Promise<void> {
  if (userCan(user, PERMISSIONS.VIEW_RESULTS)) return;

  const allowed = new Set<number>();
  if (user.student) allowed.add(user.student.id);
  const links = await prisma.parentStudent.findMany({ where: { userId: user.id } });
  for (const link of links) allowed.add(link.studentId);

  if (!allowed.has(studentId)) {
    throw new Response("Forbidden", { status: 403 });
  }
}

export async function loader({ request, params }: LoaderFunctionArgs) {
  const user = await requirePermission(request, [
    PERMISSIONS.VIEW_RESULTS,
    PERMISSIONS.VIEW_OWN_RESULTS,
  ]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) {
    throw new Response("Not Found", { status: 404 });
  }

  const result = await prisma.termResult.findUnique({
    where: { id },
    include: {
      student: { include: { schoolClass: true } },
      schoolClass: true,
      term: { include: { academicSession: true } },
    },
  });

  if (!result) {
    throw new Response("Not Found", { status: 404 });
  }

  await assertCanView(user, result.studentId);

  const [subjectResults, settings, gradingScales] = await Promise.all([
    prisma.subjectResult.findMany({
      where: { studentId: result.studentId, termId: result.termId },
      include: { subject: true },
      orderBy: { subjectId: "asc" },
    }),
    prisma.schoolSetting.findUnique({ where: { id: 1 } }),
    prisma.gradingScale.findMany({ orderBy: { minScore: "desc" } }),
  ]);

  const ascii = (value: string | null | undefined): string =>
    (value ?? "").replace(/[^\x20-\x7E]/g, "-");

  const pageWidth = 595.28;
  const pageHeight = 841.89;
  const margin = 40;
  const contentWidth = pageWidth - margin * 2;

  const doc = await PDFDocument.create();
  const font = await doc.embedFont(StandardFonts.Helvetica);
  const bold = await doc.embedFont(StandardFonts.HelveticaBold);

  const dark = rgb(0.12, 0.16, 0.22);
  const gray = rgb(0.42, 0.45, 0.5);
  const brand = rgb(0.31, 0.27, 0.9);
  const rule = rgb(0.8, 0.82, 0.85);
  const headerBg = rgb(0.93, 0.94, 1);

  let page: PDFPage = doc.addPage([pageWidth, pageHeight]);
  let y = pageHeight - margin;

  const ensure = (space: number): void => {
    if (y - space < margin) {
      page = doc.addPage([pageWidth, pageHeight]);
      y = pageHeight - margin;
    }
  };

  const centered = (text: string, fontRef: PDFFont, size: number, color = dark): void => {
    const value = ascii(text);
    const textWidth = fontRef.widthOfTextAtSize(value, size);
    page.drawText(value, {
      x: (pageWidth - textWidth) / 2,
      y,
      size,
      font: fontRef,
      color,
    });
  };

  const wrapText = (text: string, fontRef: PDFFont, size: number, maxWidth: number): string[] => {
    const words = ascii(text).split(/\s+/).filter(Boolean);
    const lines: string[] = [];
    let current = "";
    for (const word of words) {
      const candidate = current ? `${current} ${word}` : word;
      if (fontRef.widthOfTextAtSize(candidate, size) > maxWidth && current) {
        lines.push(current);
        current = word;
      } else {
        current = candidate;
      }
    }
    if (current) lines.push(current);
    return lines.length > 0 ? lines : [""];
  };

  const kv = (label: string, value: string): void => {
    ensure(16);
    page.drawText(ascii(label) + ":", { x: margin, y, size: 10, font: bold, color: dark });
    page.drawText(ascii(value), { x: margin + 120, y, size: 10, font, color: dark });
    y -= 15;
  };

  const wrap = (text: string, size: number, color = dark): void => {
    for (const line of wrapText(text, font, size, contentWidth)) {
      ensure(14);
      page.drawText(line, { x: margin, y, size, font, color });
      y -= size + 3;
    }
  };

  // ---- Header ---------------------------------------------------------------
  const schoolName = settings?.name ?? "School";
  centered(schoolName, bold, 18, brand);
  y -= 22;
  if (settings?.motto) {
    centered(settings.motto, font, 10, gray);
    y -= 14;
  }
  const contact = [settings?.address, settings?.phone, settings?.email].filter(Boolean).join("  |  ");
  if (contact) {
    centered(contact, font, 9, gray);
    y -= 14;
  }
  page.drawLine({
    start: { x: margin, y },
    end: { x: pageWidth - margin, y },
    thickness: 1.5,
    color: brand,
  });
  y -= 22;
  centered("TERM REPORT CARD", bold, 13, dark);
  y -= 26;

  // ---- Student block --------------------------------------------------------
  kv("Student name", fullName(result.student));
  kv("Admission number", result.student.admissionNumber);
  kv("Class", classLabel(result.schoolClass ?? result.student.schoolClass));
  kv("Session", result.term?.academicSession?.name ?? "-");
  kv("Term", result.term?.name ?? "-");
  y -= 8;

  // ---- Subject table --------------------------------------------------------
  const columns: Array<{ label: string; x: number; width: number }> = [
    { label: "Subject", x: margin, width: 150 },
    { label: "Total", x: margin + 150, width: 55 },
    { label: "Obtainable", x: margin + 205, width: 72 },
    { label: "Grade", x: margin + 277, width: 48 },
    { label: "Point", x: margin + 325, width: 46 },
    { label: "Position", x: margin + 371, width: 58 },
    { label: "Remark", x: margin + 429, width: 86 },
  ];

  const drawTableHeader = (): void => {
    page.drawRectangle({
      x: margin,
      y: y - 5,
      width: contentWidth,
      height: 19,
      color: headerBg,
    });
    for (const column of columns) {
      page.drawText(ascii(column.label), {
        x: column.x + 3,
        y,
        size: 8,
        font: bold,
        color: brand,
      });
    }
    y -= 18;
  };

  ensure(24);
  drawTableHeader();

  const tableRows: string[][] = subjectResults.map((row) => [
    row.subject.name,
    row.totalScore.toFixed(2),
    row.obtainable.toFixed(2),
    row.grade ?? "-",
    row.gradePoint === null ? "-" : row.gradePoint.toFixed(2),
    row.subjectPosition === null ? "-" : String(row.subjectPosition),
    row.remark ?? "-",
  ]);

  if (tableRows.length === 0) {
    tableRows.push(["No subject results recorded.", "-", "-", "-", "-", "-", "-"]);
  }

  for (const row of tableRows) {
    if (y - 16 < margin) {
      page = doc.addPage([pageWidth, pageHeight]);
      y = pageHeight - margin;
      drawTableHeader();
    }
    row.forEach((cell, index) => {
      const column = columns[index];
      page.drawText(ascii(cell).slice(0, 60), {
        x: column.x + 3,
        y,
        size: 8,
        font,
        color: dark,
      });
    });
    y -= 14;
    page.drawLine({
      start: { x: margin, y: y + 3 },
      end: { x: margin + contentWidth, y: y + 3 },
      thickness: 0.5,
      color: rule,
    });
  }

  // Total row
  ensure(18);
  const totalCells = [
    "Total",
    result.totalScore.toFixed(2),
    result.totalObtainable.toFixed(2),
    result.grade ?? "-",
    result.gradePoint === null ? "-" : result.gradePoint.toFixed(2),
    "",
    "",
  ];
  totalCells.forEach((cell, index) => {
    const column = columns[index];
    page.drawText(ascii(cell), { x: column.x + 3, y, size: 8, font: bold, color: dark });
  });
  y -= 20;

  // ---- Summary block --------------------------------------------------------
  kv("Subjects offered", String(result.subjectsOffered));
  kv(
    "Total score",
    `${result.totalScore.toFixed(2)} / ${result.totalObtainable.toFixed(2)}`,
  );
  kv("Average", `${result.average.toFixed(2)}%`);
  kv("Grade", result.grade ?? "-");
  kv(
    "Class position",
    `${result.classPosition ?? "-"}${result.classSize ? ` of ${result.classSize}` : ""}`,
  );
  y -= 8;

  ensure(16);
  page.drawText("Teacher's Comment", { x: margin, y, size: 10, font: bold, color: dark });
  y -= 14;
  wrap(result.teacherComment ?? "-", 10, dark);
  y -= 6;

  ensure(16);
  page.drawText("Principal's Comment", { x: margin, y, size: 10, font: bold, color: dark });
  y -= 14;
  wrap(result.principalComment ?? "-", 10, dark);
  y -= 6;

  // ---- Grade key ------------------------------------------------------------
  if (gradingScales.length > 0) {
    const key = gradingScales
      .map((scale) => `${scale.grade}: ${scale.minScore}-${scale.maxScore}`)
      .join("   ");
    ensure(16);
    page.drawText("Grade key:", { x: margin, y, size: 8, font: bold, color: gray });
    y -= 12;
    for (const line of wrapText(key, font, 8, contentWidth)) {
      ensure(12);
      page.drawText(line, { x: margin, y, size: 8, font, color: gray });
      y -= 11;
    }
  }

  // ---- Footer ---------------------------------------------------------------
  y -= 10;
  ensure(14);
  const footer = `Generated on ${formatDate(new Date())}${
    settings?.name ? ` for ${settings.name}` : ""
  }`;
  const footerWidth = font.widthOfTextAtSize(ascii(footer), 8);
  page.drawText(ascii(footer), {
    x: (pageWidth - footerWidth) / 2,
    y: margin,
    size: 8,
    font,
    color: gray,
  });

  const bytes = await doc.save();
  return new Response(bytes as unknown as BodyInit, {
    status: 200,
    headers: {
      "Content-Type": "application/pdf",
      "Content-Disposition": `attachment; filename="report-card-${result.student.admissionNumber}.pdf"`,
    },
  });
}
