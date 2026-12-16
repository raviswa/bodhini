# Staff roles, scoped permissions and scan-only attendance (Phase 0 audit)

**Status:** Phase 0 — `admin` → `campus-head` confirmed; **awaiting final go-ahead** before Phase 1 (remaining §7.5 items can defer).  
**Date:** 2026-12-16 (`campus-head` migration + `fees.propose_deviation` locked)  
**Repo:** Bodhini (Laravel / Livewire)  
**Related:** [`offerings-modules-plan.md`](offerings-modules-plan.md), [`id-card-qr-attendance-plan.md`](id-card-qr-attendance-plan.md), [`autom8-integration-plan.md`](autom8-integration-plan.md), [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md)

---

## 0. Executive verdict

Authorization today is **permission-first** with Spatie teams (`school_id`), custom campus roles (`CampusRole`), and a separate organization permission layer. It is **not** yet aligned with the seven proposed job titles, **group-scoped** teacher access, scan-only attendance, or composition with the offerings module registry.

Attendance is a **dual system**: legacy section/lesson `AttendanceRecord` registers (manual tick lists) plus programme `AttendanceEvent` / `AttendanceDay` with QR scanner API. The scanner stack is real (`/api/scanner/v1`, device tokens, offline sync, staff PWA). Modes `single_scan` / `day_in_out` / `period_wise` **do not exist**; the closest is `AttendanceDayMode::InOut` | `PresentAbsent`, with scans still alternating check-in/out by default. Derived absent, informed-absent linkage, append-only void UI, fee-config warnings, data masking, export controls, announcement approvals, mandatory 2FA, and time-bound grants are **gaps**.

**Composition rule (locked for later phases):**  
`module enabled for campus (offerings registry)` **AND** `user permission` → allow; otherwise staff portal URLs return **404** (reuse `EnsureFeatureIsEnabled` pattern). Scanner device credentials are a third axis: device token may call **only** scan/session endpoints.

---

## 1. How roles and permissions work today

### 1.1 Package and config

| Item | Detail |
|------|--------|
| Package | `spatie/laravel-permission` **8.3.0** (`^8.0`) |
| Config | [`config/permission.php`](../config/permission.php) — `teams => true`, `team_foreign_key => school_id` |
| Role model | [`App\Models\CampusRole`](../app/Models/CampusRole.php) extends Spatie `Role` |
| Permission model | Default Spatie `Permission` (global catalog, no `school_id`) |
| Built-in names | [`App\Enums\Role`](../app/Enums/Role.php): `platform-admin`, `organization-admin`, `admin`, `teacher`, `student`, `parent` |
| Extra seeded templates | `accountant`, `librarian` — **not** in the enum (editable in Roles UI) |
| System team | Team id `0` for platform/org roles ([`SystemPermissionScope`](../app/Services/Authorization/SystemPermissionScope.php)) |

### 1.2 Tables

| Table | Role |
|-------|------|
| `permissions`, `roles`, `role_has_permissions`, `model_has_roles`, `model_has_permissions` | Spatie; assignments require `school_id` (or `0` for system) |
| `roles.archived_at`, `description` | Soft-archive custom roles |
| `school_memberships` | Campus access only (no role column) |
| `organization_memberships.permissions` | JSON subset of `OrganizationPermission`, or `null` = full |

Rule from [`.ai/rules/models.md`](../.ai/rules/models.md): org membership never grants campus data access without school membership + school-scoped permissions.

### 1.3 Seeders and live updates

- [`RoleSeeder`](../database/seeders/RoleSeeder.php) / [`PermissionSeeder`](../database/seeders/PermissionSeeder.php) — install-time `syncPermissions` on templates.
- **Live schools:** new permissions must be added via migrations that `insertOrIgnore` grants ([`.ai/rules/migrations.md`](../.ai/rules/migrations.md)); never re-run seeder sync on production.

**Default campus bundles (simplified):**

