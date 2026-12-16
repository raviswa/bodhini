# Offerings-driven modules, menus and terminology (Phase 0 audit)

**Status:** Phase 3 shipped (registry expansion, dead perms, enrolment spine, portal module gates). Phase 4 next.  
**Date:** 2026-12-16 (Phase 2 complete)  
**Repo:** Bodhini (Laravel / Livewire hard fork of Skuul V3)  
**Related:** [`bodhini-redesign-plan.md`](bodhini-redesign-plan.md), [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md), [`autom8-integration-plan.md`](autom8-integration-plan.md), [`staff-roles-plan.md`](staff-roles-plan.md)

---

## 0. Executive verdict

Today the staff sidebar is a **single hard-coded tree** in [`app/Livewire/Layouts/Menu.php`](../app/Livewire/Layouts/Menu.php). Feature flags (`Feature` enum + `feature:*` route middleware) gate only eight operational modules. **Academics, assessment, finance, and admissions are not offering-gated.** Programme types (`preschool` | `daycare` | `enrichment` | `tuition`) exist as `ProgramType` + campus `Feature::Programmes` `enabled_types`, but they do **not** drive the global menu, policies, or onboarding.

Phase A already **hard-deleted app code** for graduation plans, promotions, graduations UI, syllabi, report cards, transcripts, rankings, boarding, and library. Those items still appear in the product brief’s “live list” and in dead `AuditAction` / MySQL tables, but **they are not in the sidebar**. The remaining K–12 surface that still hurts preschool/enrichment tenants is: **Classes, Sections, Subjects, Course offerings, Timetables, Gradebooks, Exam schedules, Grading scales, Groups, section-anchored admissions waitlist, and dual fee systems.**

**Locked direction:** enrolment is **programme/batch-first** (`program_participation` with its own start/end dates). `academic_cycle_section_id` becomes optional (preschool/tuition structures only). Academic year/term is an **optional reference**, never a gate for admission, enrolment, fee plans, or QR cards. Starting after the batch/programme start is **normal enrolment** — auto-flagged “joined late” with missed days/sessions for information; **no separate late-joiner wizard or status machine**. Fee adjustments are **suggestions** subject to approval (§4.5). Syllabi stay a registry `optional` entry (default off) with **no settings UI** until a post-pilot restore slice (only if a pilot asks).

**Code note today:** [`ProgramParticipation`](../app/Models/ProgramParticipation.php) already has `starts_on` / `ends_on` and optional `academic_year_id`. [`StudentRecord`](../app/Models/StudentRecord.php) already documents `academic_cycle_section_id` as nullable in PHPDoc, but create flows and UI still assume a section. Hide legacy attendance register for everyone (scan-only); keep code until Phase 7.

---

## 1. How the sidebar and gates work today

### 1.1 Sidebar / navigation

| Piece | Path | Role |
|-------|------|------|
| Menu tree | [`app/Livewire/Layouts/Menu.php`](../app/Livewire/Layouts/Menu.php) | Hard-coded `$this->menu` in `mount()`; `withVisibility()` applies `can` / `visible` |
| Render | [`resources/views/livewire/layouts/menu.blade.php`](../resources/views/livewire/layouts/menu.blade.php) | April `<april:sidebar>` |
| Host layout | [`resources/views/layouts/app.blade.php`](../resources/views/layouts/app.blade.php) | `<livewire:layouts.menu />` |
| Mobile | Same Menu + April sidebar sheet | **No separate mobile menu definition** |
| Command palette | Built from the same Menu tree (`buildCommandPaletteItems`) | Not a second source |
| Portal family links | [`app/Enums/PortalArea.php`](../app/Enums/PortalArea.php) via `portalAreaItems()` | Student/guardian “My school” |
| Footer links | `menu.blade.php` only | Documentation URL + Profile |

**Hard-coded menu definition locations: 3** (Menu.php staff tree, PortalArea.php, blade footer).

There are **no** `config/*menu*` registries. Legacy seeded permissions `header-*` / `menu-*` are mostly unused; Menu still checks `menu-gradebook` for Gradebooks.

Partial terminology already exists via `school_term()` / `school_terms()` and [`SchoolOperatingProfile`](../app/Models/SchoolOperatingProfile.php) English presets (`home_sections` / `subject_schedule` / `hybrid`) — **not** offering-keyed, and **not** ta/hi UI packs. `ta`/`hi` appear for Autom8 WhatsApp template language only.

### 1.2 Routes

- Primary file: [`routes/web.php`](../routes/web.php).
- Feature middleware: `EnsureFeatureIsEnabled` → alias `feature` → **404** when off (good pattern to reuse for modules).
- Feature-gated groups today: `attendance`, `discipline`, `wellbeing`, `staff_operations`, `events`, `programmes`, `imports`.
- Academic year/period middleware nests gradebooks, timetables, facilities.
- Parent WhatsApp/PWA APIs: [`routes/api.php`](../routes/api.php) under `/api/v1` and `/api/v1/autom8` — parallel to staff menu.

### 1.3 Permissions and roles

- [`database/seeders/PermissionSeeder.php`](../database/seeders/PermissionSeeder.php) + [`RoleSeeder.php`](../database/seeders/RoleSeeder.php).
- Spatie teams: `school_id` via `SchoolContext::set()` → `setPermissionsTeamId`.
- Campus Roles UI: Livewire + `RoleAuthority` grantable list — currently not filtered by offerings.
- Turning a module off must **hide** permissions from the Roles screen and seeding defaults for **new** campuses, but **must not** delete stored `role_has_permissions` rows (brief requirement — matches existing “don’t re-sync live schools” migration pattern).

### 1.4 Closest thing to “offerings” today

