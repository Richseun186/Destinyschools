import { redirect } from "@remix-run/node";
import type { Prisma, User } from "@prisma/client";

import { prisma } from "~/db.server";
import { getUserId } from "~/session.server";

export type UserWithRoles = Prisma.UserGetPayload<{
  include: {
    roles: {
      include: {
        role: {
          include: { permissions: { include: { permission: true } } };
        };
      };
    };
    student: true;
  };
}>;

const userInclude = {
  roles: {
    include: { role: { include: { permissions: { include: { permission: true } } } } },
  },
  student: true,
} satisfies Prisma.UserInclude;

export async function getUser(request: Request): Promise<UserWithRoles | null> {
  const userId = await getUserId(request);
  if (!userId) return null;

  const user = await prisma.user.findUnique({ where: { id: userId }, include: userInclude });
  if (!user || !user.isActive) return null;

  return user;
}

export async function requireUser(request: Request): Promise<UserWithRoles> {
  const user = await getUser(request);
  if (!user) {
    const url = new URL(request.url);
    throw redirect(`/login?redirectTo=${encodeURIComponent(url.pathname + url.search)}`);
  }
  return user;
}

export function primaryRole(user: UserWithRoles): string {
  return user.roles[0]?.role.name ?? "student";
}

export function roleNames(user: UserWithRoles): string[] {
  return user.roles.map((entry) => entry.role.name);
}

export function permissionNames(user: UserWithRoles): Set<string> {
  const names = new Set<string>();
  for (const userRole of user.roles) {
    for (const rp of userRole.role.permissions) {
      names.add(rp.permission.name);
    }
  }
  return names;
}

export function userCan(user: UserWithRoles, permission: string): boolean {
  return permissionNames(user).has(permission);
}

/** Require that the user holds at least one of the given roles. */
export async function requireRole(
  request: Request,
  roles: string[],
): Promise<UserWithRoles> {
  const user = await requireUser(request);
  if (!roleNames(user).some((role) => roles.includes(role))) {
    throw new Response("Forbidden", { status: 403 });
  }
  return user;
}

/** Require that the user holds at least one of the given permissions. */
export async function requirePermission(
  request: Request,
  permissions: string[],
): Promise<UserWithRoles> {
  const user = await requireUser(request);
  const granted = permissionNames(user);
  if (!permissions.some((permission) => granted.has(permission))) {
    throw new Response("Forbidden", { status: 403 });
  }
  return user;
}

export function fullName(user: Pick<User, "name">): string {
  return user.name;
}
