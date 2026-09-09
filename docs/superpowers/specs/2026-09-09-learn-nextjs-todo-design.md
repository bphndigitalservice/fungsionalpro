# Learn Next.js Todo (Local PostgreSQL)

**Date:** 2026-09-09  
**Status:** Approved for planning  
**Area:** New sibling project — not FungsionalPro application code  
**Path:** `C:\Users\USER\Herd\learn-nextjs-todo`

## Goal

Give the developer a tiny Next.js app they can read file-by-file: two pages, a todo list, and real rows in a local PostgreSQL database.

## Problem

FungsionalPro is a large Laravel app. It is a poor first Next.js codebase. This spec describes a separate learning project with few files, comments in each file, and a README walkthrough.

## Decisions (confirmed)

| Topic | Choice |
|---|---|
| Location | New folder `C:\Users\USER\Herd\learn-nextjs-todo` (do not put Next.js inside FungsionalPro) |
| Framework | Next.js App Router |
| Language | TypeScript |
| Data store | Local PostgreSQL on `localhost:5432` |
| Database name | `learn_nextjs_todo` (never use the `fungsionalpro` database) |
| DB access | Prisma |
| Mutations | Next.js Server Actions (`addTodo`, `toggleTodo`, `deleteTodo`) |
| Pages | Home `/` (todo list) and About `/about` |
| Styling | One `globals.css` with readable class names (not a Tailwind-heavy UI) |
| Auth | None |
| Automated tests | None — verify by running the app |
| FungsionalPro | Do not change Laravel/PHP/JS application code |

**Rejected:** saving todos in the browser (`localStorage`). That only stores data in one browser on one computer. PostgreSQL is a real database the app reads and writes through the server.

## What local PostgreSQL means

Postgres runs on the developer’s machine. The Next.js app connects with `DATABASE_URL` in `.env`:

```text
postgresql://USER:PASSWORD@localhost:5432/learn_nextjs_todo
```

- Host is `localhost` because Next.js runs on the machine, not inside Docker.
- Port is `5432` unless this machine already remapped Postgres.
- `USER` and `PASSWORD` match the local Postgres already in use (Herd, Docker, or a system install).
- Create an empty database named `learn_nextjs_todo`. Do not write to `fungsionalpro`.
- Postgres must be running before `npm run dev`.
- `.env` is gitignored. Commit `.env.example` with a placeholder URL only.

## Architecture

```text
Browser  →  Next.js (App Router)
                │
                ├─ Server Component (page.tsx)  SELECT todos via Prisma
                └─ Server Actions (actions.ts)  INSERT / UPDATE / DELETE
                          │
                          ▼
                   PostgreSQL
                   database: learn_nextjs_todo
                   table: todos
```

Home is a Server Component: it loads todos from Postgres on each request. Add, check, and delete use HTML forms that call Server Actions. After a successful action, revalidate `/` so the list refreshes.

`TodoApp` is a Server Component that renders those forms. No React `useState` for the list. PostgreSQL is the only source of truth.

## File layout

```text
learn-nextjs-todo/
  app/
    layout.tsx          Shared shell: header, Home / About nav, current-page hint
    page.tsx            Home `/`: load todos, render TodoApp, show DB error if load fails
    about/page.tsx      `/about`: short explanation of layout, pages, Prisma, Server Actions
    globals.css         Readable class names
    actions.ts          `addTodo`, `toggleTodo`, `deleteTodo` (`"use server"`)
  components/
    TodoApp.tsx         Title, add form, empty state, list rows
  prisma/
    schema.prisma       `Todo` model mapped to table `todos`
  .env.example          Placeholder DATABASE_URL
  .env                  Real DATABASE_URL (not committed)
  README.md             Run steps and “open this file next” walkthrough
```

Each source file starts with a short comment: what the file is, and which Next.js idea it demonstrates.

## Screens

**Header (every page):** links to Home and About. Mark the current route so navigation is obvious.

**Home `/`:**

- Title: `My todos`
- Text input + Add button (submit on click or Enter)
- Empty state: `No todos yet`
- Each row: checkbox, text, Delete button
- Done items stay in the list with a line through the text

**About `/about`:** static lesson copy only. No todo UI. Explain in plain language: `layout.tsx` wraps pages, `page.tsx` is a route, Prisma talks to Postgres, Server Actions run on the server.

## Data

Prisma model (PostgreSQL table `todos`):

| Column | Type | Notes |
|---|---|---|
| `id` | integer, primary key | Auto-increment |
| `text` | text | Trimmed, required |
| `done` | boolean | Default `false` |
| `created_at` | timestamp | Default now; list newest first |

## Behavior

1. Home loads todos with Prisma, newest first.
2. **Add:** ignore empty or whitespace-only text (no error banner). Insert `{ text, done: false }`.
3. **Toggle:** flip `done` for that `id`.
4. **Delete:** remove that row.
5. After add / toggle / delete, revalidate `/`.
6. If Postgres is down or `DATABASE_URL` is wrong, Home shows: `Could not load todos. Is PostgreSQL running?` Do not crash the whole layout; About must still open.
7. If Home is opened with `?error=save`, also show: `Could not save todo.`

## Teaching README

README must include, in order:

1. Install Node dependencies (`npm install`)
2. Create database `learn_nextjs_todo` on local Postgres
3. Copy `.env.example` to `.env` and set `DATABASE_URL`
4. `npx prisma migrate dev` (create the `todos` table)
5. `npm run dev` and open the printed localhost URL
6. A file map: what to open first (`app/layout.tsx`, then `app/page.tsx`, then `app/actions.ts`, then `prisma/schema.prisma`)

## Error handling

- Empty add: no insert, stay on Home.
- Unknown todo id on toggle/delete: no-op (or revalidate); do not throw a confusing page.
- Database failure on load: the Home message above.
- Database failure on a mutation: return to Home with the query `?error=save`. Home shows `Could not save todo.` Do not leave the UI looking successful if the row was not written.

## Testing

No unit or Playwright suite in this project. Manual check:

- Add a todo, see it in the list
- Check it, see the line-through
- Delete it
- Refresh the browser: data still there (proves Postgres, not only the current page)
- Open `/about` and go back to Home
- Stop Postgres (or break `DATABASE_URL`) and confirm the load error message

## Non-goals

- Authentication, users, or sharing todos across accounts
- REST API routes (`/api/todos`)
- `localStorage` or any browser-only store
- Docker for this learning app
- Deploying to Vercel or any host
- Changing FungsionalPro
- Tailwind component library / design system work
- Automated test suite

## Related

- This spec only. Implementation lives in `learn-nextjs-todo`, not in this Laravel repo’s `app/` or `resources/`.