| Concept | Reality |
|---------|---------|
| `ProgramType` | `preschool`, `daycare`, `enrichment`, `tuition` — **no `other_training`** yet |
| `Feature::Programmes` + `enabled_types` | Campus toggle via Features UI; drives attendance menu split only |
| Org onboard | [`OnboardOrganization`](../app/Actions/Organization/OnboardOrganization.php) — **does not** capture offerings |
| Campus setup | [`SchoolSetupStep`](../app/Enums/SchoolSetupStep.php): Details → Language → **Classes** → Academic year → Finish |
| Product “Offerings profile” | **Does not exist** |

### 1.5 Parent / Autom8 menu (parallel system)

| Piece | Path |
|-------|------|
| Enum | [`app/Enums/ParentMenuCapability.php`](../app/Enums/ParentMenuCapability.php) |
| Resolver | [`app/Services/ParentApi/ParentMenuCapabilities.php`](../app/Services/ParentApi/ParentMenuCapabilities.php) |
| Autom8 lookup | [`app/Services/Autom8/Autom8LookupGuardianQuery.php`](../app/Services/Autom8/Autom8LookupGuardianQuery.php) |
| Parent API children | [`ParentProfileController`](../app/Http/Controllers/Api/V1/Parent/ParentProfileController.php) |

Capabilities today start from **all enum cases**, then strip `manage_pickups` / `pay_dues` / sometimes `announcements`. They are **not** yet driven by campus offerings. Phase 6 must wire them to the same registry.

---

## 2. Inventory: every menu item / major page

Legend for **Disposition**:

- **KEEP** — core for all academies (possibly relabel).
- **ADAPT** — keep code; change label, spine, or offering gate.
- **HIDE** — registry `optional` / off unless offerings allow; reversible.
- **DELETE-LATER** — app already gone or marked for Phase 7 deletion after pilots.
- **ALREADY_REMOVED** — Phase A deleted app surface; not in sidebar (DB/audit leftovers only).

### 2.1 Staff sidebar (live `Menu.php`)

| UI label (default) | Route / entry | Module key (proposed) | Offerings that enable | Label overrides | Disposition | Depends on | Risks |
|--------------------|---------------|----------------------|----------------------|-----------------|-------------|------------|-------|
| Dashboard | `dashboard` | `dashboard` | all | — | KEEP | — | — |
| Organizations | `organizations.index` | `organizations` | platform/org | — | KEEP | org membership | Platform/chain only |
| Schools | `schools.index` | `campuses` | org | Campus | KEEP | org | — |
| Calendar templates | `organizations.calendar-templates.index` | `calendar_templates` | multi-campus / org | — | KEEP | org | — |
| School settings | `schools.settings` | `school_settings` | all | Campus settings | KEEP | campus | Hub to features/profile |
| School years | `academic-years.index` | `academic_years` | all | Terms / Sessions | ADAPT | — | Rename; still calendar spine |
| Class | `academic-levels.index` | `classes` | preschool, daycare (+ optional tuition grades) | Age group / Grade | ADAPT | — | **Enrollment spine today** |
| Section | `academic-cycle-sections.index` | `sections` | preschool, daycare (+ tuition) | Room group / Section | ADAPT | classes, years | **Required on student create** |
| Students | `students.index` | `learners` | all | Child / Learner / Student | ADAPT | sections **today** | Must unlock from section FK |
| Admission enquiries | `admissions.enquiries.index` | `admissions_crm` | all | — | KEEP | — | Programme-aware |
| Admissions waitlist | `admissions.waitlist.index` | `admissions_waitlist` | preschool, daycare, tuition (class seats) | — | ADAPT | **sections** | Wrong for enrichment-only |
| Guardian leave | `guardian-leave.index` | `guardian_leave_inbox` | all (WhatsApp) | — | KEEP | Autom8 leave | New parent menu |
| WhatsApp handoffs | `whatsapp-handoffs.index` | `whatsapp_handoffs` | channel connected | — | KEEP | WhatsApp channel | — |
| WhatsApp FAQ | `whatsapp-knowledge-base.edit` | `whatsapp_kb` | channel connected | — | KEEP | WhatsApp channel | — |
| Record sharing | `data-sharing-requests.index` | `record_sharing` | — | — | DELETE-LATER / HIDE | — | Brief: hide for everyone |
| Campus moves | `campus-moves.index` | `campus_moves` | `multi_campus` | — | KEEP | ≥2 campuses | — |
| Teachers | `teachers.index` | `instructors` | all | Caregiver / Teacher / Instructor | ADAPT | — | — |
| Parents | `parents.index` | `guardians` | all | Guardians / Parents | ADAPT | — | — |
| Groups | `cohorts.index` | `groups` | — | — | HIDE → merge into batches | — | DELETE-LATER after pilots |
| Programmes | `programs.index` | `programmes` | any programme offering | — | KEEP | Feature::Programmes | Central for academy |
| Administrators | `admins.index` | `admins` | all | — | KEEP | — | — |
| Account invitations | `users.invitations.index` | `invitations` | all | — | KEEP | — | — |
| Subjects | `subjects.index` | `subjects` | tuition (+ optional enrichment) | — | HIDE unless tuition | — | Visible to all campuses today |
| {Course} being taught | `course-offerings.index` | `course_offerings` | tuition | Subjects taught | HIDE unless tuition | subjects, years | — |
| Timetables | `timetables.index` | `timetables` | tuition; ADAPT for enrichment batches | Session schedule | ADAPT | periods, sections/offerings | Period-bell model |
| Attendance | `attendance.register` | `attendance_legacy` | tuition / transitional | Class register | HIDE prefer programme attendance | sections/offerings | Dual system |
| Day programme attendance | `attendance.preschool` | `attendance_day` | preschool, daycare | — | KEEP | programmes + types | — |
| Programmes attendance | `attendance.programmes` | `attendance_enrichment` | enrichment, tuition | — | KEEP | programmes + types | — |
| Scanner devices | `scanner-devices.index` | `scanner` | attendance on | — | KEEP | attendance | — |
| Scanner app | `scanner.app` | `scanner` | attendance on | — | KEEP | attendance | — |
| Gradebooks | `gradebooks.index` | `gradebooks` | tuition (lightweight) | Scores / Levels | ADAPT / HIDE preschool | course offerings | Full K–12 surface |
| Exam schedules | `exams.index` | `exams` | tuition (lightweight) | Tests | ADAPT / HIDE preschool | periods | — |
| Grading scales | `grading-scales.index` | `grading_scales` | tuition | — | HIDE unless tuition | — | Brief DELETE-LATER candidate |
| Reports | `reports.index` | `reports` | all | — | ADAPT | registry catalogue | Filter widgets |
| Family requests | `portal-requests.index` | `family_requests` | all | — | KEEP | — | Corrections/apply |
| Calendar | `calendar-events.index` | `calendar` | all | — | KEEP | Feature::Events | — |
| Notices | `notices.index` | `notices` | all | — | KEEP | — | WA broadcast |
| Cases | `incidents.index` | `incidents` | preschool, daycare (safety); optional others | Incidents | ADAPT | Feature::Discipline | — |
| Support plans | `support-plans.index` | `support_plans` | — | — | DELETE-LATER / HIDE | wellbeing | Brief: hide |
| Health records | `health-records.index` | `health_records` | preschool, daycare; optional | — | ADAPT | wellbeing | Parent health updates exist |
| Staff directory | `staff-profiles.index` | `staff` | all | — | KEEP | staff_operations | — |
| Staff leave | `staff-leave.index` | `staff_leave` | all | — | KEEP | staff_operations | — |
| Fee invoices | `fee-invoices.index` | `finance_legacy` | transitional | — | ADAPT → programme fees | section picker UX | Dual ledger |
| Budgets | `budgets.index` | `finance_budgets` | all / plan later | — | KEEP | — | — |
| Facilities | `facilities.index` | `rooms` | all | Rooms | ADAPT | — | Relabel |
| Imports | `imports.index` | `imports` | all | — | KEEP | Feature::Imports | Per-module importers |
| ID cards | `id-cards.index` | `id_cards` | all | — | KEEP | — | QR / pickup |
| Roles | `roles.index` | `roles` | all | — | ADAPT | — | Filter grantable perms |
| Activity logs | `log-viewer.index` | `activity_logs` | platform | — | KEEP | platform | — |