| Role | Bundle |
|------|--------|
| `admin` | Broad campus operator (academics, fees, admissions, WhatsApp tools, attendance+scan, ID cards, roles, imports, …) |
| `teacher` | Academics, gradebook, `take attendance`, `scan attendance`, limited reads; **no** fees/roles |
| `accountant` | Fee CRUD, expenses, deposits, reports; not budgets delete / role mgmt |
| `librarian` | Dead feature remnant |
| `student` / `parent` | Portal menu reads |
| `organization-admin` | All `OrganizationPermission` on team 0 |
| `platform-admin` | Every permission |

### 1.4 Policies, Livewire, middleware

- **~50 policies** under `app/Policies/` — mostly `$user->can('…')` + campus `school_id` checks.
- **No** Spatie `permission:` / `role:` middleware on `routes/web.php` or `routes/api.php` (aliases registered in `bootstrap/app.php` but unused).
- Gates happen in Livewire `Gate::authorize`, Blade `@can`, and `Menu` visibility.
- Feature middleware `feature:*` → **404** when off (good pattern for module registry).
- Scanner API: [`AuthenticateScannerDevice`](../app/Http/Middleware/AuthenticateScannerDevice.php) (device Bearer), not Spatie roles.

### 1.5 RoleAuthority and Roles UI

| Piece | Path |
|-------|------|
| Grantable filter | [`RoleAuthority`](../app/Services/Authorization/RoleAuthority.php) |
| Routes | `roles.index` / `create` / `edit` |
| Livewire | `CreateCampusRoleForm`, `CampusRoleRecord` |
| Rules | Built-in enum roles **not editable**; clone to customize; cannot remove last `manage role` holder |

### 1.6 Hard-coded role names / bypasses (must shrink)

| Area | Pattern | Risk |
|------|---------|------|
| Provisioning | `AdminService` / `TeacherService` / `ParentService` / `StudentService` `assignRole(Role::*)` | Locks staff into enum roles instead of job titles |
| Lists | `ListTeachersTable`, `ListAdminsTable` filter by `role(Role::…)` | Front desk / scanner / accounts not first-class “person types” |
| `UserPolicy` | Second arg `'teacher'|'admin'|…` | Person-type CRUD tied to role name |
| Timetable | `hasRole(Teacher|Student)` | Audience bypasses permission model |
| Dashboard | `hasRole(Admin)` | Cards ignore custom “campus head” clones |
| Org layer | Correctly uses `OrganizationPermissionScope`, not role name alone | Keep |

**Bypass note:** `Gate::before` via `SystemPermissionScope` grants platform/org abilities globally — intentional, not a hole, but must remain out of scanner device auth.

### 1.7 Gaps vs proposed default roles

| Proposed | Today | Gap |
|----------|-------|-----|
| Scanner / gate | Device token + `scan attendance` on admin/teacher | No scan-only staff role; PWA still reachable from staff session; no “no portal menu” role |
| Teacher / caregiver / instructor | `teacher` — too wide (can take + scan attendance, gradebooks) | No group-only scope; can mark attendance; sees fees? (no fee perms, OK); no “read-only Today board” |
| Front desk | **None** | Need new template + perms (admissions, ID cards, manual attendance, family requests, handoffs) |
| Accounts | `accountant` | Close; missing separation of duties for waiver/discount approve |
| Campus head | `admin` | Rename/relabel template; strip org/plan powers (already school-scoped) |
| Org / chain admin | `organization-admin` + membership JSON | Close; ensure multi-campus + offerings + WhatsApp |
| Platform super admin | `platform-admin` | Close |

---

## 2. Menu / page / API → roles and permission building blocks

Legend for columns **S** Scanner, **T** Teacher, **F** Front desk, **A** Accounts, **H** Campus head, **O** Org admin, **P** Platform.  
`r` = read, `w` = write/create/update, `x` = approve/export/special, `-` = none, `*` = own groups only.

### 2.1 Staff portal (sidebar-facing)

