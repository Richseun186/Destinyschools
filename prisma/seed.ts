import { PrismaClient } from "@prisma/client";
import bcrypt from "bcryptjs";

import { ALL_PERMISSIONS, ROLE_PERMISSIONS } from "../app/permissions";

const prisma = new PrismaClient();

// ---------------------------------------------------------------------------
// Reference data
// ---------------------------------------------------------------------------

async function seedRolesAndPermissions() {
  for (const name of ALL_PERMISSIONS) {
    await prisma.permission.upsert({ where: { name }, update: {}, create: { name } });
  }

  for (const [roleName, permissionNames] of Object.entries(ROLE_PERMISSIONS)) {
    const role = await prisma.role.upsert({
      where: { name: roleName },
      update: {},
      create: { name: roleName },
    });

    await prisma.rolePermission.deleteMany({ where: { roleId: role.id } });

    for (const permissionName of permissionNames) {
      const permission = await prisma.permission.findUnique({ where: { name: permissionName } });
      if (!permission) continue;
      await prisma.rolePermission.create({
        data: { roleId: role.id, permissionId: permission.id },
      });
    }
  }
}

async function seedSchoolSettings() {
  await prisma.schoolSetting.upsert({
    where: { id: 1 },
    update: {},
    create: {
      id: 1,
      name: process.env.SCHOOL_NAME ?? "Bright Future College",
      motto: "Knowledge, Integrity, Service",
      address: "12 Education Way, Lagos, Nigeria",
      phone: "+234 800 000 0000",
      email: "info@brightfuture.edu.ng",
      principalName: "Dr. A. O. Balogun",
    },
  });
}

const GRADING_SCALES = [
  { grade: "A", min: 70, max: 100, remark: "Excellent", point: 5 },
  { grade: "B", min: 60, max: 69.99, remark: "Very Good", point: 4 },
  { grade: "C", min: 50, max: 59.99, remark: "Good", point: 3 },
  { grade: "D", min: 45, max: 49.99, remark: "Pass", point: 2 },
  { grade: "E", min: 40, max: 44.99, remark: "Fair", point: 1 },
  { grade: "F", min: 0, max: 39.99, remark: "Fail", point: 0 },
];

async function seedGradingScales() {
  for (const scale of GRADING_SCALES) {
    await prisma.gradingScale.upsert({
      where: { id: GRADING_SCALES.findIndex((s) => s.grade === scale.grade) + 1 },
      update: {
        name: scale.remark,
        minScore: scale.min,
        maxScore: scale.max,
        remark: scale.remark,
        gradePoint: scale.point,
      },
      create: {
        name: scale.remark,
        minScore: scale.min,
        maxScore: scale.max,
        grade: scale.grade,
        remark: scale.remark,
        gradePoint: scale.point,
      },
    });
  }
}

const COMPONENTS = [
  { name: "CA1", max: 20, order: 1, isExam: false },
  { name: "CA2", max: 20, order: 2, isExam: false },
  { name: "Exam", max: 60, order: 3, isExam: true },
];

async function seedAssessmentComponents() {
  for (const component of COMPONENTS) {
    await prisma.assessmentComponent.upsert({
      where: { name: component.name },
      update: { maxScore: component.max, sortOrder: component.order, isExam: component.isExam },
      create: {
        name: component.name,
        maxScore: component.max,
        sortOrder: component.order,
        isExam: component.isExam,
      },
    });
  }
}

// ---------------------------------------------------------------------------
// Administrator
// ---------------------------------------------------------------------------

export async function hashPassword(plain: string): Promise<string> {
  return bcrypt.hash(plain, 10);
}

async function assignRole(userId: number, roleName: string) {
  const role = await prisma.role.findUnique({ where: { name: roleName } });
  if (!role) return;
  await prisma.userRole.upsert({
    where: { userId_roleId: { userId, roleId: role.id } },
    update: {},
    create: { userId, roleId: role.id },
  });
}

async function seedAdmin() {
  const email = process.env.ADMIN_EMAIL ?? "admin@example.com";
  const configured = process.env.ADMIN_PASSWORD;
  const password = configured ?? Math.random().toString(36).slice(-12);
  const name = process.env.ADMIN_NAME ?? "Administrator";

  const existing = await prisma.user.findUnique({ where: { email } });

  const admin = existing
    ? await prisma.user.update({
        where: { email },
        data: { emailVerifiedAt: existing.emailVerifiedAt ?? new Date(), isActive: true },
      })
    : await prisma.user.create({
        data: {
          name,
          email,
          password: await hashPassword(password),
          isActive: true,
          emailVerifiedAt: new Date(),
        },
      });

  await assignRole(admin.id, "admin");

  console.log(`Administrator ready: ${email}`);
  if (!configured) {
    console.warn(`Generated administrator password: ${password}`);
  }
}

