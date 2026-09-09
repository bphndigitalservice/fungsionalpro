# Learn Next.js Todo Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Create a sibling Next.js learning app at `C:\Users\USER\Herd\learn-nextjs-todo` with two pages and a todo list stored in local PostgreSQL.

**Architecture:** App Router Server Components load todos through Prisma. HTML forms call Server Actions (`addTodo`, `toggleTodo`, `deleteTodo`) that write to Postgres and revalidate `/`. One client component (`Nav`) highlights the current route. PostgreSQL is the only source of truth.

**Tech Stack:** Next.js App Router (latest), TypeScript, Prisma 6, PostgreSQL 16 on `localhost:5432`, npm

## Global Constraints

- Spec: `docs/superpowers/specs/2026-09-09-learn-nextjs-todo-design.md`
- Implementation root: `C:\Users\USER\Herd\learn-nextjs-todo` — never put Next.js inside FungsionalPro
- Do not change FungsionalPro Laravel/PHP/JS application code
- Database name: `learn_nextjs_todo` (never use `fungsionalpro`)
- Host/port: `localhost:5432` unless this machine remapped Postgres
- Mutations: `addTodo`, `toggleTodo`, `deleteTodo` in `app/actions.ts`
- Styling: `app/globals.css` readable class names — not a Tailwind UI
- No auth, no REST `/api/todos`, no `localStorage`, no automated tests
- Copy (verbatim): title `My todos`; empty `No todos yet`; load error `Could not load todos. Is PostgreSQL running?`; save error `Could not save todo.`
- Each source file starts with a short teaching comment
- `.env` is gitignored; commit `.env.example` only
- Commits for the app happen in the `learn-nextjs-todo` git repo, not FungsionalPro

---

## File structure

All paths below are relative to `C:\Users\USER\Herd\learn-nextjs-todo`.

| File | Responsibility |
| --- | --- |
| `app/layout.tsx` | HTML shell, imports CSS, renders `Nav` + `children` |
| `app/page.tsx` | Home `/`: load todos, save/load errors, render `TodoApp` |
| `app/about/page.tsx` | Static lesson copy for `/about` |
| `app/globals.css` | Readable class names for layout, form, list |
| `app/actions.ts` | `"use server"` mutations |
| `components/Nav.tsx` | Client nav; marks current route with `usePathname` |
| `components/TodoApp.tsx` | Server Component: add form, empty state, rows |
| `lib/prisma.ts` | PrismaClient singleton |
| `prisma/schema.prisma` | `Todo` model → table `todos` |
| `.env.example` | Placeholder `DATABASE_URL` |
| `.env` | Real URL (not committed) |
| `README.md` | Run order + file walkthrough |

**Added vs spec file list:** `components/Nav.tsx` (needed to mark the current route) and `lib/prisma.ts` (Prisma singleton). No other extra features.

---

### Task 1: Scaffold the Next.js app

**Files:**
- Create: `C:\Users\USER\Herd\learn-nextjs-todo\` (new git repo)
- Generated: `package.json`, `app/layout.tsx`, `app/page.tsx`, `app/globals.css`, `tsconfig.json`, `.gitignore`

**Interfaces:**
- Consumes: nothing
- Produces: runnable Next.js App Router + TypeScript project at `C:\Users\USER\Herd\learn-nextjs-todo` with no Tailwind

- [ ] **Step 1: Create the sibling folder and move into it**

Use Cursor `create_project` with path `C:\Users\USER\Herd\learn-nextjs-todo`, then `move_agent_to_root` to that path. If those tools are unavailable, create the directory yourself. Do not scaffold inside `C:\Users\USER\Herd\fungsionalpro`.

- [ ] **Step 2: Run create-next-app into that folder**

From `C:\Users\USER\Herd` (PowerShell):

```powershell
npx --yes create-next-app@latest learn-nextjs-todo --ts --eslint --app --no-src-dir --no-tailwind --import-alias "@/*" --use-npm --turbopack --yes
```

If the folder already exists and is empty, run this inside `learn-nextjs-todo` instead, with `.` as the project name:

```powershell
npx --yes create-next-app@latest . --ts --eslint --app --no-src-dir --no-tailwind --import-alias "@/*" --use-npm --turbopack --yes
```

Expected: `Success` / `Initialized a git repository` (or already a git repo). `package.json` exists. No `tailwind.config` file.

If the CLI errors on an unknown flag, drop only that flag and rerun. Keep `--ts`, `--app`, `--no-tailwind`, `--use-npm`.

- [ ] **Step 3: Confirm the app starts**

```powershell
cd C:\Users\USER\Herd\learn-nextjs-todo
npm run dev
```

Expected: a localhost URL (usually `http://localhost:3000`) and the default Next.js page loads. Stop the server with Ctrl+C after you see it.