| Surface | Module key (offerings) | Proposed perm blocks | S | T | F | A | H | O | Exists today? |
|---------|------------------------|----------------------|---|---|---|---|---|---|----------------|
| Dashboard (minimal) | `dashboard` | `read dashboard` | - | r* | r | r | r | r | Partial (role-name cards) |
| Organizations / chain | `organizations` | org perms | - | - | - | - | - | w | Yes (`OrganizationPermission`) |
| Campuses | `campuses` | org + `read school` | - | - | - | - | r | w | Yes |
| Calendar templates | `calendar_templates` | org | - | - | - | - | - | w | Yes |
| School settings / features / offerings | `school_settings` | `manage school settings` | - | - | - | - | w | w | Partial |
| Academic years / terms | `academic_years` | `read/update academic year` | - | r | - | - | w | - | Yes |
| Classes / sections | `classes`/`sections` | CRUD academic level/section | - | r* | r | - | w | - | Yes; **no group scope** |
| Learners | `learners` | `read/create/update student` (+ `export student`) | - | r* | r/w | r | w | - | Yes; teacher often sees all campus |
| Admissions CRM / waitlist | `admissions_*` | enquiry + waitlist perms | - | - | w | - | w | - | Yes (admin-heavy) |
| Guardian leave inbox | `guardian_leave_inbox` | `manage guardian leave` | - | x* | w | - | w | - | Yes |
| WhatsApp handoffs / FAQ | `whatsapp_*` | handoff + KB | - | - | w | - | w | w | Yes |
| Record sharing | `record_sharing` | (deprecated) | - | - | - | - | - | - | Hide via registry |
| Campus moves | `campus_moves` | move request/approve | - | - | - | - | x | x | Yes |
| Teachers / staff | `instructors`/`staff` | CRUD teacher/staff | - | - | - | - | w | - | Yes (admin/teacher person types) |
| Guardians | `guardians` | CRUD parent + **reveal PII** | - | r masked | r/w | r masked | w+reveal | - | **No mask/reveal** |
| Groups | `groups` | (hide → batches) | - | - | - | - | - | - | Hide |
| Programmes / batches | `programmes` | program CRUD; assign instructor | - | r* | r | - | w | - | Yes |
| Account invitations | `invitations` | invite | - | - | - | - | w | w | Yes |
| Subjects / offerings / timetables | tuition modules | subject/course/timetable | - | r*/w* | - | - | w | - | Yes |
| **Attendance register (legacy)** | — | **REMOVE / HIDE** | - | - | - | - | - | - | `take attendance` + UI |
| Day / programmes attendance UI | `attendance_*` | replace with Today board + scan | - | r* | r | - | w | - | Manual In/Out exists |
| Scanner devices | `scanner` | `manage scanner devices` | - | - | - | - | w | w | Yes |
| Scanner PWA / API | `scanner` | device credential only | **scan** | optional scan | - | - | setup | - | Device token exists |
| Gradebooks / exams | tuition | mark/read | - | w* | - | - | w | - | Yes |
| Reports | `reports` | `read/create report` + `export` | - | r* limited | r | r/x | w | - | Partial |
| Family / portal requests | `family_requests` | read/decide | - | x* | w | - | w | - | Yes |
| Calendar / notices | `calendar`/`notices` | create notice; **broadcast approve** | - | w* group | w campus? | - | w+approve | w chain | **No audience/approve split** |
| Cases / health | `incidents`/`health` | + health permission | - | r*/w*? | r | - | w | - | Yes; health not masked |
| Finance / fees / ledger | `finance_*` | fee + **approve waiver** | - | - | - | w | w+approve | - | Waiver without SoD |
| Facilities / rooms | `rooms` | CRUD | - | - | r | - | w | - | Yes |
| Imports | `imports` | import | - | - | - | - | w | w | Yes |
| ID cards | `id_cards` | issue/print | - | - | w | - | w | - | Yes |
| Roles | `roles` | `read/manage role` | - | - | - | - | w | w | Yes |
| Activity logs | `activity_logs` | platform/org | - | - | - | - | - | - | Platform |

