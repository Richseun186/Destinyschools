import type { ActionFunctionArgs, LoaderFunctionArgs, MetaFunction } from "@remix-run/node";
import { json } from "@remix-run/node";
import { Form, useLoaderData } from "@remix-run/react";

import { prisma } from "~/db.server";
import { requireUser } from "~/auth.server";
import { intent } from "~/utils";
import { Card, PageHeader, SubmitButton } from "~/components/ui";

export const meta: MetaFunction = () => [{ title: "Notifications · RMS" }];

const PAGE_SIZE = 20;

export async function loader({ request }: LoaderFunctionArgs) {
  const user = await requireUser(request);
  const page = Math.max(1, Number(new URL(request.url).searchParams.get("page") ?? "1") || 1);

  const [total, unread, notifications] = await Promise.all([
    prisma.notification.count({ where: { userId: user.id } }),
    prisma.notification.count({ where: { userId: user.id, readAt: null } }),
    prisma.notification.findMany({
      where: { userId: user.id },
      orderBy: { createdAt: "desc" },
      skip: (page - 1) * PAGE_SIZE,
      take: PAGE_SIZE,
    }),
  ]);

  return json({
    unread,
    page,
    totalPages: Math.max(1, Math.ceil(total / PAGE_SIZE)),
    notifications: notifications.map((n) => {
      let title = "Notification";
      let message = "";
      try {
        const parsed = JSON.parse(n.data) as { title?: string; message?: string };
        title = parsed.title ?? title;
        message = parsed.message ?? message;
      } catch {
        message = n.data;
      }
      return {
        id: n.id,
        title,
        message,
        readAt: n.readAt,
        createdAt: n.createdAt,
      };
    }),
  });
}

export async function action({ request }: ActionFunctionArgs) {
  const user = await requireUser(request);
  const form = await request.formData();
  const action_ = intent(form);

  if (action_ === "read-all") {
    await prisma.notification.updateMany({
      where: { userId: user.id, readAt: null },
      data: { readAt: new Date() },
    });
    return json({ ok: true });
  }

  if (action_ === "read") {
    const id = Number(form.get("id"));
    if (Number.isInteger(id)) {
      await prisma.notification.updateMany({
        where: { id, userId: user.id },
        data: { readAt: new Date() },
      });
    }
    return json({ ok: true });
  }

  return json({ ok: false }, { status: 400 });
}

export default function NotificationsPage() {
  const { notifications, unread, page, totalPages } = useLoaderData<typeof loader>();

  return (
    <>
      <PageHeader
        title="Notifications"
        description={`${unread} unread`}
        action={
          unread > 0 ? (
            <Form method="post">
              <input type="hidden" name="_intent" value="read-all" />
              <SubmitButton variant="secondary">Mark all as read</SubmitButton>
            </Form>
          ) : null
        }
      />

      <Card>
        {notifications.length === 0 ? (
          <p className="text-sm text-gray-500">You have no notifications.</p>
        ) : (
          <ul className="divide-y divide-gray-100">
            {notifications.map((n) => (
              <li key={n.id} className="flex items-start justify-between gap-4 py-3">
                <div className={n.readAt ? "opacity-70" : ""}>
                  <p className="text-sm font-medium text-gray-900">
                    {!n.readAt ? (
                      <span className="mr-2 inline-block h-2 w-2 rounded-full bg-brand-500 align-middle" />
                    ) : null}
                    {n.title}
                  </p>
                  <p className="text-sm text-gray-600">{n.message}</p>
                  <p className="mt-1 text-xs text-gray-400">
                    {new Date(n.createdAt).toLocaleString("en-GB")}
                  </p>
                </div>
                {!n.readAt ? (
                  <Form method="post">
                    <input type="hidden" name="_intent" value="read" />
                    <input type="hidden" name="id" value={n.id} />
                    <SubmitButton variant="secondary" className="px-3 py-1 text-xs">
                      Mark read
                    </SubmitButton>
                  </Form>
                ) : null}
              </li>
            ))}
          </ul>
        )}
      </Card>

      {totalPages > 1 ? (
        <div className="mt-4 flex justify-center gap-2">
          {Array.from({ length: totalPages }, (_, i) => i + 1).map((p) => (
            <a
              key={p}
              href={`/notifications?page=${p}`}
              className={
                p === page
                  ? "rounded-md bg-brand-600 px-3 py-1 text-sm text-white"
                  : "rounded-md border border-gray-300 px-3 py-1 text-sm text-gray-700"
              }
            >
              {p}
            </a>
          ))}
        </div>
      ) : null}
    </>
  );
}
