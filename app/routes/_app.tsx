import type { LoaderFunctionArgs } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Outlet, useLoaderData } from "@remix-run/react";

import { permissionNames, primaryRole, requireUser, roleNames } from "~/auth.server";
import { AppShell } from "~/components/AppShell";

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requireUser(request);
  const roles = roleNames(user);

  return json({
    user: {
      name: user.name,
      email: user.email,
      role: roles.includes("admin") ? "admin" : primaryRole(user),
      permissions: [...permissionNames(user)],
    },
  });
}

export default function AppLayout() {
  const { user } = useLoaderData<typeof loader>();

  return (
    <AppShell user={user}>
      <Outlet />
    </AppShell>
  );
}