### 2.2 Portal (“My school”) — `PortalArea`

| Area | Route | Module | Offerings | Disposition |
|------|-------|--------|-----------|-------------|
| Results | `portal.results.index` | `portal_results` | tuition | HIDE preschool/daycare |
| Attendance | `portal.attendance.show` | `portal_attendance` | all with attendance | KEEP |
| Timetable | `portal.timetable.show` | `portal_timetable` | tuition / enrichment schedule | ADAPT |
| School calendar | `portal.calendar.index` | `portal_calendar` | all | KEEP |
| Notices | `portal.notices.index` | `portal_notices` | all | KEEP |
| Invoices | `portal.invoices.index` | `portal_fees` | all | KEEP |
| Documents | `portal.documents.index` | `portal_documents` | all | KEEP |
| Requests | `portal.requests.index` | `portal_requests` | all | KEEP |
| Programmes | `portal.programmes.index` | `portal_programmes` | programmes on | KEEP |

Portal areas already have per-campus on/off via Feature::Portal config — fold into registry.

### 2.3 Important hubs **not** in sidebar

| Page | Route | Module | Notes |
|------|-------|--------|-------|
| Features | `schools.features.edit` | `school_settings` | Programme `enabled_types` today |
| Operating profile / language | `schools.operating-profile.edit` | `terminology` | English presets only |
| School setup wizard | `schools.setup` | `onboarding` | Forces Classes step |
| Org dashboard | `organizations.dashboard` | `organizations` | Query budget tests fragile |
| Org WhatsApp connect | `organizations.whatsapp` | `whatsapp_channel` | Channel + marketing |
| Fee definitions | `fees.index`, categories, expenses, cash deposits | `finance_*` | Nested under finance |
| Academic periods | `academic-periods.index` | `academic_years` | Under year |
| Staff attendance QR | `attendance.staff-qr` | `attendance_*` | No menu row |
| Parent PWA | `/v1/app` | `parent_app` | Capability menu |
| Signed parent links | `/v1/links/*` | `parent_deep_links` | Receipts / edit |

### 2.4 Items in the brief’s “live list” that are **already gone** from the app

| Brief name | Code status | Disposition |
|------------|-------------|-------------|
| Graduation plans | App deleted Phase A | ALREADY_REMOVED → DELETE-LATER (tables/audit) |
| Promotions | App deleted | ALREADY_REMOVED → DELETE-LATER |
| Graduations UI | App deleted; `EnrollmentStatus::Graduated` remains | ADAPT status / HIDE language |
| Syllabi | App deleted Phase A | Registry `optional` default off; **no settings toggle** until post-pilot restore slice |
| Report cards / Transcripts | App deleted | ALREADY_REMOVED |
| Rankings | App deleted; `CohortType::RankingGroup` leftover | HIDE enum |
| Boarding / Library | App deleted | ALREADY_REMOVED |

### 2.5 Challenges to the proposed mapping

| Brief proposal | Challenge from code | Recommendation |
|----------------|---------------------|----------------|
| Core always includes “Classes and Sections” as age groups | Enrichment-only still forced through class/section enrollment | Core = **Learners + Guardians + Programmes**; Classes/Sections = preschool/daycare/tuition optional spine until batch enrollment ships |
| Tuition gets full Subjects + trimmed Gradebooks/Exams | Gradebooks/Exams are full K–12 modules today | HIDE for non-tuition; ADAPT tuition to “lightweight scores” in a later phase (not Phase 2) |
| Groups → merge into batches | Cohorts still a live menu with permissions | HIDE via registry first; migrate data in Phase 7 |
| `other_training` offering | Not in `ProgramType` | Add enum value **or** map to `enrichment` + label override — decide in open Qs |
| Growth/milestone reports | Explicitly out of product brief / not built | Keep `optional` off-by-default; do not build in this initiative |
| Daycare hour-based billing screens | Programme fee hourly exists; dedicated UI thin | ADAPT under `finance_programme` + daycare offering |
| Certificates | Not found as a first-class module | Defer; do not invent in Phase 2 |

