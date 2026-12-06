import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";
import { Prisma } from "@prisma/client";
import bcrypt from "bcryptjs";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldOptionalString, fieldString } from "~/utils";
import { ROLES } from "~/permissions";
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
  Th,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Users · RMS" }];

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const url = new URL(request.url);
  const search = url.searchParams.get("search")?.trim() ?? "";
  const role = url.searchParams.get("role")?.trim() ?? "";

  const where: Prisma.UserWhereInput = {};
  if (search) {
    where.OR = [
      { name: { contains: search, mode: "insensitive" } },
      { email: { contains: search, mode: "insensitive" } },
    ];
  }
  if (role) {
    where.roles = { some: { role: { name: role } } };
  }

  const users = await prisma.user.findMany({
    where,
    include: { roles: { include: { role: true } } },
    orderBy: { name: "asc" },
  });

  const { value, headers } = await readFlash(request);

  return json(
    {
      users: users.map((user) => ({
        id: user.id,
        name: user.name,
        email: user.email,
        phone: user.phone,
        isActive: user.isActive,
        roleNames: user.roles.map((entry) => entry.role.name),
      })),
      search,
      role,
      roles: [...ROLES],
      status: value,
    },
    { headers },
  );
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const form = await request.formData();
  const name = fieldString(form, "name");
  const email = fieldString(form, "email").toLowerCase();
  const phone = fieldOptionalString(form, "phone");
  const password = fieldString(form, "password");
  const isActive = fieldBoolean(form, "isActive");
  const roleNames = form.getAll("roles").map((value) => String(value));

  const errors: Record<string, string> = {};
  if (!name) errors.name = "Name is required.";
  if (!email) {
    errors.email = "Email is required.";
  } else if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) {
    errors.email = "Enter a valid email address.";
  }
  if (password.length < 8) errors.password = "Password must be at least 8 characters.";
  if (roleNames.length === 0) errors.roles = "Select at least one role.";

  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    const roles = await prisma.role.findMany({ where: { name: { in: roleNames } } });
    const user = await prisma.user.create({
      data: {
        name,
        email,
        phone,
        password: await bcrypt.hash(password, 10),
        isActive,
      },
    });
    await prisma.userRole.createMany({
      data: roles.map((role) => ({ userId: user.id, roleId: role.id })),
    });
  } catch (error) {
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === "P2002") {
      const uniqueErrors: Record<string, string> = {
        email: "That email is already taken.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/users", { status: "User created." });
}

export default function UsersIndexPage() {
  const { users, search, role, roles, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader title="Users" description="Manage user accounts and their roles." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="lg:col-span-2">
          <Card title="Filter">
            <Form method="get" className="flex flex-wrap items-end gap-3">
              <Field label="Search" name="search">
                <Input
                  id="search"
                  name="search"
                  defaultValue={search}
                  placeholder="Name or email"
                />
              </Field>
              <Field label="Role" name="role">
                <Select id="role" name="role" defaultValue={role}>
                  <option value="">All roles</option>
                  {roles.map((name) => (
                    <option key={name} value={name}>
                      {name}
                    </option>
                  ))}
                </Select>
              </Field>
              <SubmitButton variant="secondary">Apply</SubmitButton>
            </Form>
          </Card>
        </div>
      </div>

      <div className="mt-6 grid gap-6 lg:grid-cols-3">
        <div className="lg:col-span-2">
          <Card title="Users">
            <Table>
              <thead>
                <tr>
                  <Th>Name</Th>
                  <Th>Email</Th>
                  <Th>Phone</Th>
                  <Th>Status</Th>
                  <Th>Roles</Th>
                  <Th />
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-100">
                {users.length === 0 ? (
                  <EmptyState message="No users found." colSpan={6} />
                ) : (
                  users.map((user) => (
                    <tr key={user.id}>
                      <Td className="font-medium text-gray-900">{user.name}</Td>
                      <Td>{user.email}</Td>
                      <Td>{user.phone ?? "—"}</Td>
                      <Td>
                        <StatusBadge status={user.isActive ? "active" : "inactive"} />
                      </Td>
                      <Td>{user.roleNames.join(", ") || "—"}</Td>
                      <Td className="text-right">
                        <Link to={`/admin/users/${user.id}`} className="text-brand-600 hover:text-brand-500">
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

        <div>
          <Card title="New user">
            <ErrorSummary errors={errors} />
            <Form method="post" className="space-y-4">
              <Field label="Full name" name="name" error={errors?.name}>
                <Input id="name" name="name" required />
              </Field>
              <Field label="Email" name="email" error={errors?.email}>
                <Input id="email" name="email" type="email" required />
              </Field>
              <Field label="Phone" name="phone" error={errors?.phone}>
                <Input id="phone" name="phone" />
              </Field>
              <Field label="Password" name="password" error={errors?.password}>
                <Input id="password" name="password" type="password" autoComplete="new-password" required />
              </Field>
              <div>
                <span className="label">Roles</span>
                <div className="mt-1 space-y-1">
                  {roles.map((name) => (
                    <label key={name} className="flex items-center gap-2 text-sm text-gray-700">
                      <input type="checkbox" name="roles" value={name} className="rounded border-gray-300" />
                      {name}
                    </label>
                  ))}
                </div>
                {errors?.roles ? <p className="mt-1 text-xs text-red-600">{errors.roles}</p> : null}
              </div>
              <label className="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="isActive" value="1" defaultChecked className="rounded border-gray-300" />
                Account is active
              </label>
              <SubmitButton>Create user</SubmitButton>
            </Form>
          </Card>
        </div>
      </div>
    </>
  );
}