### 2.2 Scanner & parent APIs

| API | Auth today | Proposed |
|-----|------------|----------|
| `POST /api/scanner/v1/scans` | Device Bearer | **Only** scanner credential (+ optional session select) |
| `POST /api/scanner/v1/sync` | Device Bearer | Same |
| `POST /api/scanner/v1/devices` | Web user + `scan attendance` | Campus head / org admin approve registration |
| Parent `/api/v1/*` | Sanctum parent | Unchanged (guardian, not staff) |
| Staff portal `/` + Livewire | Session user | Scanner **role** users: empty menu + redirect to scanner app or 404 elsewhere |

### 2.3 Permission building blocks to add (gaps)

| Block | Purpose |
|-------|---------|
| `mark attendance manual` | Front desk / head only; reason required |
| `correct attendance` | Campus head; append-only void/correct |
| `manage attendance mode` | Head sets `single_scan` / `day_in_out` / `period_wise` |
| `view attendance today` | Teacher read-only board (own groups) |
| `scan attendance` | Keep; strip from default teacher if head wants session-only teachers |
| `approve fee relief` | Separate from recording payment / ledger edit |
| `reveal guardian contact` | Audited unmask |
| `export students` / `export fees` / `export attendance` | Explicit; rate-limit |
| `announce group` vs `announce campus` vs `announce chain` vs `broadcast whatsapp` | Audience + approval |
| `approve whatsapp broadcast` | Head / designated approver |
| Group-scope metadata on grants | Not a permission string — see §3 |

---

## 3. Proposed data model

### 3.1 Roles (evolve, don’t replace Spatie)

Keep Spatie `roles` / `permissions` / teams.

| Change | Detail |
|--------|--------|
| Default system templates | Rename/relabel: `admin` → **Campus head** (keep `admin` key or migrate); add **`front-desk`**, **`scanner`**; keep **`teacher`**, **`accountant`**; retire **`librarian`** from new campuses |
| Cloneable, not deletable | Extend `isBuiltIn()` / archive rules: system templates cannot delete; campuses clone |
| Custom roles | Already supported via `CampusRole` |
| Roles screen | Filter grantable permissions by **enabled modules** (offerings registry); keep stored pivots for disabled modules |

### 3.2 Scopes

```text
Organization  →  Campus (school_id team)  →  Group assignment
```

| Scope | Storage (proposal) |
|-------|--------------------|
| Organization | Existing `organization_memberships` + team `0` role |
| Campus | `school_memberships` + `model_has_roles.school_id` |
| Group | New `staff_group_assignments` (or extend teaching assignment / homeroom / program instructor): `user_id`, `school_id`, `assignable_type` (`academic_cycle_section` \| `program_batch` \| `program`), `assignable_id`, `starts_on`, `ends_on`, `status` |

Policies and list queries for Teacher (and optionally Front desk “my tours”) filter learners through this table. **Campus head / Accounts / Front desk (default)** remain campus-wide unless a custom role opts into group scope.

### 3.3 Time-bound grants

| Field | On |
|------|-----|
| `starts_at` / `ends_at` | `school_memberships` and/or `model_has_roles` meta / new `role_assignments` wrapper |
| One-click offboard | Action: set membership ended, revoke roles at campus, revoke scanner devices, invalidate Sanctum/session tokens, audit |

Visiting instructors: assignment `ends_on` = batch end or explicit date; middleware rejects expired grants.

### 3.4 Device credentials (evolve existing)

Existing [`ScannerDevice`](../app/Models/ScannerDevice.php): org, campus, `user_id`, token hash, status, default program.

| Add / tighten | Detail |
|---------------|--------|
| Registration approval | Campus head or org admin; pending → active |
| Scan-only gate | Middleware: device auth **cannot** use web session routes; web user with only `scanner` role redirected |
| Session selection endpoint | Explicit API for `period_wise` (selected `ProgramSession` / timetable slot) |
| PIN / auto-lock | Client (PWA) + optional server idle revoke |
| Rate limits | Per device + per campus |
| Store `scanner_device_id` on `AttendanceEvent` | Planned in QR doc; not shipped — add |

