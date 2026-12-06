import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json, redirect } from "@remix-run/node";
import { Form, useActionData, useLoaderData } from "@remix-run/react";
import bcrypt from "bcryptjs";

import { prisma } from "~/db.server";
import { requireUser } from "~/auth.server";
import { getSession, sessionStorage } from "~/session.server";
import { fieldString, intent } from "~/utils";
import { Alert, Card, ErrorSummary, Field, Input, PageHeader, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Profile · RMS" }];

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requireUser(request);
  return json({ name: user.name, email: user.email });
}

export async function action({ request }: ActionFunctionArgs) {
  const user = await requireUser(request);
  const form = await request.formData();
  const action_ = intent(form);

  if (action_ === "delete") {
    const password = fieldString(form, "password");
    if (!(await bcrypt.compare(password, user.password))) {
      const errors: Record<string, string> = { password: "Password is incorrect." };
      return json({ errors }, { status: 422 });
    }
    await prisma.user.delete({ where: { id: user.id } });
    const session = await getSession(request);
    return redirect("/", {
      headers: { "Set-Cookie": await sessionStorage.destroySession(session) },
    });
  }

  if (action_ === "password") {
    const currentPassword = fieldString(form, "currentPassword");
    const password = fieldString(form, "password");
    const confirmation = fieldString(form, "passwordConfirmation");

    const errors: Record<string, string> = {};
    if (!(await bcrypt.compare(currentPassword, user.password))) {
      errors.currentPassword = "Current password is incorrect.";
    }
    if (password.length < 8) errors.password = "Password must be at least 8 characters.";
    if (password !== confirmation) errors.passwordConfirmation = "Passwords do not match.";

    if (Object.keys(errors).length > 0) {
      return json({ errors }, { status: 422 });
    }

    await prisma.user.update({
      where: { id: user.id },
      data: { password: await bcrypt.hash(password, 10) },
    });

    return json({ status: "password-updated" });
  }

  const name = fieldString(form, "name");
  const email = fieldString(form, "email").toLowerCase();

  const errors: Record<string, string> = {};
  if (!name) errors.name = "Name is required.";
  if (!email) errors.email = "Email is required.";

  if (Object.keys(errors).length === 0) {
    const existing = await prisma.user.findUnique({ where: { email } });
    if (existing && existing.id !== user.id) {
      errors.email = "That email is already taken.";
    }
  }

  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  await prisma.user.update({
    where: { id: user.id },
    data: {
      name,
      email,
      ...(email !== user.email ? { emailVerifiedAt: null } : {}),
    },
  });

  return json({ status: "profile-updated" });
}

export default function ProfilePage() {
  const user = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;
  const status = actionData && "status" in actionData ? actionData.status : undefined;

  return (
    <>
      <PageHeader title="Profile" description="Manage your account details and password." />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">Your changes have been saved.</Alert>
        </div>
      ) : null}

      <div className="grid gap-6 lg:grid-cols-2">
        <Card title="Profile information">
          <ErrorSummary errors={errors} />
          <Form method="post" className="space-y-4">
            <Field label="Name" name="name" error={errors?.name}>
              <Input id="name" name="name" defaultValue={user.name} required />
            </Field>
            <Field label="Email address" name="email" error={errors?.email}>
              <Input id="email" name="email" type="email" defaultValue={user.email} required />
            </Field>
            <SubmitButton>Save</SubmitButton>
          </Form>
        </Card>

        <Card title="Update password">
          <Form method="post" className="space-y-4">
            <input type="hidden" name="_intent" value="password" />
            <Field label="Current password" name="currentPassword" error={errors?.currentPassword}>
              <Input id="currentPassword" name="currentPassword" type="password" />
            </Field>
            <Field label="New password" name="password" error={errors?.password}>
              <Input id="password" name="password" type="password" />
            </Field>
            <Field
              label="Confirm password"
              name="passwordConfirmation"
              error={errors?.passwordConfirmation}
            >
              <Input id="passwordConfirmation" name="passwordConfirmation" type="password" />
            </Field>
            <SubmitButton>Update password</SubmitButton>
          </Form>
        </Card>
      </div>

      <div className="mt-6">
        <Card title="Delete account">
          <p className="mb-4 text-sm text-gray-600">
            Once your account is deleted it cannot be recovered.
          </p>
          <Form
            method="post"
            className="space-y-4"
            onSubmit={(event) => {
              if (!window.confirm("Are you sure you want to delete your account?")) {
                event.preventDefault();
              }
            }}
          >
            <input type="hidden" name="_intent" value="delete" />
            <Field label="Confirm with your password" name="password" error={errors?.password}>
              <Input id="delete-password" name="password" type="password" />
            </Field>
            <SubmitButton variant="danger">Delete account</SubmitButton>
          </Form>
        </Card>
      </div>
    </>
  );
}
