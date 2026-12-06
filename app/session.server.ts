import { createCookieSessionStorage, redirect } from "@remix-run/node";

const sessionSecret = process.env.SESSION_SECRET;

if (!sessionSecret) {
  throw new Error("SESSION_SECRET must be set");
}

export const sessionStorage = createCookieSessionStorage({
  cookie: {
    name: "__rms_session",
    httpOnly: true,
    path: "/",
    sameSite: "lax",
    secrets: [sessionSecret],
    secure: process.env.NODE_ENV === "production",
    maxAge: 60 * 60 * 24 * 30, // 30 days
  },
});

const USER_SESSION_KEY = "userId";

export async function getSession(request: Request) {
  return sessionStorage.getSession(request.headers.get("Cookie"));
}

export async function getUserId(request: Request): Promise<number | null> {
  const session = await getSession(request);
  const userId = session.get(USER_SESSION_KEY);
  return userId ? Number(userId) : null;
}

export async function createUserSession(userId: number, redirectTo: string) {
  const session = await sessionStorage.getSession();
  session.set(USER_SESSION_KEY, userId);

  return redirect(redirectTo, {
    headers: { "Set-Cookie": await sessionStorage.commitSession(session) },
  });
}

export async function logout(request: Request) {
  const session = await getSession(request);

  return redirect("/login", {
    headers: { "Set-Cookie": await sessionStorage.destroySession(session) },
  });
}

/** Flash one or more messages and redirect (use after a successful mutation). */
export async function redirectWithFlash(
  request: Request,
  redirectTo: string,
  values: Record<string, string>,
) {
  const session = await getSession(request);
  for (const [key, value] of Object.entries(values)) {
    session.flash(key, value);
  }
  return redirect(redirectTo, {
    headers: { "Set-Cookie": await sessionStorage.commitSession(session) },
  });
}

/** Read a flashed message in a loader. Spread `headers` onto the json response. */
export async function readFlash(
  request: Request,
  key = "status",
): Promise<{ value?: string; headers: { "Set-Cookie": string } }> {
  const session = await getSession(request);
  const value = session.get(key) as string | undefined;
  return { value, headers: { "Set-Cookie": await sessionStorage.commitSession(session) } };
}