- [ ] **Step 4: Commit in the new repo**

```powershell
cd C:\Users\USER\Herd\learn-nextjs-todo
git add -A
git commit -m "chore: scaffold Next.js App Router TypeScript app"
```

Do not commit this into FungsionalPro.

---

### Task 2: Prisma schema, env, and `todos` table

**Files:**
- Create: `prisma/schema.prisma`
- Create: `lib/prisma.ts`
- Create: `.env.example`
- Create: `.env` (gitignored)
- Modify: `.gitignore` only if `.env` is not already ignored
- Modify: `package.json` (prisma scripts, after install)

**Interfaces:**
- Consumes: local PostgreSQL on `localhost:5432`
- Produces: `prisma` export from `lib/prisma.ts`; model `Todo` (`id: number`, `text: string`, `done: boolean`, `createdAt: Date`); table `todos` in database `learn_nextjs_todo`

- [ ] **Step 1: Install Prisma 6**

```powershell
cd C:\Users\USER\Herd\learn-nextjs-todo
npm install @prisma/client@6
npm install -D prisma@6
```

Expected: both packages at major version 6 in `package.json`. Pinning 6 keeps `schema.prisma` `url = env("DATABASE_URL")` (Prisma 7 moved that config).

- [ ] **Step 2: Write `prisma/schema.prisma`**

Replace any file `npx prisma init` may have created. Use this exact schema:

```prisma
// The database shape. Prisma uses this to create the todos table
// and to generate TypeScript types for queries.
generator client {
  provider = "prisma-client-js"
}

datasource db {
  provider = "postgresql"
  url      = env("DATABASE_URL")
}

model Todo {
  id        Int      @id @default(autoincrement())
  text      String
  done      Boolean  @default(false)
  createdAt DateTime @default(now()) @map("created_at")

  @@map("todos")
}
```

- [ ] **Step 3: Write `lib/prisma.ts`**

```ts
// One Prisma client for the whole app. Next.js can reload files in
// development; the globalThis trick stops it from opening extra DB connections.

import { PrismaClient } from "@prisma/client";

const globalForPrisma = globalThis as unknown as { prisma: PrismaClient | undefined };

export const prisma = globalForPrisma.prisma ?? new PrismaClient();

if (process.env.NODE_ENV !== "production") {
  globalForPrisma.prisma = prisma;
}
```

- [ ] **Step 4: Write `.env.example`**

```env
# Copy this file to .env and put your local Postgres user and password.
# Do not use the fungsionalpro database.
DATABASE_URL="postgresql://USER:PASSWORD@localhost:5432/learn_nextjs_todo"
```

- [ ] **Step 5: Ensure `.gitignore` ignores `.env`**

`create-next-app` usually already has `.env*`. Keep `.env*.local` and `.env` ignored. Do **not** ignore `.env.example`. If `.gitignore` has `.env*`, add this exception:

```gitignore
.env*
!.env.example
```

- [ ] **Step 6: Create database `learn_nextjs_todo` and `.env`**

Create an empty database named `learn_nextjs_todo`. Do not write to `fungsionalpro`.