### 2.6 New modules from recent WhatsApp/parent work (register explicitly)

| Module key | Staff UI / API | `requires_any_of` / conditions |
|------------|----------------|-------------------------------|
| `finance_programme` | Programme fees / ledger on student + templates | programmes |
| `id_cards` | ID cards + scanner | all |
| `whatsapp_channel` | Org WhatsApp connect | org admin + plan later |
| `whatsapp_marketing` | Marketing console launch | channel + marketing flags |
| `family_requests` | Portal request inbox (+ apply corrections) | all |
| `guardian_leave_inbox` | Guardian leave board | all |
| `whatsapp_handoffs` | Handoff inbox | channel |
| `whatsapp_kb` | FAQ sync | channel |
| `admissions_crm` | Enquiries / tours | all |
| `parent_app` | `/v1/app` + `/api/v1` | guardians |
| `parent_capabilities_*` | Derived for Autom8 lookup | child’s programmes ∩ campus offerings |

---

## 3. Dependencies that make hiding unsafe

```text
AcademicYear / Period
    └── used by: calendars, course offerings, timetables, exams, gradebooks, facilities booking

AcademicLevel (Class)
    └── AcademicCycleSection (Section)  ← REQUIRED for StudentRecord create today
            ├── Admission waitlist (section seats)
            ├── Legacy attendance register
            ├── Timetable (section)
            └── Legacy fee invoice student picker

Program (+ ProgramBatch)
    ├── ProgramParticipation ← programme fees, Autom8 programme_types
    ├── Programme attendance (In/Out)
    └── Batch waitlist

Subject → CourseOffering → Gradebooks / Timetable offering rows
```

### 3.1 Preschool-only academy (target)

| Need | Today | After offerings work |
|------|-------|----------------------|
| Admit children | Often invent Class/Section | Enrol into preschool programme/batch (+ optional age group/section) |
| Mid-year join | Awkward / year-gated | Same enrolment flow; auto `joined_late` + fee suggestion (§4.5) |
| Attendance | Day programme + legacy register | Scan-only; hide legacy register always |
| Fees | Programme fees OK; legacy invoice UI awkward | Standard plan + optional suggested adjust + approval |
| Subjects / exams | Still in menu if permitted | HIDE (incl. Gradebooks/Exams for everyone until lightweight scores) |
| Waitlist | Section waitlist | Programme/batch waitlist; section waitlist only if class structure used |

### 3.2 Enrichment-only academy (target)

| Need | Today | After |
|------|-------|-------|
| Learners without “classes” | Create flows assume section | Nullable section; **require** ≥1 programme/batch participation (home batch) |
| Batches / instructors | Programmes feature | KEEP; `schedule_kind` ongoing \| fixed_duration |
| Subjects / gradebooks | Visible | HIDE subjects unless tuition; Gradebooks/Exams hidden for all |
| Admissions waitlist | Section-based | Batch waitlist + CRM |

### 3.3 Tuition academy

| Need | Today | After |
|------|-------|-------|
| Subjects (+ syllabi) | Subjects live; syllabi **app deleted** Phase A | Subjects always for tuition; Syllabi = **optional** module (default off) |
| Assessment | Full gradebooks/exams | **HIDE entirely** until lightweight scores module |
| Daycare billing | Not applicable | HIDE |

### 3.4 Academic years → optional “terms / sessions”

Keep the **data model** (`academic_years` / `academic_periods`) as an **optional** calendar/reporting reference — **not** a precondition for admission, enrolment, fee plans, or ID cards. Relabel via terminology sets. Do **not** invent a second calendar table in early phases. Enrolment truth lives on `program_participation.starts_on` / `ends_on` (plus informational late-join flags and fee-approval fields in §4.5).

---

## 4. Proposed design (for Phase 1+)

### 4.1 Data model

```text
organization_offerings
  organization_id
  offering          -- preschool|daycare|enrichment|tuition|other_training
  enabled           -- bool
  unique(organization_id, offering)

campus_offering_overrides   -- optional per school
  school_id
  offering
  enabled                   -- null = inherit org
  unique(school_id, offering)

offering_change_audits      -- or reuse audit_events with rich context
  actor_id, organization_id, school_id nullable
  before_json, after_json, created_at
```

**Effective offerings (campus):** if the campus has **any** override rows, use that override map; otherwise use the organization set (so org changes propagate to campuses without overrides). On first campus create: **copy org offerings into the effective set by inheritance only** — write **no** override rows until someone edits the campus. Empty set is invalid for an operable campus (force at least one during onboard).

**`other_training`:** offering label alias of `enrichment` for now (not a separate `ProgramType`). Course-style programmes use `schedule_kind = fixed_duration` instead. Split `ProgramType` later only if pilots demand it.

**Turning off:** never delete programme/learner/fee rows; registry returns module disabled → 404. Warn in settings when counts > 0 (participations, fee templates, etc.).

### 4.2 Module registry

Single PHP registry (e.g. `config/modules.php` **or** `App\Support\Modules\ModuleRegistry` loaded from config) each entry:

```text
key, label, label_overrides[offering], sidebar_group, order,
routes[] (name prefixes), permissions[],
requires_any_of[], requires_all_of[],
conditions[]: multi_campus | feature:X | channel_connected | plan_feature:Y,
status: core | optional | deprecated_hidden
```

**Consumers (all mandatory):**

1. Sidebar + command palette + mobile (replace Menu hard-code generator).
2. Route middleware `module:{key}` → 404 for non-platform users.
3. Policies / Roles grantable list filter (do not delete stored perms).
4. Livewire entry authorization (belt + suspenders).
5. Report catalogue + dashboard widgets.
6. `ParentMenuCapabilities` / Autom8 lookup.
7. Import types list + global search providers + notice/calendar categories.
8. Seeders for **new** campuses only.

