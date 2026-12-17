# Project & Inquiry Management API: Phase 1 and roadmap

Port of the Survey Pacific portal's **inquiry → project → task** core to Node.js + Express + TypeScript + MongoDB.
Only that core is ported. Drive, leave, messages, attendance, announcements and the like stay in PHP. They are not part of this API.

## How the PHP domain maps to the new API

| PHP today | New API (Mongo collection) | Notes |
|---|---|---|
| `accounts` (`role`: Master Admin / Admin / Member / Client) | `users` (`role`: `admin` / `manager` / `member`) | Master Admin → admin, Admin → manager, Member → member. Client is left out for now. |
| `sales_inquiries` + `companies` + `sales_inquiry_assignees` | `inquiries` (client details embedded) | The company is embedded as `client {name, company, email, phone, country}`. |
| `SalesInquiryService::launch` → `InquiryService::launchFromSales` | `POST /inquiries/:id/approve` | Approving an inquiry creates its project. |
| `inquiries.source_sales_inquiry_id` (unique, replay on retry) | `projects.inquiryId` **unique index** + transaction | This is the same idempotency rule PHP already has. Phase 6 tests already prove it in PHP. |
| `inquiries` (Client Project) | `projects` | |
| `inquiry_steps` (assigned_to, due, status, completed_at) | `tasks` | `due` becomes a real `Date`, not the PHP `'01 Sep 2026 · 02:30 PM'` string. |
| `stage_history` + `sales_activities` | `activitylogs` | |
| `notifications` | `notifications` + email | |

---

## Phase 1: ready to build

**Goal:** a running, tested API in which a member logs an inquiry, a manager approves it, and exactly one project is created, even when approve is called twice at the same moment.

### Scope

In scope: auth, RBAC, inquiry CRUD, approve/reject, transactional conversion to a project, request validation, Jest tests.
Out of scope until Phase 2 or later: tasks, email, Swagger, activity-log endpoints, data migration.

### Stack (pinned choices)

| Need | Package |
|---|---|
| Runtime / dev | `typescript`, `tsx` (dev runner), Node 22 |
| HTTP | `express@5` (async errors are handled natively, so no wrapper library is needed) |
| DB | `mongoose@8` |
| Auth | `jsonwebtoken`, `bcryptjs` |
| Validation | `zod` |
| Config | `node --env-file=.env` (built in, so `dotenv` is not needed) |
| Tests | `jest`, `ts-jest`, `supertest`, `mongodb-memory-server` (**`MongoMemoryReplSet`**, because transactions need a replica set) |

### Repository layout

This is a new repository, `project-inquiry-api/`, separate from this PHP repo.

```
src/
  app.ts                 express app (no listen), so supertest can import it
  server.ts              connect mongo + listen
  config.ts              read + validate env with zod, fail fast
  middleware/
    auth.ts              requireAuth (verify JWT) + requireRole(...roles)
    validate.ts          validate(zodSchema) for body/params/query
    error.ts             one error handler: ZodError→400, CastError→400, E11000→409, HttpError→status
  models/
    user.ts  inquiry.ts  project.ts
  routes/
    auth.ts  inquiries.ts
  services/
    convertInquiry.ts    the transaction (the core of the phase)
tests/
  setup.ts               MongoMemoryReplSet start/stop, clean collections between tests
  auth.test.ts  inquiries.test.ts  convert.test.ts
.env.example             MONGO_URI, JWT_SECRET, JWT_EXPIRES_IN
```

### Models

```ts
// user
{ name, email (unique, lowercase), passwordHash, role: 'admin'|'manager'|'member', active: boolean }

// inquiry
{ code: 'INQ-000123' (unique), subject, requirement,
  client: { name, company, email, phone, country },
  status: 'new'|'in_review'|'approved'|'rejected',
  createdBy: ObjectId<User>, assignees: ObjectId<User>[],
  dueDate?: Date, rejectReason?: string, projectId?: ObjectId<Project>,
  timestamps }

// project
{ inquiryId: ObjectId<Inquiry>  ← UNIQUE INDEX,
  name, client (copied from inquiry), manager: ObjectId<User>, members: ObjectId<User>[],
  status: 'active'|'on_hold'|'completed'|'cancelled', startDate, endDate?, timestamps }
```

