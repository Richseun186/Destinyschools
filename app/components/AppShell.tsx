import type { ReactNode } from "react";
import { Form, NavLink } from "@remix-run/react";

import { PERMISSIONS } from "~/permissions";
import { cx } from "./ui";

export interface ShellUser {
  name: string;
  email: string;
  role: string;
  permissions: string[];
}

interface NavEntry {
  to: string;
  label: string;
  show: (user: ShellUser) => boolean;
}

const ADMIN_PERMS: string[] = [
  PERMISSIONS.MANAGE_ACADEMIC,
  PERMISSIONS.MANAGE_CLASSES,
  PERMISSIONS.MANAGE_SUBJECTS,
  PERMISSIONS.MANAGE_USERS,
  PERMISSIONS.MANAGE_STUDENTS,
  PERMISSIONS.MANAGE_GRADING,
  PERMISSIONS.MANAGE_ASSESSMENTS,
];

function isAdmin(user: ShellUser): boolean {
  return user.role === "admin" || ADMIN_PERMS.some((p) => user.permissions.includes(p));
}

const MAIN_NAV: NavEntry[] = [
  { to: "/dashboard", label: "Dashboard", show: () => true },
  {
    to: "/results",
    label: "Results",
    show: (u) =>
      u.permissions.includes(PERMISSIONS.VIEW_RESULTS) ||
      u.permissions.includes(PERMISSIONS.VIEW_OWN_RESULTS),
  },
  {
    to: "/teacher/sheets",
    label: "My Sheets",
    show: (u) => u.permissions.includes(PERMISSIONS.ENTER_SCORES),
  },
  { to: "/notifications", label: "Notifications", show: () => true },
  { to: "/profile", label: "Profile", show: () => true },
];

const ADMIN_NAV: NavEntry[] = [
  { to: "/admin/sessions", label: "Sessions", show: isAdmin },
  { to: "/admin/terms", label: "Terms", show: isAdmin },
  { to: "/admin/classes", label: "Classes", show: isAdmin },
  { to: "/admin/subjects", label: "Subjects", show: isAdmin },
  { to: "/admin/class-subjects", label: "Class Subjects", show: isAdmin },
  { to: "/admin/grading-scales", label: "Grading Scales", show: isAdmin },
  { to: "/admin/assessment-components", label: "Assessments", show: isAdmin },
  { to: "/admin/users", label: "Users", show: isAdmin },
  { to: "/admin/students", label: "Students", show: isAdmin },
  { to: "/admin/publication", label: "Publication", show: isAdmin },
  { to: "/admin/settings", label: "Settings", show: isAdmin },
];

function NavLinkItem({ entry }: { entry: NavEntry }) {
  return (
    <NavLink
      to={entry.to}
      className={({ isActive }) =>
        cx(
          "block rounded-md px-3 py-2 text-sm font-medium",
          isActive
            ? "bg-brand-50 text-brand-700"
            : "text-gray-700 hover:bg-gray-100 hover:text-gray-900",
        )
      }
    >
      {entry.label}
    </NavLink>
  );
}

export function AppShell({ user, children }: { user: ShellUser; children: ReactNode }) {
  const mainNav = MAIN_NAV.filter((entry) => entry.show(user));
  const adminNav = ADMIN_NAV.filter((entry) => entry.show(user));

  return (
    <div className="flex min-h-screen">
      <aside className="hidden w-64 shrink-0 border-r border-gray-200 bg-white md:flex md:flex-col">
        <div className="flex h-16 items-center border-b border-gray-200 px-6">
          <span className="text-lg font-semibold text-brand-700">RMS</span>
        </div>
        <nav className="flex-1 space-y-1 overflow-y-auto p-3">
          {mainNav.map((entry) => (
            <NavLinkItem key={entry.to} entry={entry} />
          ))}
          {adminNav.length > 0 ? (
            <>
              <p className="mt-4 px-3 text-xs font-semibold uppercase tracking-wide text-gray-400">
                Administration
              </p>
              {adminNav.map((entry) => (
                <NavLinkItem key={entry.to} entry={entry} />
              ))}
            </>
          ) : null}
        </nav>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-6">
          <span className="text-sm text-gray-500">Result Management System</span>
          <div className="flex items-center gap-4">
            <div className="text-right">
              <p className="text-sm font-medium text-gray-900">{user.name}</p>
              <p className="text-xs capitalize text-gray-500">{user.role}</p>
            </div>
            <Form method="post" action="/logout">
              <button type="submit" className="btn-secondary">
                Sign out
              </button>
            </Form>
          </div>
        </header>
        <main className="flex-1 overflow-y-auto p-6">
          <div className="mx-auto max-w-6xl">{children}</div>
        </main>
      </div>
    </div>
  );
}