**Caching:** `Cache::remember("modules:effective:{org}:{campus}", …)` invalidated on offering save. Always resolve with tenant context (`organization_id` / `school_id`).

**Platform admin sidebar:** respect the **working campus** effective offerings by default. An audited **“Support override”** toggle (session-scoped) shows all non-deleted modules for support; every enable/disable of the toggle is audit-logged. `deprecated_hidden` stays hidden unless override is on (and still not resurrected for normal tenants).

**`plan_feature` condition:** registry hook only in Phases 1–6 — **no** new plan/billing columns yet.

### 4.3 Relabelling

| Offering set | Learner | Class-like | Staff |
|--------------|---------|------------|-------|
| preschool and/or daycare only | Child | Age group | Caregiver / Teacher |
| enrichment and/or other_training only | Learner | Batch | Instructor |
| tuition only | Student | Class / Section | Teacher |
| mixed | Learner | Programme group | Staff |

Implementation: extend `SchoolOperatingProfile` **or** replace with `offering_label_sets` keyed by effective offerings; load `lang/{en,ta,hi}/offerings.php` for UI strings. WhatsApp Autom8 keeps separate `en|ta|hi` template language.

### 4.4 Mapping confirmation (locked)

| Brief bucket | Locked stance |
|--------------|---------------|
| Core always-on | Dashboard, settings, calendar, notices, attendance (scan), reports, imports, roles, invitations, learners, guardians, staff, admissions, family requests, finance, rooms, programmes, orgs — **Classes/Sections not core**; optional for preschool/daycare/tuition structures |
| preschool/daycare | Age groups (classes/sections) optional; incidents; daycare billing ADAPT; late join applies |
| enrichment / `other_training` | Batches, sessions, instructors; `other_training` = enrichment label alias; certificates deferred |
| tuition | Subjects **always on** for tuition offering; Gradebooks/Exams **hidden for everyone** until lightweight scores |
| Syllabi | Registry `optional`, default **off**, not offering-gated. **No settings UI** until post-pilot restore (pilot-requested only). When restored: attach at **course/programme** level (an institute may run several programmes in one place), not a single org-wide outline |
| Legacy attendance register | **Hide for everyone, always**; keep code until Phase 7 |
| multi-campus → Campus moves | Only when >1 campus |
| deprecated_hidden in Phase 3 | Record sharing, Support plans, Groups (stop new creates), Grading scales if still visible, plus ALREADY_REMOVED leftovers in Roles UI |
| Groups | Hide Phase 3; no read-only; merge into batches later (no production data) |
| Parent portal Results/Timetable | Same module registry — disabled module ⇒ disabled portal area |
| Roles screen | Only permissions for **enabled** modules; keep stored pivots / tables until Phase 7 |
| ta/hi | Offering **label dictionaries** first; full admin Laravel lang packs after pilots |
| Register new WhatsApp/finance/ID modules | Yes |
| Mid-course / late start enrolment | Same flow as normal enrolment (§4.5) — flag + fee suggestion + approval; no separate product flow |

### 4.5 Mid-course enrolment, fee suggestion, approval and compensation

**Supersedes** earlier “late-joiner product” wording: there is **no separate late-joiner flow**, wizard, screens, or status machine. Children may be onboarded on **any calendar date**, including with no academic year/term active. Applies to preschool mid-year admissions as well as enrichment, tuition, and fixed-duration courses.

#### Enrolment independence (unchanged spine)

| Rule | Detail |
|------|--------|
| Spine | Child must have ≥1 **active** programme/batch participation. Section optional. |
| Primary | `is_primary` auto-set to the earliest active participation; staff-changeable; auto-promoted if the primary ends |
| Dates | Each participation has `starts_on` (join / start date) and nullable `ends_on`. `academic_year_id` is **optional and reporting-only** — never used in validation |
| Gates that must work with no active year | Admission, enrolment, fee plan selection, QR/ID card issue (**invoicing** waits on fee approval when amount differs — below) |
| Programme attribute | `schedule_kind`: `ongoing` \| `fixed_duration` |
| Capacity | Seat capacity + waitlists remain enforced mid-course |

#### Informational “joined late” flag (automatic)

When `starts_on` is after the batch/programme scheduled start, the enrolment is automatically flagged:

| Field | Meaning |
|-------|---------|
| `joined_late` | bool (derived / stored for reporting) |
| `missed_days` / `missed_sessions` | Informational counts since batch start through day before join |

No special enrolment status. Reports may list “joined late” as a filter on the normal enrolment list.

#### Fee step (normal enrolment UI)

1. Always show the **standard fee plan**.
2. If the enrolment starts after the batch/programme start, **also** show a **suggested** adjusted amount, clearly labelled **“Suggestion”**. The suggestion **never** applies automatically.
3. Staff with `fees.propose_deviation` may: accept the suggestion, keep the standard fee, or enter any **custom** amount — with a **mandatory reason** when not keeping the standard plan. The final fee is mutually decided with the family; **no formula is forced**.
4. Admission fee and other one-time charges remain independent of the suggestion.

#### Suggestion arithmetic (cosmetic; staff may edit freely)

Compute in **integer paise**, then round the **displayed suggestion** to the **nearest whole rupee, half up**. Show the **unrounded** paise value in the breakdown. Persist formula inputs (session/day counts, standard fee) on screen and in the approval record.

| `schedule_kind` | Suggestion |
|-----------------|------------|
| **`fixed_duration`** | `standard fee × remaining scheduled sessions ÷ total scheduled sessions`. Sessions from the **batch schedule**, excluding holidays and cancelled sessions. **Include** the join date’s session if it has not happened yet. **Fallback** to calendar-days formula (same as ongoing’s day ratio against an appropriate span) if no session schedule exists. |
| **`ongoing`** | Only the **first billing period** is adjusted: `standard period fee × remaining calendar days in that billing period ÷ days in the period`, with the **join date counted inclusive**. Later billing periods are **full price**. Programme end date is **not** used. |