If `psql` is on PATH:

```powershell
psql -h localhost -p 5432 -U postgres -c "CREATE DATABASE learn_nextjs_todo;"
```

If Postgres is the FungsionalPro Docker service (same server, new database only):

```powershell
cd C:\Users\USER\Herd\fungsionalpro
docker compose --env-file docker-compose.dev.env -f docker-compose.dev.yml exec postgres psql -U fungsionalpro -d postgres -c "CREATE DATABASE learn_nextjs_todo;"
```

If the database already exists, that is fine.

Copy `.env.example` to `.env` and set `USER`/`PASSWORD` to this machine’s local Postgres (Herd, Docker `fungsionalpro`/`secret`, or another local role). Host stays `localhost`. Database stays `learn_nextjs_todo`.

- [ ] **Step 7: Migrate**

```powershell
cd C:\Users\USER\Herd\learn-nextjs-todo
npx prisma migrate dev --name init_todos
```

Expected: a folder `prisma/migrations/..._init_todos` and `Prisma Client generated`. If it fails with authentication or `database does not exist`, fix `.env` / create the database and rerun — do not point at `fungsionalpro`.

- [ ] **Step 8: Sanity-check the table**

```powershell
npx prisma studio
```

Expected: browser UI shows model `Todo` / table `todos` with columns `id`, `text`, `done`, `created_at`. Close Studio when done.

- [ ] **Step 9: Commit**

```powershell
cd C:\Users\USER\Herd\learn-nextjs-todo
git add prisma lib/prisma.ts .env.example package.json package-lock.json .gitignore
git commit -m "feat: add Prisma Todo model for local PostgreSQL"
```

Confirm `git status` does **not** list `.env`.

---

### Task 3: Layout, nav, About, and CSS

**Files:**
- Create: `components/Nav.tsx`
- Create: `app/about/page.tsx`
- Modify: `app/layout.tsx`
- Modify: `app/globals.css`
- Modify: `app/page.tsx` (temporary Home placeholder until Task 4)

**Interfaces:**
- Consumes: nothing from Prisma
- Produces: `/` and `/about` share a header; `Nav` uses `usePathname()`; About is static and works even if Postgres is down

- [ ] **Step 1: Write `app/globals.css`**

Replace the generated CSS entirely:

```css
/* Global styles. Class names match what they do, so you can
   jump from JSX className="todo-item" to this file. */

:root {
  font-family: Georgia, "Times New Roman", serif;
  color: #1a1a1a;
  background: #f6f4ef;
}

* {
  box-sizing: border-box;
}

body {
  margin: 0;
}

.shell {
  max-width: 40rem;
  margin: 0 auto;
  padding: 1.5rem;
}

.site-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1rem;
  margin-bottom: 2rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid #d9d3c5;
}

.site-title {
  margin: 0;
  font-size: 1.1rem;
}

.nav {
  display: flex;
  gap: 0.75rem;
}

.nav a {
  color: #333;
  text-decoration: none;
  padding: 0.2rem 0.4rem;
}

.nav a[aria-current="page"] {
  font-weight: 700;
  text-decoration: underline;
}

.page-title {
  margin-top: 0;
}

.lede,
.about-list {
  line-height: 1.5;
}

.banner {
  padding: 0.75rem 1rem;
  background: #fde8e8;
  border: 1px solid #e7b6b6;
  margin-bottom: 1rem;
}

.todo-form {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 1.25rem;
}

.todo-input {
  flex: 1;
  padding: 0.5rem 0.6rem;
  font: inherit;
}

.todo-button,
.todo-delete {
  font: inherit;
  cursor: pointer;
  padding: 0.5rem 0.75rem;
}

.todo-list {
  list-style: none;
  padding: 0;
  margin: 0;
}

.todo-item {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.5rem 0;
  border-bottom: 1px solid #e6e0d4;
}

.todo-text {
  flex: 1;
}

.todo-text.is-done {
  text-decoration: line-through;
  color: #666;
}

.todo-check {
  display: inline-flex;
  align-items: center;
  padding: 0;
  border: 0;
  background: transparent;
  cursor: pointer;
}

.empty {
  color: #666;
}
```