### Endpoints

| Method | Path | Roles | Behaviour |
|---|---|---|---|
| POST | `/auth/register` | admin | Creates a user. There is no public sign-up, matching the PHP approval flow. |
| POST | `/auth/login` | public | Returns `{ token, user }`. A wrong email and a wrong password give the same 401. |
| GET | `/auth/me` | any | Returns the current user. |
| POST | `/inquiries` | any | Creates an inquiry with status `new`. `createdBy` is set from the token. |
| GET | `/inquiries` | any | admin/manager see all inquiries; a member sees those they created or are assigned to. Supports `?status=` and `?page=&limit=`. |
| GET | `/inquiries/:id` | any (same visibility rule) | Returns 404, not 403, when the user can't see it, so IDs aren't leaked. |
| PATCH | `/inquiries/:id` | admin, manager, creator | Allowed only while the status is `new` or `in_review`. |
| POST | `/inquiries/:id/approve` | admin, manager | **Transaction**: creates the project and sets the inquiry to `approved` with its `projectId`. Returns `201 {project}`; a retry returns `200 {project, replayed: true}`. |
| POST | `/inquiries/:id/reject` | admin, manager | Requires `{reason}`. Allowed only from `new` or `in_review`. |
| DELETE | `/inquiries/:id` | admin | Refused when the inquiry is approved, because a project depends on it. |

### The transaction (core of Phase 1)

```ts
// services/convertInquiry.ts
export async function approveInquiry(inquiryId: string, approver: AuthUser) {
  const session = await mongoose.startSession();
  try {
    return await session.withTransaction(async () => {
      const inquiry = await Inquiry.findById(inquiryId).session(session);
      if (!inquiry) throw new HttpError(404, 'Inquiry not found');
      if (inquiry.status === 'rejected') throw new HttpError(409, 'Inquiry was rejected');

      if (inquiry.status === 'approved') {                         // retry → replay
        const project = await Project.findOne({ inquiryId }).session(session);
        return { project, replayed: true };
      }

      const [project] = await Project.create([{
        inquiryId: inquiry._id, name: inquiry.subject, client: inquiry.client,
        manager: approver.id, members: inquiry.assignees, status: 'active', startDate: new Date(),
      }], { session });

      inquiry.status = 'approved';
      inquiry.projectId = project._id;
      await inquiry.save({ session });
      return { project, replayed: false };
    });
  } catch (e) {
    // Two approves at once: the loser hits the unique index (E11000) or a write conflict.
    if (isDuplicateKey(e)) return { project: await Project.findOne({ inquiryId }), replayed: true };
    throw e;
  } finally {
    await session.endSession();
  }
}
```

The unique index is what guarantees one project per inquiry. The transaction guarantees that the project and the inquiry update land together or not at all.

### Tests that must pass (Definition of Done)

1. **Auth:** login succeeds; a wrong password returns 401; a missing or expired token returns 401; `register` called by a non-admin returns 403.
2. **RBAC:** a member can't approve (403); a member can't see someone else's inquiry (404); a manager sees all inquiries.
3. **Validation:** a bad email or a missing subject returns 400 with field errors; a malformed ObjectId returns 400, not 500.
4. **Convert happy path:** approve returns 201; there is one project; `inquiry.status === 'approved'` and `inquiry.projectId` is set.
5. **Idempotent retry:** a second approve returns 200 with `replayed: true` and the same project id.
6. **Race:** `Promise.all([approve, approve, approve])` leaves exactly one project. This is the main test.
7. **Atomicity:** force `inquiry.save` to throw (jest spy); afterwards there are 0 projects and the inquiry is still `new`.
8. **State rules:** a rejected inquiry can't be approved (409); an approved inquiry can't be edited or deleted.

### Commands

```
npm run dev        # tsx watch src/server.ts
npm test           # jest --runInBand
npm run build      # tsc
```