#### Approval (fee deviation)

| Rule | Detail |
|------|--------|
| Who may propose | Permission **`fees.propose_deviation`** — default on front desk, accounts, campus head; **not** teachers or scanner. Orgs may clone roles to adjust |
| When required | Any final amount **≠** standard fee plan → approval by **campus head** or **organization admin** before invoicing |
| Self-approve | Approver **cannot** be the proposer unless the org relaxes separation of duties (audit-logged) |
| Auto-approve threshold | Per org: absolute paise **and/or** percent of standard fee. If **both** set, deviation must satisfy **both**. Applies to deviation size in **either direction**. **Default: no threshold** (every deviation needs approval) |
| Cutoff past join | If org sets a late-join cutoff and join is past it → **same** approval path (not a separate approval type) |
| **Not blocked** while pending | Enrolment completion and **QR card issue** proceed; **attendance must never wait** on fee approval |
| **Blocked** until approved | First invoice and instalment schedule generation |
| Rejected | Staff edit amount/reason and resubmit |

**Persist:** suggested amount + unrounded breakdown + formula inputs, proposed final amount, approved amount, proposer, approver, reasons. Ledger remains **append-only**.

#### Compensation (same fee step, simple field)

Shown only if the organization’s compensation policy is enabled:

| Value | Meaning |
|-------|---------|
| `none` | No compensation |
| `makeup_sessions` | Makeup sessions / catch-up (entitlement tracking) |
| `extended_end_date` | Extend access (entitlement tracking) |
| `fee_credit` | Staff-entered adjustment via the **same fee approval** mechanism — not a separate flow |
| `custom` | Free text |

Policy value in force is **snapshotted** on the enrolment. Later org policy edits do not rewrite what was promised. Entitlements for makeup/extensions: owed / delivered / expired. **Makeup delivery tracking:** staff UI only for now, with a **mandatory reason**; scanner/session consumption deferred (single-scan default makes per-session consumption unreliable). Keep the data model ready for later scanner consumption.

#### Reports / visibility

- Enrolment and fee screens: joined-late flag, suggestion vs proposed vs approved, compensation terms, approval state.
- Reports: filter “joined late”; pending fee approvals; owed makeup/extensions (no dedicated late-joiner product area).

#### Autom8 / contract impact

**No new contract items from this amendment.** `makeup_request` and `makeup_balance` remain **flagged for a later slice** (still absent from [`ParentMenuCapability`](../app/Enums/ParentMenuCapability.php) and guardian lookup fixtures). Do not bump the Autom8 contract in offerings Phases 1–6 for makeup.

#### Suggested data (implement after approval)

```text
programs.schedule_kind                     -- ongoing | fixed_duration

organization_fee_enrolment_settings        -- or JSON on org
  compensation_policy_enabled, compensation_default, late_join_cutoff_*,
  fee_deviation_auto_approve_paise nullable,
  fee_deviation_auto_approve_percent nullable,  -- both must pass if both set
  allow_self_approve_fee_deviation bool default false

program_participations (extend)
  is_primary bool
  joined_late, missed_days, missed_sessions
  fee_suggested_amount_paise, fee_suggested_amount_rounded_paise
  fee_suggestion_breakdown_json   -- inputs + unrounded + formula kind
  fee_proposed_amount_paise, fee_approved_amount_paise
  fee_approval_status  -- not_required | pending | approved | rejected
  fee_proposed_by, fee_approved_by, fee_proposal_reason, fee_approval_reason
  compensation_terms_snapshot
  academic_year_id nullable (reporting only)

participation_compensation_entitlements
  kind, owed, delivered, expired, delivery_reason, meta, dates
  -- scanner_consumption_id nullable reserved for later
```

Permission: `fees.propose_deviation` (seed + backfill to front-desk / accountant / campus-head templates).

---

## 5. Onboarding and settings

### 5.1 Onboarding wizard

Insert **Offerings** step early in:

1. Platform org onboard (`OnboardOrganizationForm`) — set org defaults.
2. Campus setup (`SchoolSetupStep`) — replace or precede **Classes**; copy org offerings; allow campus override for chains.

Checklist (`SchoolSetupChecklist`): stop requiring Classes/Subjects for enrichment-only; require at least one Programme type + fee plan instead.

### 5.2 Settings (post-onboard)

- Org settings: manage organization offerings (org admin).
- Campus settings: optional override + warning table (counts of blocked-module data).
- Super-admin: can view/edit any org’s offerings for support; audit every change (`AuditAction` new case e.g. `OfferingsChanged`).

### 5.3 Super-admin override

Platform admins see the working campus’s effective offerings by default. Audited **Support override** toggle (see §4.2) reveals all modules for support. Module middleware still 404s disabled modules for non-platform users.

---

## 6. Locked decisions (former open questions 1–12)

| # | Decision |
|---|----------|
| 1 | **Enrolment spine:** `academic_cycle_section_id` nullable. ≥1 **active** programme/batch participation; `is_primary` = earliest active (staff-changeable, auto-promote). Section only where preschool/tuition class structures apply. `academic_year_id` reporting-only. |
| 2 | **`other_training`:** label alias of `enrichment`; use `schedule_kind` (`ongoing` \| `fixed_duration`). Split ProgramType later only if pilots need it. |
| 3 | **Org vs campus:** first campus inherits org offerings with **no** override rows until edited. Effective = campus override if present, else org (org changes propagate). |
| 4 | **Tuition assessment:** hide Gradebooks and Exams for **everyone** until lightweight scores exists. Tuition gets Subjects always. **Syllabi:** registry `optional` default off, not offering-gated; **no settings toggle** until post-pilot restore. |
| 5 | **Legacy attendance register:** hide for everyone, always (scan-only). Keep code until Phase 7. |
| 6 | **Record sharing / Support plans:** `deprecated_hidden` in Phase 3. No K–12 holdouts. |
| 7 | **Groups:** hide Phase 3; stop new creates; no read-only mode; merge into batches later. |
| 8 | **Platform admin sidebar:** respect campus offerings by default; audited Support override shows everything. |
| 9 | **Parent portal Results/Timetable:** same module registry; no separate portal map. |
| 10 | **ta/hi:** offering label dictionaries first; full admin lang packs after pilots. |
| 11 | **Plan features:** registry condition hook only; no new columns yet. |
| 12 | **Dead permissions:** hide from Roles screen in Phase 3; keep stored permissions and tables until Phase 7. |