### 3.5 Attendance mode settings

Extend [`AttendanceSetting`](../app/Models/AttendanceSetting.php) (campus default + per-`program_id` override):

| Field | Values |
|-------|--------|
| `scan_mode` | `single_scan` (default) \| `day_in_out` \| `period_wise` |
| `staff_scan_mode` | Same enum, separate |
| `absent_cutoff_time` | Already column; wire a scheduled job |
| `require_in_out_for_hourly_fees` | Keep; drive **config warning** when conflicting with `single_scan` |

Map old `AttendanceDayMode` → new enum (migration path: `InOut` → `day_in_out`, `PresentAbsent` → closer to `single_scan`).

### 3.6 Manual marks and corrections

| Concern | Model |
|---------|--------|
| Manual fallback | `AttendanceEvent` with `source=manual`, required `reason`, actor user id; permission `mark attendance manual` |
| Corrections | Append `void` event referencing `meta.voids_event_id` + new correcting event; **never** UPDATE/DELETE prior rows (engine already throws on update/delete) |
| Audit | Existing audit actions + new cases for reveal, export, mode change, manual mark, correction |

---

## 4. Scan modes → events, absents, fees

### 4.1 Mode behaviour

| Mode | First scan | Further scans same day (same scope) | Session binding |
|------|------------|-------------------------------------|-----------------|
| **`single_scan`** (default) | `mark_present` (or `check_in` + treat as present); store time | **Ignored**; flag `duplicate` / `needs_review` in meta; do not change day | Campus/day (or programme scope) |
| **`day_in_out`** | `check_in` | Next open → `check_out`; optional further pairs only if explicitly allowed | Programme / staff scope day |
| **`period_wise`** | Present for **selected** session | One effective scan per session; duplicates ignored | Requires scanner session selection + schedule |

**Staff attendance:** same modes via `staff_scan_mode`; scope key already `staff_profile:{id}`.

### 4.2 Absent derivation

| Outcome | Rule |
|---------|------|
| Present | Qualifying scan(s) per mode |
| No-show absent | After `absent_cutoff_time`, job emits `mark_absent` with `source=system_cutoff` if no qualifying scan and no informed leave |
| Informed absent | Confirmed guardian leave / absence request → `mark_absent` with reason/source `guardian_leave` (or day status flag); **must write into attendance projection** (today leave does **not**) |
| Reports | Show both informed vs no-show |

### 4.3 Fee engine hours

| Input | Source |
|-------|--------|
| Hours stayed | [`ProgramHoursStayedReader`](../app/Services/Attendance/ProgramHoursStayedReader.php) from closed in/out pairs |
| Hourly extended | [`HourlyExtendedFeeCalculator`](../app/Services/Finance/HourlyExtendedFeeCalculator.php); incomplete open pair → 0 billable |

**Billing warning rule (required):**  
When saving attendance mode for a campus/programme that has an active **hourly** fee template (or daycare hour-based pricing):

- If mode is `single_scan` → **block or strong confirm**: billing will use **scheduled hours only**, not actual stay; offer switch to `day_in_out`.
- Never silently charge scheduled hours while UI implies QR measured stay without saying so.
- Keep runtime force-in/out as belt-and-suspenders only when org insists on hourly + must capture times.

### 4.4 Hide / remove manual register

| Today | After |
|-------|-------|
| `AttendanceRegister` Livewire (section daily/lesson) | Hide via registry + remove `take attendance` from teacher defaults; route 404 |
| `ProgramAttendanceRegister` In/Out buttons | Replace with **read-only Today board** for teachers; manual mark only via exception flow for front desk/head |
| Legacy mirror to `AttendanceRecord` | Keep temporarily for Autom8 until lookup reads events; then retire |

---

## 5. Module registry × role permissions × 404

