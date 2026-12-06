// Permission catalogue and the default role -> permission mapping.
// Kept in a plain module (no server-only imports) so both server and client
// can reference the same strings.

export const PERMISSIONS = {
  MANAGE_ACADEMIC: "manage-academic",
  MANAGE_CLASSES: "manage-classes",
  MANAGE_SUBJECTS: "manage-subjects",
  MANAGE_USERS: "manage-users",
  MANAGE_STUDENTS: "manage-students",
  MANAGE_GRADING: "manage-grading",
  MANAGE_ASSESSMENTS: "manage-assessments",
  ENTER_SCORES: "enter-scores",
  PUBLISH_RESULTS: "publish-results",
  UNLOCK_RESULTS: "unlock-results",
  VIEW_RESULTS: "view-results",
  VIEW_OWN_RESULTS: "view-own-results",
} as const;

export type Permission = (typeof PERMISSIONS)[keyof typeof PERMISSIONS];

export const ALL_PERMISSIONS: string[] = Object.values(PERMISSIONS);

export const ROLE_PERMISSIONS: Record<string, string[]> = {
  admin: ALL_PERMISSIONS,
  teacher: [PERMISSIONS.ENTER_SCORES, PERMISSIONS.VIEW_RESULTS],
  student: [PERMISSIONS.VIEW_OWN_RESULTS],
  parent: [PERMISSIONS.VIEW_OWN_RESULTS],
};

export const ROLES = ["admin", "teacher", "student", "parent"] as const;
export type RoleName = (typeof ROLES)[number];