- [ ] **Step 2: Write `components/Nav.tsx`**

This is the only `'use client'` file. `usePathname` has to run in the browser.

```tsx
// Client Component: reads the current URL so we can mark Home or About
// as the active link. Server Components cannot use usePathname.

"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";

export function Nav() {
  const pathname = usePathname();

  return (
    <nav className="nav" aria-label="Main">
      <Link href="/" aria-current={pathname === "/" ? "page" : undefined}>
        Home
      </Link>
      <Link
        href="/about"
        aria-current={pathname === "/about" ? "page" : undefined}
      >
        About
      </Link>
    </nav>
  );
}
```

- [ ] **Step 3: Write `app/layout.tsx`**

```tsx
// Root layout. Next.js wraps every page in this file, so the header
// and CSS show up on Home and About without copying them.

import type { Metadata } from "next";
import { Nav } from "@/components/Nav";
import "./globals.css";

export const metadata: Metadata = {
  title: "My todos",
  description: "A tiny Next.js app that stores todos in PostgreSQL",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body>
        <div className="shell">
          <header className="site-header">
            <p className="site-title">Learn Next.js</p>
            <Nav />
          </header>
          {children}
        </div>
      </body>
    </html>
  );
}
```

- [ ] **Step 4: Write `app/about/page.tsx`**

```tsx
// About is another route: this file lives in app/about/ so its URL is /about.
// It is static on purpose — it should still open if PostgreSQL is down.

export default function AboutPage() {
  return (
    <main>
      <h1 className="page-title">About this app</h1>
      <p className="lede">
        This is a small Next.js project. Each file shows one idea.
      </p>
      <ul className="about-list">
        <li>
          <strong>layout.tsx</strong> wraps every page (the header you see
          above).
        </li>
        <li>
          <strong>page.tsx</strong> is a route. <code>app/page.tsx</code> is{" "}
          <code>/</code>. This file is <code>/about</code>.
        </li>
        <li>
          <strong>Prisma</strong> talks to PostgreSQL so todos are real rows,
          not only something on this screen.
        </li>
        <li>
          <strong>Server Actions</strong> run on the server when you add,
          check, or delete a todo.
        </li>
      </ul>
    </main>
  );
}
```

- [ ] **Step 5: Temporary Home so routing can be checked**

Replace `app/page.tsx` with:

```tsx
// Home route (/). Task 4 will load todos from PostgreSQL here.

export default function HomePage() {
  return (
    <main>
      <h1 className="page-title">My todos</h1>
      <p className="empty">Todo list will load from PostgreSQL next.</p>
    </main>
  );
}
```

Delete leftover starter assets you are not using (`public/*.svg` marketing files are optional to delete; do not leave a default Next.js marketing homepage).

- [ ] **Step 6: Manual check**

```powershell
cd C:\Users\USER\Herd\learn-nextjs-todo
npm run dev
```

Open `/` — title `My todos`, header links Home / About. Open `/about` — lesson list, no todo form. Home link is current on `/`; About link is current on `/about`. Stop Postgres is not required yet; About must not query the database.

- [ ] **Step 7: Commit**

```powershell
git add app/layout.tsx app/page.tsx app/about/page.tsx app/globals.css components/Nav.tsx
git commit -m "feat: add shared layout, nav, and about page"
```

---

### Task 4: Load todos on Home

**Files:**
- Modify: `app/page.tsx`
- Create: `components/TodoApp.tsx` (read-only list + add form markup; actions wired in Task 5)

**Interfaces:**
- Consumes: `prisma` from `lib/prisma.ts`; `Todo` rows `{ id, text, done, createdAt }`
- Produces: Home renders todos newest first, or `Could not load todos. Is PostgreSQL running?`; `?error=save` shows `Could not save todo.`; `TodoApp` props `{ todos: { id: number; text: string; done: boolean }[] }`