```text
Request
  → tenant context (org + campus)
  → EffectiveOfferings → ModuleRegistry::enabled(module)
        false → 404 (non-platform)
  → User can(permission) [+ group scope]
        false → 403 (or 404 for scanner role probing portal — prefer 404 to avoid hints)
  → handler
```

| Actor | Disabled module URL | Allowed module, no perm |
|-------|---------------------|-------------------------|
| Teacher / front desk / accounts / head | **404** | **403** (existing policy style) or 404 if we unify — **recommend 404 for disabled modules only** |
| Platform admin | Allow (support override) | Allow |
| Scanner device token | N/A (no portal) | Only scan/session APIs; else **401** |
| Scanner **user** role on portal | Empty nav; deep links **404** | — |

Roles UI: show only permissions whose module is enabled; retain pivots when module turns off ([`offerings-modules-plan.md`](offerings-modules-plan.md)).

---

## 6. Scanner device flow and attack surface

### 6.1 Happy path

1. Campus head registers device → one-time token → PWA stores token.  
2. Device authenticates every scan/sync.  
3. Resolve QR token → credential must match **device campus** (`wrong_campus` already).  
4. Apply mode rules → append event → recompute day → return **photo + name + time + status**.  
5. Offline: queue with `client_event_id`; sync ordered; show pending count (exists).

### 6.2 Attack surface

| Threat | Mitigation |
|--------|------------|
| Stolen device | Revoke device; short idle lock; rate limit; optional PIN; audit last_seen |
| Shared device / concurrent sessions | One active scanner session policy; concurrent session limits for staff logins (Phase 7) |
| Replay of QR / scan payload | Idempotent `client_event_id`; debounce; duplicate flags in `single_scan`; HTTPS only |
| Cross-campus / cross-org card | Reject with generic error (**no** name/photo leak) — tighten tests |
| Device token used on portal APIs | Separate guard; deny Sanctum/web routes; prove with tests |
| Staff user with `scan attendance` browsing fees | Scanner **role** has no other perms; teachers lose fee perms (already) |
| Credential landing `/c/{token}` PII | Align with QR plan (minimise public page) |
| Privilege escalation via registering device | Only head/org admin approve; bind device to campus |

---

## 7. Risks, phases, open questions

### 7.1 Risks

| Risk | Mitigation |
|------|------------|
| Dual attendance systems confuse reports/Autom8 | Phase 4: Today board + events as truth; update Autom8 lookup; hide legacy register |
| Teacher still sees all students | Phase 2 group assignments before tightening teacher role |
| Renaming `admin` breaks tests/seeders | Keep machine name `admin` or migrate with alias; update labels |
| Hourly fees + `single_scan` silent wrong bills | Config warning + tests |
| Append-only vs legacy `AttendanceRecord` upsert | Stop writing categorical register; void-only on events |
| Permission migration footprint | Follow backfill migrations; never syncPermissions on live |
| Offerings Phase 0 not implemented yet | Staff-roles Phase 1 can stub `ModuleRegistry::enabled = true` until offerings Phase 2 lands; compose contract tests early |

### 7.2 Phases (after approval — tests first)

| Phase | Ship |
|-------|------|
| **1** | Permission building blocks, default role templates (scanner, front-desk, teacher tightened, accountant SoD stubs, campus head, org, platform), clone/custom, Roles UI module filter hook |
| **2** | Campus + group scoping in policies/queries/exports; tenant isolation tests; time-bound fields (enforce in 7 if needed) |
| **3** | Scanner registration approval, scan-only credential restrictions, session-selection endpoint, portal 404 for scanner role |
| **4** | `scan_mode` settings, event handling for three modes, derived absent job, informed-absent write path, read-only Today board, hide/remove manual register UI |
| **5** | Manual fallback + corrections (append-only), audit, hourly↔`single_scan` warning |
| **6** | Masking + reveal audit, export controls, announcement audience + WhatsApp broadcast approval |
| **7** | Mandatory 2FA for head/accounts/org/platform, session policy, time-bound access expiry, one-click offboard |

### 7.3 Test plan (from brief — must all pass by end of relevant phase)

