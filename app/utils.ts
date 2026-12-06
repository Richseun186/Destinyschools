// Client- and server-safe helpers (no server-only imports).

export function fieldString(form: FormData, key: string): string {
  return String(form.get(key) ?? "").trim();
}

export function fieldOptionalString(form: FormData, key: string): string | null {
  const value = fieldString(form, key);
  return value === "" ? null : value;
}

export function fieldNumber(form: FormData, key: string): number | null {
  const value = fieldString(form, key);
  if (value === "") return null;
  const parsed = Number(value);
  return Number.isNaN(parsed) ? null : parsed;
}

export function fieldOptionalNumber(form: FormData, key: string): number | null {
  return fieldNumber(form, key);
}

export function fieldBoolean(form: FormData, key: string): boolean {
  const value = fieldString(form, key).toLowerCase();
  return value === "1" || value === "true" || value === "on" || value === "yes";
}

export function fieldInts(form: FormData, key: string): number[] {
  return form
    .getAll(key)
    .map((value) => Number(value))
    .filter((value) => Number.isInteger(value));
}

export function intent(form: FormData): string {
  return fieldString(form, "_intent");
}

export function formatDate(value: Date | string | null | undefined): string {
  if (!value) return "—";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  return date.toLocaleDateString("en-GB", {
    day: "2-digit",
    month: "short",
    year: "numeric",
  });
}

export function formatDateTime(value: Date | string | null | undefined): string {
  if (!value) return "—";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "—";
  return date.toLocaleString("en-GB", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  });
}

/** Converts a Date (or ISO string) into the value expected by <input type="date">. */
export function dateInputValue(value: Date | string | null | undefined): string {
  if (!value) return "";
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  return date.toISOString().slice(0, 10);
}

export function initials(name: string): string {
  return name
    .split(/\s+/)
    .filter(Boolean)
    .slice(0, 2)
    .map((part) => part[0]?.toUpperCase() ?? "")
    .join("");
}

export function classLabel(
  schoolClass: { name: string; section?: string | null } | null | undefined,
): string {
  if (!schoolClass) return "—";
  return [schoolClass.name, schoolClass.section].filter(Boolean).join(" ");
}