- [ ] **Step 1: Write `components/TodoApp.tsx` without actions yet**

Use inert forms so the UI matches the spec. Task 5 only adds `action={...}`.

```tsx
// Todo list UI. This is a Server Component: it renders HTML forms.
// PostgreSQL (via the parent page) is the source of truth, not React state.

type TodoItem = {
  id: number;
  text: string;
  done: boolean;
};

export function TodoApp({ todos }: { todos: TodoItem[] }) {
  return (
    <section>
      <h1 className="page-title">My todos</h1>

      <form className="todo-form">
        <input
          className="todo-input"
          type="text"
          name="text"
          placeholder="What do you need to do?"
          aria-label="New todo"
        />
        <button className="todo-button" type="submit">
          Add
        </button>
      </form>

      {todos.length === 0 ? (
        <p className="empty">No todos yet</p>
      ) : (
        <ul className="todo-list">
          {todos.map((todo) => (
            <li key={todo.id} className="todo-item">
              <form>
                <input type="hidden" name="id" value={todo.id} />
                <button
                  className="todo-check"
                  type="submit"
                  aria-label={todo.done ? "Mark as not done" : "Mark as done"}
                >
                  <input type="checkbox" checked={todo.done} readOnly tabIndex={-1} />
                </button>
              </form>
              <span className={todo.done ? "todo-text is-done" : "todo-text"}>
                {todo.text}
              </span>
              <form>
                <input type="hidden" name="id" value={todo.id} />
                <button className="todo-delete" type="submit">
                  Delete
                </button>
              </form>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
```

- [ ] **Step 2: Write `app/page.tsx` to load from Prisma**

Next.js 15+ passes `searchParams` as a Promise.

```tsx
// Home route (/). This Server Component runs on the server, asks Prisma
// for todos, then sends HTML to the browser.

import { TodoApp } from "@/components/TodoApp";
import { prisma } from "@/lib/prisma";

export default async function HomePage({
  searchParams,
}: {
  searchParams: Promise<{ error?: string }>;
}) {
  const params = await searchParams;
  const saveFailed = params.error === "save";

  let todos: { id: number; text: string; done: boolean }[] | null = null;

  try {
    todos = await prisma.todo.findMany({
      orderBy: { createdAt: "desc" },
      select: { id: true, text: true, done: true },
    });
  } catch {
    todos = null;
  }

  return (
    <main>
      {saveFailed ? <p className="banner">Could not save todo.</p> : null}
      {todos === null ? (
        <p className="banner">Could not load todos. Is PostgreSQL running?</p>
      ) : (
        <TodoApp todos={todos} />
      )}
    </main>
  );
}
```

When `todos === null`, do not render `TodoApp` (no forms that would also fail). Layout and About stay available.

- [ ] **Step 3: Manual check — happy path**

Postgres running, `.env` correct:

```powershell
npm run dev
```

Open `/`. Expected: `My todos`, add box, `No todos yet` (empty table). Open `/about` then back. Open `/?error=save` — banner `Could not save todo.` plus the empty list.

- [ ] **Step 4: Manual check — load error**

Temporarily rename `.env` or stop Postgres, reload `/`. Expected: `Could not load todos. Is PostgreSQL running?` Then open `/about` — About still works. Restore `.env` / Postgres.

- [ ] **Step 5: Commit**

```powershell
git add app/page.tsx components/TodoApp.tsx
git commit -m "feat: load todos from PostgreSQL on the home page"
```

---

### Task 5: Server Actions for add, toggle, delete

**Files:**
- Create: `app/actions.ts`
- Modify: `components/TodoApp.tsx` (set `action` on the three forms)

