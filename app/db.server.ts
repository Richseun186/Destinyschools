import { PrismaClient } from "@prisma/client";

declare global {
  // eslint-disable-next-line no-var
  var __db__: PrismaClient | undefined;
}

// Reuse a single client across hot reloads in development so we don't exhaust
// database connections. In production (and on Vercel) a fresh client is fine.
const prisma =
  process.env.NODE_ENV === "production"
    ? new PrismaClient()
    : (global.__db__ ??= new PrismaClient());

export { prisma };