- Scanner credential: every non-scan route/API → 401/403/404.  
- Teacher: own groups only; cannot mark/edit/export attendance; no finance.  
- `single_scan` duplicate ignored+flagged; `day_in_out` day-out; `period_wise` binds session.  
- Absent at cutoff; informed-absent from parent leave; manual = front desk/head + reason; corrections = head + append-only.  
- Hourly + `single_scan` → configuration warning.  
- Cross-campus/org isolation: roles, cards, scans, announcements, exports.  
- Registry composition: permission without enabled module → **404**.  
- Masking, reveal audit, discount/waiver SoD, 2FA, time-bound expiry.

### 7.4 Product leanings (locked unless challenged) + code confirmation

| Topic | Product leaning | Code confirmation |
|-------|-----------------|-------------------|
| **Rename `admin`** | **Locked:** migrate legacy `admin` → **`campus-head`**; leave `organization-admin`; display/compat alias only | Migration test: no campus-scoped user gains organization-wide access |
| **Teacher scan default** | **Off.** Gate scan is the day’s attendance; teacher scanning only when head enables `period_wise` / per-session | Today teacher template includes `scan attendance` — strip in Phase 1 seeding + backfill carefully |
| **Group assignment** | Explicit teacher ↔ section/batch assignments; schedules may **suggest** but never grant access | Homeroom + teaching assignments exist but are not a unified auth scope — new `staff_group_assignments` (or harden explicit assigns) in Phase 2 |
| **Separation of duties** | **On by default**; org setting to relax for tiny schools; relaxing is audit-logged | Also covers fee deviations: propose via `fees.propose_deviation` (front desk, accounts, campus head); approve = campus head or org admin ≠ proposer unless SoD relaxed |
| **`period_wise` binding** | Scanner selects session; default = scheduled for room/time; head can lock | Session select endpoint + lock flag needed (Phase 3–4) |
| **Absent job** | Per campus after cutoff in **IST**; idempotent; every 10–15 min for late scans; finalise end of day | `absent_cutoff_time` column exists; **no job** yet; `system_cutoff` source unused |
| **Offerings dependency** | Roles screen lists only permissions for **enabled** modules (same registry) | Compose with offerings ModuleRegistry; hide dead perms Phase 3 |
| **Track ordering** | Parallel with offerings OK | **Dependency:** enrolment spine + fee-approval before attendance modes that need enrolment start/end; scanner devices + role model may parallel |

### 7.5 Remaining open questions (staff-roles — not blocking offerings Phase 1)

1. **Front desk:** always campus-wide learner search, or optional group scope?  
2. **Informed absent:** write attendance on leave **confirm**, or on parent submit (pending)?  
3. **Scanner login:** device token only vs user+PIN bound to device?  
4. **2FA:** enforce by role at login, or by permission flag? (Fortify 2FA exists but is optional today.)  
5. **`period_wise` for tuition:** `ProgramSession` only, or also timetable slots?

---

## 8. Working rules (locked)

- Follow `AGENTS.md` and `.ai/rules/*`. Sail for artisan/tests; pint + phpstan + affected then full suite per phase.  
- **Attendance history is append-only** — never delete or overwrite scan events.  
- No new dependencies without stating why.  
- Compose with offerings registry; do not delete modules here.  
- Summarise changes, deferred items, and assumptions at the end of each phase.

---

## 9. Phase 0 checklist

- [x] Roles/permissions architecture audit  
- [x] Menu/page/API → proposed roles + gaps  
- [x] Data model proposal (roles, scopes, devices, modes, corrections)  
- [x] Scan modes ↔ events / absent / fees / warning  
- [x] Registry composition and 404  
- [x] Scanner attack surface  
- [x] Risks, phases, product leanings + code confirmation  
- [x] Remaining open questions  

**STOP — no Phase 1 code until explicit go-ahead.** Remaining §7.5 items may be answered when staff-roles implementation starts; `campus-head` migration and `fees.propose_deviation` are locked.