// ---------------------------------------------------------------------------
// Demo data (opt-in via SEED_DEMO=true)
// ---------------------------------------------------------------------------

const TERMS = [
  { name: "First Term", sequence: 1 },
  { name: "Second Term", sequence: 2 },
  { name: "Third Term", sequence: 3 },
];

const CLASSES = [
  { name: "JSS 1", section: "A", level: 1 },
  { name: "JSS 1", section: "B", level: 1 },
  { name: "JSS 2", section: "A", level: 2 },
  { name: "JSS 3", section: "A", level: 3 },
  { name: "SSS 1", section: "A", level: 4 },
  { name: "SSS 2", section: "A", level: 5 },
];

const SUBJECTS: Array<{ name: string; code: string; juniorOnly: boolean }> = [
  { name: "Mathematics", code: "MTH", juniorOnly: false },
  { name: "English Language", code: "ENG", juniorOnly: false },
  { name: "Civic Education", code: "CVE", juniorOnly: false },
  { name: "Computer Studies", code: "CMP", juniorOnly: false },
  { name: "Basic Science", code: "BSC", juniorOnly: true },
  { name: "Social Studies", code: "SOS", juniorOnly: true },
  { name: "Physics", code: "PHY", juniorOnly: false },
  { name: "Chemistry", code: "CHM", juniorOnly: false },
  { name: "Biology", code: "BIO", juniorOnly: false },
];

const FIRST_NAMES = ["Ada", "Bola", "Chidi", "Dayo", "Emeka", "Fatima", "Grace", "Hassan", "Ifeoma", "John", "Kemi", "Lekan"];
const LAST_NAMES = ["Adeyemi", "Balogun", "Chukwu", "Danjuma", "Eze", "Fernandez", "Gowon", "Hassan", "Ibrahim", "Johnson"];

function randomFrom<T>(items: T[]): T {
  return items[Math.floor(Math.random() * items.length)];
}

function randomFloat(min: number, max: number): number {
  return Math.round((Math.random() * (max - min) + min) * 100) / 100;
}