**Amendments (supersede conflicting late-joiner / fee / syllabi answers):** §4.5 — no separate late-joiner product; fee suggestion + approval; compensation as a field on the same fee step; syllabi optional; **no** Autom8 contract bump for makeup in this initiative.

**Staff-roles (locked for composition; see [`staff-roles-plan.md`](staff-roles-plan.md)):** migrate legacy `admin` → `campus-head` (leave `organization-admin`); teacher scan off by default; explicit group assignments; SoD on by default with org relax setting; `fees.propose_deviation` + fee approvers; `period_wise` scanner session select; absent job per campus after IST cutoff; Roles UI reads the same module registry. Parallel tracks OK; enrolment spine + fee-approval must land before attendance modes that depend on enrolment start/end.

---

## 7. Test plan, phases, risks, open questions

### 7.1 Phases (after approval — tests first, each shippable)

| Phase | Deliverable |
|-------|-------------|
| **1** | Offerings tables + audit + `ModuleRegistry` skeleton + `EffectiveOfferings` + cache invalidation; register `syllabi` as `optional` default off (**no** settings UI) |
| **2** | `module:` middleware (404) + policy/permission filtering + sidebar/nav from registry + Support override toggle |
| **3** | Move modules into registry; `deprecated_hidden`; hide dead perms from Roles UI; enrolment spine ADAPT (nullable section, ≥1 active participation, `is_primary`) |
| **4** | Onboarding + settings for offerings + data-exists warnings (no syllabi toggle) |
| **4b** | Fee suggestion arithmetic + `fees.propose_deviation` + approval/SoD/thresholds + compensation field; invoice gated; QR/attendance not gated |
| **5** | Terminology label dictionaries en/ta/hi + neutral multi-offering labels |
| **6** | Autom8/Parent `menu_capabilities` from registry + reports/dashboard; **no** makeup capability |
| **7** | **Only with explicit go-ahead:** delete deprecated modules, routes, migrations, tests |
| **Post-pilot** | Syllabi restore slice only if a pilot asks; then expose settings toggle |

### 7.2 Acceptance tests

- Preschool-only: no Subjects/Gradebooks/Exams/Transcripts; URLs 404; mid-year admit with no academic year uses **same** enrolment flow.
- Enrichment-only: no Classes/Sections required; ≥1 active participation + `is_primary`; start after batch start → `joined_late` + suggestion shown, not auto-applied.
- Suggestion arithmetic: fixed_duration session ratio (exclude holiday/cancelled; include future join-day session); ongoing first billing period day ratio; fallback; nearest-rupee half-up with unrounded breakdown visible.
- Fee: propose via `fees.propose_deviation`; teachers/scanner cannot; deviation → pending; proposer ≠ approver unless SoD relaxed; dual threshold AND logic; invoice only after approve; QR + attendance while pending.
- Compensation snapshot; makeup delivery staff UI + reason only; `fee_credit` via fee approval.
- Tuition: Subjects on; Syllabi not in settings and still 404; Gradebooks/Exams 404.
- `admin` → `campus-head` migration: no campus-scoped user gains organization-wide access.
- Multi-offering / campus override / tenant isolation / Roles UI filtered by registry.

### 7.3 Risks

| Risk | Mitigation |
|------|------------|
| Create-student still assumes section | Phase 3 enrolment ADAPT before enrichment-only gate |
| Syllabi accidental exposure | Registry off + no settings UI until post-pilot restore |
| Suggestion mistaken for charged amount | Label “Suggestion”; never auto-apply; tests |
| Invoice before approval / attendance blocked | Invoice waits; enrol/QR/attendance do not |
| Self-approve / wrong proposers | Dedicated permission + SoD; audit when relaxed |
| Policy edit rewriting compensation | Snapshot on enrolment |
| Premature DELETE | Phase 7 locked |

### 7.4 Former open questions — locked answers

| # | Answer |
|---|--------|
| 1 | **Syllabi:** do not restore now. No settings toggle (not even inert). Registry entry stays `optional` default off. Post-pilot restore only if a pilot asks; does not block current phases. |
| 2 | **Suggestion arithmetic:** as in §4.5 (`fixed_duration` session ratio with holiday/cancel exclusions + join-day session if not yet held; fallback to days; `ongoing` = first billing period only, join inclusive; nearest rupee half-up; show unrounded + inputs). |
| 3 | **Auto-approve:** absolute paise and/or percent; both set ⇒ both must pass; either direction; default none. |
| 4 | **Propose:** `fees.propose_deviation` — front desk, accounts, campus head by default; not teachers/scanner. Approver = campus head or org admin ≠ proposer unless SoD relaxed. |
| 5 | **Makeup delivery:** staff UI + mandatory reason; scanner consumption deferred; keep schema ready. |
| 6 | **Home batch:** ≥1 active participation; `is_primary` = earliest active, staff-changeable, auto-promote when primary ends. |
| 7 | **`academic_year_id`:** optional, reporting-only, never validation. |
| 8 | **Phase ordering:** parallel OK; **dependency:** enrolment spine + fee-approval before staff-roles attendance modes / anything needing enrolment start/end. Scanner devices + role model may parallel. |
| 9 | **`admin` remap:** migrate to `campus-head`; leave `organization-admin`; display/compat alias only; migration test proves no campus user gains org-wide access. |

**Still deferred (not blocking Phase 1):** `makeup_request` / `makeup_balance` Autom8 contract; scanner makeup consumption; syllabi restore.

**No further open questions** for offerings Phase 0 — awaiting explicit Phase 1 go-ahead.