For local Mongo with transactions, use a single-node replica set:
`docker run -d -p 27017:27017 mongo:7 --replSet rs0`, then run `rs.initiate()` once in `mongosh`.

### Done when

- [ ] All 8 test groups pass in `npm test`, with no external Mongo needed.
- [ ] `.env` is gitignored and `.env.example` is committed. **No real credentials go in git.** (The PHP repo already has DB passwords in its history; don't repeat that.)
- [ ] `JWT_SECRET` must be at least 32 characters, or the app refuses to boot (checked in `config.ts`).
- [ ] A README has the setup steps and a curl walkthrough: login → create inquiry → approve.

Estimate: **4–6 working days**.

---

## Roadmap

| Phase | Theme | Delivers | Depends on | Est. |
|---|---|---|---|---|
| **1** | Core + conversion | Everything above | none | 4–6 d |
| **2** | Tasks & deadlines | `tasks` collection (`projectId`, `assignee`, `title`, `status: todo/in_progress/done`, `dueAt: Date`, `completedAt`). CRUD under `/projects/:id/tasks`; only project members can be assignees. `GET /tasks/mine`, `GET /tasks/overdue` (`dueAt < now && status != done`). `completedAt > dueAt` = late, the same rule as PHP `inquiry_steps.completed_at`. Project status changes (manager/admin). Index `{assignee, status, dueAt}`. | 1 | 4–5 d |
| **3** | Activity log & notifications | `activitylogs` written **inside the same transaction** as each mutation (approve, reject, task assign, status change). `GET /projects/:id/activity`, `GET /inquiries/:id/activity`. Email through Nodemailer (SMTP; Ethereal in dev) for inquiry assigned, project approved, task assigned, and a daily "due tomorrow / overdue" digest sent by a `node-cron` job. Email goes out **after commit**, never inside the transaction. A failed send is logged and does not fail the request. | 1, 2 | 4 d |
| **4** | Docs & quality | Swagger UI at `/docs`, generated from the existing zod schemas with `@asteasolutions/zod-to-openapi`, so docs and validation can't drift apart. GitHub Actions running lint, typecheck and `jest --coverage` (gate at ≥80% on `services/` and `middleware/`). `helmet`, `express-rate-limit` on `/auth/login`, request ids in logs (`pino-http`). | 1–3 | 3 d |
| **5** | Data migration from MySQL | One-off script `scripts/migrate-from-mysql.ts`. It maps accounts → users (bcrypt hashes carry over as-is, since PHP `password_hash` produces `$2y$`, which bcryptjs accepts), sales_inquiries+companies → inquiries, inquiries (Client Project) → projects (link via `source_sales_inquiry_id`), inquiry_steps → tasks (parse the legacy `due` string, log rows it can't parse), stage_history+sales_activities → activitylogs. Dry-run mode prints counts and rejects. Run it against UAT first. | 1–3 | 3–4 d |
| **6** | Deploy & cut-over | Dockerfile, Atlas (replica set by default, so transactions just work), env per stage, `/health` endpoint. Point the portal's inquiry screens at the new API behind a flag, or keep it as a standalone portfolio API. | 4, 5 | 2–3 d |

**Total:** about 4 weeks for one developer.

### Deliberately not planned

- Refresh tokens and token revocation. Add them when sessions need to outlive the short JWT (start with 1h).
- A queue (BullMQ) for email. Add it when email volume or retries actually hurt; after-commit sending is enough until then.
- Multi-tenant companies and a client role. Add them if clients ever log in to this API.
- Porting Drive, leave, messages, attendance and announcements. They stay in PHP.

### Resume line ↔ phase

| Resume claim | Proven in |
|---|---|
| REST APIs for inquiries, approvals | Phase 1 |
| Task assignments, deadline tracking | Phase 2 |
| JWT + RBAC (admin / manager / member) | Phase 1 |
| Unique index on inquiry ID + transaction | Phase 1 (race test #6, atomicity test #7) |
| Email notifications, activity logs | Phase 3 |
| Request validation | Phase 1 (zod), docs reuse it in Phase 4 |
| Swagger | Phase 4 |
| Jest | Phase 1 onward, CI in Phase 4 |
