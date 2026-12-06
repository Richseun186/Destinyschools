import type { LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { redirect } from "@remix-run/node";

import { prisma } from "~/db.server";
import { requirePermission, roleNames } from "~/auth.server";
import { PERMISSIONS } from "~/permissions";
import { ScoreEntryService } from "~/services/score-entry.server";

export const meta: MetaFunction = () => [{ title: "Open Sheet · RMS" }];

function numberParam(value: string | null): number | null {
  if (value === null || value === "") return null;
  const parsed = Number(value);
  return Number.isInteger(parsed) ? parsed : null;
}

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requirePermission(request, [PERMISSIONS.ENTER_SCORES]);

  const url = new URL(request.url);
  const classId = numberParam(url.searchParams.get("classId"));
  const subjectId = numberParam(url.searchParams.get("subjectId"));

  if (classId === null || subjectId === null) {
    throw new Response("classId and subjectId are required.", { status: 400 });
  }

  const session = await prisma.academicSession.findFirst({ where: { isCurrent: true } });
  const term = session
    ? await prisma.term.findFirst({
        where: { academicSessionId: session.id, isCurrent: true },
      })
    : null;

  if (!session || !term) {
    throw new Response("No current session or term is set.", { status: 400 });
  }

  const classSubject = await prisma.classSubject.findFirst({
    where: { schoolClassId: classId, subjectId },
  });

  const isAdmin = roleNames(user).includes("admin");
  if (!classSubject || (!isAdmin && classSubject.teacherId !== user.id)) {
    throw new Response("You are not assigned to this class and subject.", { status: 403 });
  }

  const sheet = await new ScoreEntryService().ensureSheet(
    classId,
    subjectId,
    session.id,
    term.id,
    user.id,
  );

  return redirect(`/teacher/sheets/${sheet.id}`);
}

export default function OpenSheetPage() {
  return null;
}
