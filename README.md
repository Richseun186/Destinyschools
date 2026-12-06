# RMS Remix — Result Management System

A full-stack rewrite of the Result Management System on **Remix v2 + Vite**, targeting **Vercel** with a **PostgreSQL** database via **Prisma**.

It mirrors the feature set of the original Laravel application: authentication, role-based access control, academic setup, students, score entry, result computation & ranking, the submit → approve → publish workflow, PDF report cards, CSV import/export and an audit log.

## Stack

| Concern        | Choice                                             |
| -------------- | -------------------------------------------------- |
| Framework      | Remix v2 (`@remix-run/node`, `@remix-run/react`)   |
| Build tool     | Vite 6 + `@vercel/remix` `vercelPreset()`          |
| Styling        | Tailwind CSS 3                                     |
| Database       | PostgreSQL + Prisma 6                              |
| Auth           | Cookie sessions (`createCookieSessionStorage`) + email/password (`bcryptjs`) |
| Validation     | Zod                                                 |
| CSV            | PapaParse                                          |
| PDF            | `pdf-lib`                                          |

## Requirements

- Node.js **>= 20**
- A PostgreSQL database (local Postgres, or [Neon](https://neon.tech) in production)

## Environment

Copy `.env.example` to `.env` and fill in the values:

```bash
DATABASE_URL="postgresql://user:password@host:5432/rms?schema=public"
SESSION_SECRET="a-long-random-string"
ADMIN_NAME="Administrator"
ADMIN_EMAIL="admin@example.com"
ADMIN_PASSWORD="change-me-please"
SCHOOL_NAME="Bright Future College"
```

- `DATABASE_URL` — the Postgres connection string. For Neon use the **direct (non-pooler)** host for migrations.
- `SESSION_SECRET` — signs the `__rms_session` cookie. Generate with `openssl rand -base64 32`.
- `ADMIN_*` — used by `prisma/seed.ts` to create the first administrator.
- Optional: `SEED_DEMO="true"` seeds demo academic data.

## Getting started

```bash
npm install
npm run db:migrate   # prisma migrate deploy
npm run db:seed      # creates the admin + baseline data
npm run dev          # http://localhost:3000
```

## Scripts

| Script             | Purpose                                  |
| ------------------ | ---------------------------------------- |
| `npm run dev`      | Start the Vite dev server                |
| `npm run build`    | Production build (Vercel output)         |
| `npm run start`    | Serve the built app locally              |
| `npm run typecheck`| TypeScript type-check                    |
| `npm run db:push`  | Push the schema without a migration      |
| `npm run db:migrate` | Apply migrations                       |
| `npm run db:seed`  | Seed the database                        |

## Roles & permissions

Permissions are declared in `app/permissions.ts` and enforced server-side by guards in `app/auth.server.ts` (`requireUser`, `requireRole`, `requirePermission`).

- **admin** — full access: academic setup, people, settings, publication, audit log.
- **teacher** — score entry for assigned classes/subjects, sheet submission.
- **student** — view own published results and report cards.

## Result workflow

1. Teacher enters scores against assessment components and **submits** the sheet.
2. Admin **approves** the sheet.
3. Admin **publishes** the sheet (or the whole term). Publishing computes subject/term results and rankings, then notifies students and guardians.

## Deploying to Vercel

1. Push the repository to Git and import it on Vercel.
2. Set the environment variables above in **Project → Settings → Environment Variables**.
3. Vercel runs `npm run build` (which triggers `prisma generate` via `postinstall`). The `@vercel/remix` preset emits the Vercel Build Output API bundle automatically.
4. After the first deploy, apply migrations against the production database:

   ```bash
   DATABASE_URL="<production-url>" npm run db:migrate
   DATABASE_URL="<production-url>" npm run db:seed
   ```

`vercel.json` pins the framework to `remix` and the region; adjust `regions` as needed.
