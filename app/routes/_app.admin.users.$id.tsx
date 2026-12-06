import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, Link, useActionData, useLoaderData } from "@remix-run/react";
import { Prisma } from "@prisma/client";
import bcrypt from "bcryptjs";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldBoolean, fieldOptionalString, fieldString, intent } from "~/utils";
import { ROLES } from "~/permissions";
import {
  Alert,
  Card,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  StatusBadge,
  SubmitButton,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Edit user · RMS" }];

export async function loader({ request, params }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const user = await prisma.user.findUnique({
    where: { id },
    include: { roles: { include: { role: true } } },
  });
  if (!user) throw new Response("Not Found", { status: 404 });

  const { value, headers } = await readFlash(request);

  return json(
    {
      user: {
        id: user.id,
        name: user.name,
        email: user.email,
        phone: user.phone,
        isActive: user.isActive,
        roleNames: user.roles.map((entry) => entry.role.name),
      },
      roles: [...ROLES],
      status: value,
    },
    { headers },
  );
}

export async function action({ request, params }: ActionFunctionArgs) {
  const currentUser = await requireRole(request, ["admin"]);

  const id = Number(params.id);
  if (!Number.isInteger(id)) throw new Response("Not Found", { status: 404 });

  const form = await request.formData();
  const action_ = intent(form);

  if (action_ === "delete") {
    if (id === currentUser.id) {
      const selfErrors: Record<string, string> = {
        _form: "You cannot delete your own account.",
      };
      return json({ errors: selfErrors }, { status: 422 });
    }
    await prisma.user.delete({ where: { id } });
    return redirectWithFlash(request, "/admin/users", { status: "User deleted." });
  }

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
  if (password !== "" && password.length < 8) {
    errors.password = "Password must be at least 8 characters.";
  }
  if (roleNames.length === 0) errors.roles = "Select at least one role.";

  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  try {
    const roles = await prisma.role.findMany({ where: { name: { in: roleNames } } });

    await prisma.user.update({
      where: { id },
      data: {
        name,
        email,
        phone,
        isActive,
        ...(password !== "" ? { password: await bcrypt.hash(password, 10) } : {}),
      },
    });

    await prisma.$transaction([
      prisma.userRole.deleteMany({ where: { userId: id } }),
      prisma.userRole.createMany({
        data: roles.map((role) => ({ userId: id, roleId: role.id })),
      }),
    ]);
  } catch (error) {
    if (error instanceof Prisma.PrismaClientKnownRequestError && error.code === "P2002") {
      const uniqueErrors: Record<string, string> = {
        email: "That email is already taken.",
      };
      return json({ errors: uniqueErrors }, { status: 422 });
    }
    throw error;
  }

  return redirectWithFlash(request, "/admin/users", { status: "User updated." });
}

export default function EditUserPage() {
  const { user, roles, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="Edit user"
        description={user.email}
        action={
          <Link to="/admin/users" className="text-sm text-brand-600 hover:text-brand-500">
            Back to users
          </Link>
        }
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card title="Account details">
          <ErrorSummary errors={errors} />
          <Form method="post" className="space-y-4">
            <Field label="Full name" name="name" error={errors?.name}>
              <Input id="name" name="name" defaultValue={user.name} required />
            </Field>
            <Field label="Email" name="email" error={errors?.email}>
              <Input id="email" name="email" type="email" defaultValue={user.email} required />
            </Field>
            <Field label="Phone" name="phone" error={errors?.phone}>
              <Input id="phone" name="phone" defaultValue={user.phone ?? ""} />
            </Field>
            <Field
              label="Password"
              name="password"
              error={errors?.password}
              hint="Leave blank to keep the current password."
            >
              <Input id="password" name="password" type="password" autoComplete="new-password" />
            </Field>
            <div>
              <span className="label">Roles</span>
              <div className="mt-1 space-y-1">
                {roles.map((name) => (
                  <label key={name} className="flex items-center gap-2 text-sm text-gray-700">
                    <input
                      type="checkbox"
                      name="roles"
                      value={name}
                      defaultChecked={user.roleNames.includes(name)}
                      className="rounded border-gray-300"
                    />
                    {name}
                  </label>
                ))}
              </div>
              {errors?.roles ? <p className="mt-1 text-xs text-red-600">{errors.roles}</p> : null}
            </div>
            <label className="flex items-center gap-2 text-sm text-gray-700">
              <input
                type="checkbox"
                name="isActive"
                value="1"
                defaultChecked={user.isActive}
                className="rounded border-gray-300"
              />
              Account is active
            </label>
            <SubmitButton>Save changes</SubmitButton>
          </Form>
        </Card>

        <div>
          <Card title="Delete user">
            <p className="mb-4 text-sm text-gray-600">
              Deleting a user removes their account permanently.
            </p>
            {errors?._form ? <ErrorSummary errors={errors} /> : null}
            <Form
              method="post"
              onSubmit={(event) => {
                if (!window.confirm("Are you sure you want to delete this user?")) {
                  event.preventDefault();
                }
              }}
            >
              <input type="hidden" name="_intent" value="delete" />
              <SubmitButton variant="danger">Delete user</SubmitButton>
            </Form>
          </Card>

          <div className="mt-4">
            <div className="flex items-center gap-2 text-sm text-gray-600">
              Current status:{" "}
              <StatusBadge status={user.isActive ? "active" : "inactive"} />
            </div>
          </div>
        </div>
      </div>
    </>
  );
}
