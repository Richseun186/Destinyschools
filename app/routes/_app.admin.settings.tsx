import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, useActionData, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireRole } from "~/auth.server";
import { readFlash, redirectWithFlash } from "~/session.server";
import { fieldOptionalString, fieldString } from "~/utils";
import {
  Alert,
  Card,
  ErrorSummary,
  Field,
  Input,
  PageHeader,
  SubmitButton,
} from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "School settings · RMS" }];

export async function loader({ request }: LoaderFunctionArgs) {
  await requireRole(request, ["admin"]);

  const settings = await prisma.schoolSetting.findUnique({ where: { id: 1 } });
  const { value, headers } = await readFlash(request);

  return json(
    {
      settings: settings
        ? {
            name: settings.name,
            motto: settings.motto,
            address: settings.address,
            phone: settings.phone,
            email: settings.email,
            logoPath: settings.logoPath,
            principalName: settings.principalName,
          }
        : null,
      status: value,
    },
    { headers },
  );
}

export async function action({ request }: ActionFunctionArgs) {
  await requireRole(request, ["admin"]);

  const form = await request.formData();
  const name = fieldString(form, "name");

  const errors: Record<string, string> = {};
  if (!name) errors.name = "School name is required.";
  if (Object.keys(errors).length > 0) {
    return json({ errors }, { status: 422 });
  }

  const data = {
    name,
    motto: fieldOptionalString(form, "motto"),
    address: fieldOptionalString(form, "address"),
    phone: fieldOptionalString(form, "phone"),
    email: fieldOptionalString(form, "email"),
    logoPath: fieldOptionalString(form, "logoPath"),
    principalName: fieldOptionalString(form, "principalName"),
  };

  await prisma.schoolSetting.upsert({
    where: { id: 1 },
    create: { id: 1, ...data },
    update: data,
  });

  return redirectWithFlash(request, "/admin/settings", { status: "School settings updated." });
}

export default function SettingsPage() {
  const { settings, status } = useLoaderData<typeof loader>();
  const actionData = useActionData<typeof action>();
  const errors = actionData && "errors" in actionData ? actionData.errors : undefined;

  return (
    <>
      <PageHeader
        title="School settings"
        description="Details shown on report cards and printed documents."
      />

      {status ? (
        <div className="mb-6">
          <Alert variant="success">{status}</Alert>
        </div>
      ) : null}

      <Card>
        <ErrorSummary errors={errors} />
        <Form method="post" className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label="School name" name="name" error={errors?.name}>
              <Input id="name" name="name" defaultValue={settings?.name ?? ""} required />
            </Field>
            <Field label="Motto" name="motto">
              <Input id="motto" name="motto" defaultValue={settings?.motto ?? ""} />
            </Field>
            <div className="sm:col-span-2">
              <Field label="Address" name="address">
                <Input id="address" name="address" defaultValue={settings?.address ?? ""} />
              </Field>
            </div>
            <Field label="Phone" name="phone">
              <Input id="phone" name="phone" defaultValue={settings?.phone ?? ""} />
            </Field>
            <Field label="Email" name="email">
              <Input id="email" name="email" type="email" defaultValue={settings?.email ?? ""} />
            </Field>
            <Field label="Principal name" name="principalName">
              <Input id="principalName" name="principalName" defaultValue={settings?.principalName ?? ""} />
            </Field>
            <Field
              label="Logo path"
              name="logoPath"
              hint="Storage path of the uploaded school logo."
            >
              <Input id="logoPath" name="logoPath" defaultValue={settings?.logoPath ?? ""} />
            </Field>
          </div>
          <SubmitButton>Save settings</SubmitButton>
        </Form>
      </Card>
    </>
  );
}