---

## 8. Working rules (locked for implementation phases)

- Follow `AGENTS.md` and `.ai/rules/*`. Prefer Boost tools; Sail for artisan/tests.
- Run pint, phpstan, and the **affected** tests each phase; full suite before calling a phase done.
- **No module/migration deletion** until Phase 7 + explicit approval.
- No new Composer/NPM dependencies without stating why.
- Summarise changes, deferred items, and assumptions at the end of each phase.
- Fee ledger **append-only**; compensation **snapshots** never rewritten by policy edits; fee suggestions never auto-apply.

---

## 9. Phase 0 deliverable checklist

- [x] Sidebar / routes / permissions audit  
- [x] Full inventory with KEEP/ADAPT/HIDE/DELETE-LATER  
- [x] Dependency risks for preschool-only and enrichment-only  
- [x] Data model + registry + caching + relabel design  
- [x] Onboarding / settings / super-admin  
- [x] Decisions 1–12 locked (+ amendments)  
- [x] Mid-course enrolment / fee suggestion+approval / compensation field  
- [x] Syllabi optional (no UI); makeup contract deferred  
- [x] Open questions 1–9 answered  

## 10. Phase 1 completion notes

**Shipped**

- Tables: `organization_offerings`, `campus_offering_overrides`
- Enums: `Offering`, `ModuleStatus`
- Models + `InSchool` on campus overrides
- Actions: `SetOrganizationOfferings`, `SetCampusOfferingOverrides` (set + clear) with `RecordAuditEvent` (`OrganizationOfferingsChanged`, `CampusOfferingsChanged`)
- `EffectiveOfferings` resolver with tenant-keyed cache + invalidation
- `ModuleRegistry` + `ModuleDefinition` + `config/modules.php` skeleton (incl. `syllabi` optional default-off, deprecated_hidden stubs, `plan_feature:` hook that always allows)
- Helpers: `effective_offerings()`, `modules()`
- Tests: `tests/Feature/Offerings/*` — 12 passed

**Deferred (later phases)**

- Route middleware, sidebar, Roles UI filtering, Support override toggle (Phase 2)
- Full Menu.php migration into registry (Phase 3)
- Onboarding/settings UI (Phase 4)
- Fee suggestion/approval (Phase 4b)
- Enrolment spine / `is_primary` (Phase 3)
- Wiring WhatsApp `channel_connected` / Feature flag conditions for real

**Assumptions**

- Campus with any override rows uses **only** those enabled override offerings (missing offering = off for that campus)
- Optional modules with empty `requires_*` stay disabled until an explicit enable setting exists
- `other_training` is stored as its own offering value; `programType()` maps to enrichment
- App MySQL may still need `php artisan migrate` for the new tables if migrate status was already dirty; tests use RefreshDatabase

**Verify locally:** `docker exec -u sail -e SKUUL_SKIP_TEST_LOCK=1 bodhini-laravel.test-1 php artisan test --compact tests/Feature/Offerings/`

## 11. Phase 2 completion notes

**Shipped**

- `module:` middleware (`EnsureModuleIsEnabled`) → **404** when off; platform Support override may pass
- Alias registered in `bootstrap/app.php`; wired on subjects, classes, sections, exams, gradebooks, programmes, groups, record sharing, support plans, legacy attendance register, campus moves
- Sidebar: `module` key on mapped Menu items; visibility via `modules()->enabled()`
- Roles: `RoleAuthority::grantableBy` hides permissions belonging to disabled registry modules (unmapped perms stay until Phase 3)
- Support override: session service + audited `SetModuleSupportOverride` + Livewire toggle on School setup (platform only)
- Empty org offerings remain **permissive** (all offerings) until Phase 4 writes a real profile
- Syllabi restore note: **course/programme-scoped** when a pilot asks

**Deferred**

- Full Menu → registry migration and remaining route groups (Phase 3)
- Enrolment spine / `is_primary` (Phase 3)
- Onboarding offerings UI (Phase 4)

**Assumptions**

- Blocking Roles perms = union of permissions listed on disabled modules only
- Command palette follows the same Menu visibility (inherits module gates)
- `@can('manage platform')` gates the Support toggle on settings

**Tests:** `tests/Feature/Offerings/` — 21 passed

## 12. Phase 3 completion notes

**Shipped**

- Registry expansion: `timetables`, `grading_scales` (deprecated_hidden), `portal_results`, `attendance_day`, `attendance_enrichment`, `scanner`, `learners`
- `config/modules.php` `dead_permissions` + `ModuleRegistry::deadPermissions()` / `blockedPermissionsFor()` (Roles UI)
- Menu module keys: timetables, grading scales, day/enrichment attendance, scanner, learners
- Route `module:` middleware: grading scales, timetables, attendance day/enrichment, scanner
- Portal Results/Timetable gated via `PortalAccess::AREA_MODULES` → registry
- Enrolment spine: `program_participations.is_primary` + `ParticipationPrimary`; `ChangeProgramParticipation::join(..., activate:)` reconciles primary
- Create-student: section path when `sections` enabled; enrichment-only → programme + batch, Active + primary, nullable section
- Tests: `EnrolmentSpineTest`, registry/Roles updates

**Deferred**

- Full Menu.php generator rewrite from registry (more keys still hard-coded)
- Forcing ≥1 participation on section-based (preschool) admits
- Onboarding/settings offerings UI (Phase 4)
- Fee suggestion/approval (Phase 4b)
- Stopping Groups creates beyond middleware 404 (already hidden)

**Assumptions**

- Empty org offerings remain permissive until Phase 4
- Portal Results uses tuition-gated `portal_results`, not deprecated `gradebooks`
- Academic year still required only for section-based admits

**Verify locally:** `docker exec -u sail -e SKUUL_SKIP_TEST_LOCK=1 bodhini-laravel.test-1 php artisan test --compact tests/Feature/Offerings/ tests/Feature/StudentTest.php tests/Feature/CohortTest.php`
