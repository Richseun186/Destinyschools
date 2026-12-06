import { prisma } from "~/db.server";

export interface ActivityOptions {
  logName?: string;
  description: string;
  subjectType?: string;
  subjectId?: number;
  causerId?: number;
  properties?: Record<string, unknown>;
}

/** Write an entry to the audit trail (replaces spatie/laravel-activitylog). */
export async function logActivity(options: ActivityOptions): Promise<void> {
  await prisma.activityLog.create({
    data: {
      logName: options.logName,
      description: options.description,
      subjectType: options.subjectType,
      subjectId: options.subjectId,
      causerId: options.causerId,
      properties: options.properties ? JSON.stringify(options.properties) : null,
    },
  });
}

/** Create an in-app notification for a user. */
export async function notifyUser(
  userId: number,
  type: string,
  data: Record<string, unknown>,
): Promise<void> {
  await prisma.notification.create({
    data: { userId, type, data: JSON.stringify(data) },
  });
}
