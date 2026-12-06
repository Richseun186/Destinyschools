import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json, redirect } from "@remix-run/node";
import { Form, useActionData, useSearchParams } from "@remix-run/react";
import bcrypt from "bcryptjs";

import { prisma } from "~/db.server";
import { createUserSession, getUserId } from "~/session.server";
import { ErrorSummary, Field, Input, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Sign in · RMS" }];

function safeRedirect(to: string | null | undefined, fallback = "/dashboard"): string {
  if (!to || !to.startsWith("/") || to.startsWith("//")) return fallback;
  return to;
}

export async function loader({ request }: LoaderFunctionArgs) {
  const userId = await getUserId(request);
  if (userId) return redirect("/dashboard");
  return json({});
}

export async function action({ request }: ActionFunctionArgs) {
  const form = await request.formData();
  const email = String(form.get("email") ?? "").trim().toLowerCase();
  const password = String(form.get("password") ?? "");
  const redirectTo = safeRedirect(form.get("redirectTo")?.toString());

  if (!email || !password) {
    return json({ error: "Email and password are required." }, { status: 400 });
  }

  const user = await prisma.user.findUnique({ where: { email } });

  if (!user || !user.isActive || !(await bcrypt.compare(password, user.password))) {
    return json({ error: "These credentials do not match our records." }, { status: 401 });
  }

  return createUserSession(user.id, redirectTo);
}

export default function LoginPage() {
  const actionData = useActionData<typeof action>();
  const [searchParams] = useSearchParams();
  const redirectTo = searchParams.get("redirectTo") ?? "";

  return (
    <div className="flex min-h-screen items-center justify-center bg-gray-50 px-4">
      <div className="w-full max-w-md">
        <div className="mb-8 text-center">
          <h1 className="text-2xl font-semibold text-brand-700">Result Management System</h1>
          <p className="mt-1 text-sm text-gray-600">Sign in to your account</p>
        </div>

        <div className="card">
          {actionData?.error ? (
            <ErrorSummary errors={{ form: actionData.error }} />
          ) : null}

          <Form method="post" className="space-y-4">
            <input type="hidden" name="redirectTo" value={redirectTo} />
            <Field label="Email address" name="email">
              <Input
                id="email"
                name="email"
                type="email"
                autoComplete="email"
                required
                autoFocus
                placeholder="you@example.com"
              />
            </Field>
            <Field label="Password" name="password">
              <Input
                id="password"
                name="password"
                type="password"
                autoComplete="current-password"
                required
                placeholder="••••••••"
              />
            </Field>
            <SubmitButton className="w-full">Sign in</SubmitButton>
          </Form>
        </div>
      </div>
    </div>
  );
}