**Interfaces:**
- Consumes: `FormData` fields `text` (add) and `id` (toggle/delete); `prisma` from `lib/prisma.ts`
- Produces: `addTodo(formData: FormData): Promise<void>`; `toggleTodo(formData: FormData): Promise<void>`; `deleteTodo(formData: FormData): Promise<void>`; empty add is a no-op; DB errors `redirect("/?error=save")`; success `revalidatePath("/")` then `redirect("/")`

- [ ] **Step 1: Write `app/actions.ts`**

```ts
// Server Actions. The "use server" line means these functions run on
// the server (they can use Prisma). The browser only submits the form.

"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { prisma } from "@/lib/prisma";

function parseId(formData: FormData): number | null {
  const raw = formData.get("id");
  if (typeof raw !== "string") {
    return null;
  }
  const id = Number.parseInt(raw, 10);
  if (!Number.isInteger(id) || id < 1) {
    return null;
  }
  return id;
}

async function finishOk(): Promise<void> {
  revalidatePath("/");
  redirect("/");
}

function failSave(): never {
  redirect("/?error=save");
}

export async function addTodo(formData: FormData): Promise<void> {
  const raw = formData.get("text");
  const text = typeof raw === "string" ? raw.trim() : "";
  if (text.length === 0) {
    return;
  }

  try {
    await prisma.todo.create({
      data: { text, done: false },
    });
  } catch {
    failSave();
  }

  await finishOk();
}

export async function toggleTodo(formData: FormData): Promise<void> {
  const id = parseId(formData);
  if (id === null) {
    return;
  }

  try {
    const todo = await prisma.todo.findUnique({ where: { id } });
    if (todo === null) {
      return;
    }
    await prisma.todo.update({
      where: { id },
      data: { done: !todo.done },
    });
  } catch {
    failSave();
  }

  await finishOk();
}

export async function deleteTodo(formData: FormData): Promise<void> {
  const id = parseId(formData);
  if (id === null) {
    return;
  }

  try {
    await prisma.todo.deleteMany({ where: { id } });
  } catch {
    failSave();
  }

  await finishOk();
}
```

`deleteMany` makes a missing id a no-op (zero rows) instead of throwing.

- [ ] **Step 2: Wire forms in `components/TodoApp.tsx`**

Add this import at the top (after the teaching comment):

```tsx
import { addTodo, deleteTodo, toggleTodo } from "@/app/actions";
```

Set form actions:

- Add form: `action={addTodo}`
- Checkbox form: `action={toggleTodo}`
- Delete form: `action={deleteTodo}`

Full file after the change:

```tsx
// Todo list UI. This is a Server Component: it renders HTML forms.
// PostgreSQL (via the parent page) is the source of truth, not React state.

import { addTodo, deleteTodo, toggleTodo } from "@/app/actions";

type TodoItem = {
  id: number;
  text: string;
  done: boolean;
};

export function TodoApp({ todos }: { todos: TodoItem[] }) {
  return (
    <section>
      <h1 className="page-title">My todos</h1>

      <form className="todo-form" action={addTodo}>
        <input
          className="todo-input"
          type="text"
          name="text"
          placeholder="What do you need to do?"
          aria-label="New todo"
        />
        <button className="todo-button" type="submit">
          Add
        </button>
      </form>

      {todos.length === 0 ? (
        <p className="empty">No todos yet</p>
      ) : (
        <ul className="todo-list">
          {todos.map((todo) => (
            <li key={todo.id} className="todo-item">
              <form action={toggleTodo}>
                <input type="hidden" name="id" value={todo.id} />
                <button
                  className="todo-check"
                  type="submit"
                  aria-label={todo.done ? "Mark as not done" : "Mark as done"}
                >
                  <input type="checkbox" checked={todo.done} readOnly tabIndex={-1} />
                </button>
              </form>
              <span className={todo.done ? "todo-text is-done" : "todo-text"}>
                {todo.text}
              </span>
              <form action={deleteTodo}>
                <input type="hidden" name="id" value={todo.id} />
                <button className="todo-delete" type="submit">
                  Delete
                </button>
              </form>
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
```

- [ ] **Step 3: Manual check — mutations**

