import { json } from "@remix-run/node";

/** Carries field-level validation errors, mirroring Laravel's ValidationException. */
export class ValidationError extends Error {
  constructor(readonly errors: Record<string, string>) {
    super("The given data was invalid.");
    this.name = "ValidationError";
  }
}

export function validationResponse(error: ValidationError): Response {
  return json({ errors: error.errors }, { status: 422 });
}

/** Thrown when a sheet's results are published (locked). */
export function resultsLocked(subjectName?: string | null): Response {
  const label = subjectName ? ` for ${subjectName}` : "";
  return json(
    { message: `Results${label} are published and locked. Unlock them before editing.` },
    { status: 409 },
  );
}

/** Thrown when a status transition is not allowed. */
export function invalidTransition(from: string, to: string): Response {
  return json(
    { message: `Cannot move result sheet from "${from}" to "${to}".` },
    { status: 409 },
  );
}