async function seedDemo() {
  const password = await hashPassword("password");

  const session = await prisma.academicSession.upsert({
    where: { name: "2025/2026" },
    update: {},
    create: {
      name: "2025/2026",
      startDate: new Date("2025-09-01"),
      endDate: new Date("2026-07-31"),
      isCurrent: true,
    },
  });

  for (const term of TERMS) {
    await prisma.term.upsert({
      where: { academicSessionId_name: { academicSessionId: session.id, name: term.name } },
      update: {},
      create: {
        academicSessionId: session.id,
        name: term.name,
        sequence: term.sequence,
        isCurrent: term.sequence === 1,
      },
    });
  }

  const classes = [];
  for (const cls of CLASSES) {
    classes.push(
      await prisma.schoolClass.upsert({
        where: { name_section: { name: cls.name, section: cls.section } },
        update: {},
        create: { name: cls.name, section: cls.section, level: cls.level },
      }),
    );
  }

  const subjects = [];
  for (const subject of SUBJECTS) {
    subjects.push(
      await prisma.subject.upsert({
        where: { code: subject.code },
        update: {},
        create: { name: subject.name, code: subject.code, isCore: true },
      }),
    );
  }

  // Demo accounts.
  const demoUsers = [
    { email: "teacher@example.com", name: "Mrs. Grace Teacher", role: "teacher" },
    { email: "parent@example.com", name: "Mr. Guardian Parent", role: "parent" },
  ];
  const teacherIds: number[] = [];

  for (const demo of demoUsers) {
    const user = await prisma.user.upsert({
      where: { email: demo.email },
      update: {},
      create: { name: demo.name, email: demo.email, password, isActive: true, emailVerifiedAt: new Date() },
    });
    await assignRole(user.id, demo.role);
    if (demo.role === "teacher") teacherIds.push(user.id);
  }

  // Extra teachers for coverage.
  for (let i = 0; i < 5; i++) {
    const email = `teacher${i + 1}@example.com`;
    const user = await prisma.user.upsert({
      where: { email },
      update: {},
      create: {
        name: `${randomFrom(FIRST_NAMES)} ${randomFrom(LAST_NAMES)}`,
        email,
        password,
        isActive: true,
        emailVerifiedAt: new Date(),
      },
    });
    await assignRole(user.id, "teacher");
    teacherIds.push(user.id);
  }

  // Class-subject-teacher assignments.
  let teacherIndex = 0;
  for (const cls of classes) {
    const isJunior = (cls.level ?? 6) <= 3;
    for (const subject of subjects) {
      const meta = SUBJECTS.find((s) => s.code === subject.code);
      if (meta?.juniorOnly && !isJunior) continue;
      await prisma.classSubject.upsert({
        where: { schoolClassId_subjectId: { schoolClassId: cls.id, subjectId: subject.id } },
        update: {},
        create: {
          schoolClassId: cls.id,
          subjectId: subject.id,
          teacherId: teacherIds[teacherIndex++ % teacherIds.length],
        },
      });
    }
  }

  // Students.
  const allStudents: number[] = [];
  for (const cls of classes) {
    for (let i = 0; i < 5; i++) {
      const admissionNumber = `ADM-${cls.id}-${i + 1}`;
      const student = await prisma.student.upsert({
        where: { admissionNumber },
        update: {},
        create: {
          admissionNumber,
          schoolClassId: cls.id,
          firstName: randomFrom(FIRST_NAMES),
          lastName: randomFrom(LAST_NAMES),
          gender: randomFrom(["male", "female"]),
          status: "active",
          enrolledAt: new Date("2025-09-01"),
        },
      });
      allStudents.push(student.id);
    }
  }

  // Demo student login.
  const firstStudent = await prisma.student.findFirst({ orderBy: { id: "asc" } });
  if (firstStudent) {
    const studentUser = await prisma.user.upsert({
      where: { email: "student@example.com" },
      update: {},
      create: {
        name: `${firstStudent.firstName} ${firstStudent.lastName}`,
        email: "student@example.com",
        password,
        isActive: true,
        emailVerifiedAt: new Date(),
      },
    });
    await assignRole(studentUser.id, "student");
    await prisma.student.update({
      where: { id: firstStudent.id },
      data: { userId: studentUser.id },
    });
  }

  // Demo parent linked to first two students.
  const parent = await prisma.user.findUnique({ where: { email: "parent@example.com" } });
  if (parent) {
    const wards = await prisma.student.findMany({ orderBy: { id: "asc" }, take: 2 });
    for (let i = 0; i < wards.length; i++) {
      await prisma.parentStudent.upsert({
        where: { userId_studentId: { userId: parent.id, studentId: wards[i].id } },
        update: {},
        create: {
          userId: parent.id,
          studentId: wards[i].id,
          relationship: i === 0 ? "father" : "mother",
        },
      });
    }
  }

  // Scores for the current term.
  const term = await prisma.term.findFirst({ where: { academicSessionId: session.id, isCurrent: true } });
  const components = await prisma.assessmentComponent.findMany({ orderBy: { sortOrder: "asc" } });
  if (term && components.length > 0) {
    for (const studentId of allStudents) {
      const student = await prisma.student.findUnique({ where: { id: studentId } });
      if (!student?.schoolClassId) continue;
      const classSubjects = await prisma.classSubject.findMany({
        where: { schoolClassId: student.schoolClassId },
      });
      for (const classSubject of classSubjects) {
        for (const component of components) {
          await prisma.score.upsert({
            where: {
              studentId_subjectId_termId_assessmentComponentId: {
                studentId,
                subjectId: classSubject.subjectId,
                termId: term.id,
                assessmentComponentId: component.id,
              },
            },
            update: {},
            create: {
              studentId,
              subjectId: classSubject.subjectId,
              schoolClassId: student.schoolClassId,
              academicSessionId: session.id,
              termId: term.id,
              assessmentComponentId: component.id,
              score: randomFloat(0, component.maxScore),
              maxScore: component.maxScore,
            },
          });
        }
      }
    }
  }

  console.log("Demo data seeded.");
}

// ---------------------------------------------------------------------------

async function main() {
  await seedRolesAndPermissions();
  await seedSchoolSettings();
  await seedGradingScales();
  await seedAssessmentComponents();
  await seedAdmin();

  if (process.env.SEED_DEMO === "true") {
    await seedDemo();
  }
}

main()
  .then(async () => {
    await prisma.$disconnect();
  })
  .catch(async (error) => {
    console.error(error);
    await prisma.$disconnect();
    process.exit(1);
  });