`npm run dev`, Postgres up:

1. Type nothing, click Add — list unchanged, no save banner.
2. Type `Buy milk`, click Add (and once with Enter) — row appears.
3. Click the checkbox — text gets a line-through; click again — line goes away.
4. Click Delete — row gone.
5. Add one todo, refresh the browser — it is still there (Postgres, not only the current page).
6. Newest todo is at the top when several exist.

- [ ] **Step 4: Commit**

```powershell
git add app/actions.ts components/TodoApp.tsx
git commit -m "feat: add, toggle, and delete todos with Server Actions"
```

---

### Task 6: README walkthrough

**Files:**
- Modify: `README.md` (replace the create-next-app README)

**Interfaces:**
- Consumes: the files from Tasks 1–5
- Produces: a beginner README with the spec’s run order and file map

- [ ] **Step 1: Write `README.md`**

```md
# Learn Next.js Todo

A tiny Next.js app that stores todos in **local PostgreSQL**. There is no login and no cloud database.

## Run it

1. Install dependencies:

   ```bash
   npm install
   ```

2. Create a PostgreSQL database named `learn_nextjs_todo` on your machine. Do not use the `fungsionalpro` database.

3. Copy `.env.example` to `.env` and set `DATABASE_URL`:

   ```text
   postgresql://USER:PASSWORD@localhost:5432/learn_nextjs_todo
   ```

   Use your local Postgres username and password. Host is `localhost` because this app runs on your computer.

4. Create the `todos` table:

   ```bash
   npx prisma migrate dev
   ```

5. Start the app:

   ```bash
   npm run dev
   ```

   Open the URL it prints (usually http://localhost:3000).

Postgres must be running before step 5.

## What to open first

Read these files in order:

1. `app/layout.tsx` — the shell around every page (header + nav)
2. `app/page.tsx` — Home `/`; loads todos from Postgres
3. `app/actions.ts` — add / check / delete on the server
4. `prisma/schema.prisma` — the `todos` table

Then look at `components/TodoApp.tsx` (the forms) and `app/about/page.tsx` (another route). `components/Nav.tsx` is a Client Component only because it reads the current URL.

## Commands you will use

| Command | What it does |
| --- | --- |
| `npm run dev` | Start the website locally |
| `npx prisma migrate dev` | Apply database table changes |
| `npx prisma studio` | Open a web UI for the `todos` table |
```

- [ ] **Step 2: Final manual pass (spec testing section)**

With `npm run dev` and Postgres running:

- Add a todo, see it in the list
- Check it, see the line-through
- Delete it
- Refresh: data still there
- Open `/about` and go back to Home
- Stop Postgres (or break `DATABASE_URL`) and confirm `Could not load todos. Is PostgreSQL running?`
- Restore Postgres; About still worked while it was down

- [ ] **Step 3: Commit**

```powershell
git add README.md
git commit -m "docs: add beginner README for the todo app"
```

---

## Spec coverage (self-review)

| Spec requirement | Task |
| --- | --- |
| Sibling folder, not FungsionalPro | 1 |
| App Router + TypeScript | 1 |
| Local Postgres `learn_nextjs_todo` on localhost:5432 | 2 |
| Prisma `Todo` / table `todos` | 2 |
| `.env` gitignored, `.env.example` committed | 2 |
| Layout + Home + About | 3 |
| Current-page nav | 3 (`Nav`) |
| Readable CSS, not Tailwind UI | 3 |
| Teaching comments on source files | 2–5 |
| Load newest first; load error copy | 4 |
| `?error=save` copy | 4 |
| About works when DB is down | 3–4 |
| `addTodo` / `toggleTodo` / `deleteTodo` | 5 |
| Empty add ignored | 5 |
| Unknown id no-op | 5 (`deleteMany` / early return) |
| Refresh persists (Postgres) | 5–6 |
| README run order + file map | 6 |
| No auth, no REST, no localStorage, no automated tests | all |
