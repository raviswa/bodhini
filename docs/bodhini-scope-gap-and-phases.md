# Bodhini — scope gap vs full product brief (2026-12-14)

**Purpose:** Revisit the full academy SaaS brief after QR/attendance Phases 1–4. Map what is shipped, what is partial, and what is missing — then define **remaining work as independently shippable phases**.

**Authoritative product brief (this revisit):** multi-tenant SaaS for academies (preschool **as one programme type** + daycare + enrichment + tuition); WhatsApp-first parents + parent PWA on `/v1`; **no** mood/meals/naps/activity/photo feeds; growth/milestones optional and off by default; fee ledger; admissions CRM; Autom8 WhatsApp; remove K–12 surface.

**Related:** [`preschool-fork-plan.md`](preschool-fork-plan.md) (older fork plan), [`id-card-qr-attendance-plan.md`](id-card-qr-attendance-plan.md) (QR 1–4 done).

**Still missing Phase 0 deliverable:** `docs/bodhini-redesign-plan.md` (full KEEP/ADAPT/REMOVE inventory). Treat **Phase A** below as writing that plan before large deletions.

---

## 1. Shipped vs brief (summary)

| Brief area | Status | Notes |
|------------|--------|--------|
| Org → operating entity → campus tenancy | **Partial** | Entity layer + onboard + subscription lock shipped; still named `schools` / `school_id`; franchise roles thin; org scoping incomplete |
| Super admin onboard + subscription state | **Mostly done** | Manual gateway; audit events; tenant lock |
| Module toggles (preschool optional) | **Partial** | Feature flags exist; programme types not yet daycare/tuition-first; Core = preschool only |
| REMOVE K–12 surface | **Done (Phase A)** | Boarding/library/promotions/graduation/rankings/RC/syllabus removed; gradebooks/exams/timetable/portal kept |
| Programmes / batches / multi-enrolment | **Done (Phase B MVP)** | Types remapped; batches, capacity, waitlists, sessions/rooms, conflicts, visiting instructors, type toggles |
| Guardians / fee payer / authorised pickups | **Shipped (C)** | Pivot fee-payer + consent; `authorised_pickups`; ID/scanner consent gates; pickup QR in Phase E |
| ID cards + QR + print | **Done (MVP)** | Credentials, templates, Dompdf CR80, `/c/{token}` |
| Attendance events In/Out + programme scope | **Done (MVP)** | `attendance_events` / `attendance_days`; preschool vs programmes UI; legacy `AttendanceRecord` still parallel |
| Attendance settings + pickup + birthday | **Shipped (E core)** | `attendance_settings`, scanner resolver, pickup warn/block, campus form on scanner page, `skuul:send-birthday-reminders` |
| Scanner API + device tokens + offline sync | **Done (API)** | `/api/scanner/v1` |
| Staff scanner PWA | **Shipped (F)** | `/scanner/app` — camera/manual QR, offline queue, sync, allergy alerts |
| Fee templates / ledger / receipts (academy) | **Shipped (D core)** | Overrides, discount rules, schedules, session packs, term billing (`programme-fees:post-term`), receipt PDF; legacy invoices still parallel |
| Admissions CRM | **Partial (G)** | Enquiry pipeline + Autom8 lead upsert stub; waitlist unchanged |
| Chain dashboards | **Partial (G)** | Org dashboard + fee due / check-ins / open enquiries per campus |
| Parent WhatsApp bot + Autom8 | **Phase I in progress** | Plan + contract in repo; **Phase 1** channel model + resolver + permissions shipped |
| Parent PWA + `/api/v1` | **MVP (H)** | OTP + Sanctum `/api/v1`; PWA at `/v1/app`; legacy portal still present |
| Consent / opt-in / DPDP | **Not started** | |
| Birthday reminders | **Shipped (E)** | Daily staff notice per campus via `skuul:send-birthday-reminders` |
| No daily activity/photo feed | **Aligned** | Correctly absent — keep it that way (older fork “v2 daily reports” is **out of scope** for this brief) |

### Decision conflicts to lock (defaults below)

| Topic | Earlier QR/fork plan | This brief | **Default for next phases** |
|-------|----------------------|------------|------------------------------|
| Staff scanner client | Expo app, not Vite PWA | “Mobile-first **PWA** scanner” | **Staff scanner PWA** on same `/api/scanner/v1` first; Expo later if needed |
| Parent mobile | Expo guardian (fork Phase 6) | WhatsApp-first + **parent PWA** `/v1` | **Parent PWA + WhatsApp**; no native parent app |
| Daily reports / photos | Fork v2 sell feature | Explicitly **do not build** | **Do not build** |
| Growth / milestones | Fork v3 observations | Optional module, off by default | Deferred optional module after MVP |

---

## 2. Revised phase roadmap (remaining work)

Phases below are **new numbering for remaining work** after what is already in the tree. Each phase must be shippable alone with tests.

### Phase A — Redesign inventory + product surface cut (brief Phase 0 + delete)

**Status (2026-12-14):** Inventory written ([`bodhini-redesign-plan.md`](bodhini-redesign-plan.md)). Hard-deleted boarding, library, promotions, graduation plans, rankings, report cards/transcripts, syllabus/curriculum-library/lesson-notes. **Kept** gradebooks, exams, timetable, student portal (minus K–12 portal areas). App boots (`route:list`). Focused regression suites green. Recovery tag `pre-k12-removal` points at the commit before the K–12 surface cut. MySQL tables for removed modules not dropped yet.

**Risk:** Large PR; keep recovery tag.

---

### Phase B — Academy programmes domain

**Status (2026-12-14):** Programme types remapped to **preschool | daycare | enrichment | tuition**. `ProgramBatch` with capacity, sessions (optional room), waitlist, instructors (`EmploymentType::Visiting`), schedule conflict checks on join, batch attendance scope keys, and campus `Feature::Programmes` `enabled_types` toggles.

**Ship:** Programme types **preschool | daycare | enrichment | tuition** (extend `ProgramType`); batches; schedules/rooms/capacity/waitlists; multi-programme enrolments (child in preschool + evening batch); instructors including visiting; schedule conflict detection; org module toggles so academies without preschool hide Core/daycare.

**Depends on:** Phase A recommended (less K–12 noise); can start types/batches before full deletion if needed.

**Gap filled:** Brief §1 programmes and enrolment.

---

### Phase C — People: guardians, pickups, consent

**Ship:** Guardians with unique phone identity; fee-payer flag; several guardians per child; `authorised_pickups`; parental consent before photo-on-card / health share; rename discipline → incident/observation language in UI.

**Depends on:** Phase B enrolments preferred.

**Gap filled:** Brief §3 people; safety prerequisite for pickup verification.

---

### Phase D — Fee engine and ledger (tests first)

**Ship:** Fee templates per programme (one-time, recurring, term, hourly, session packs); discount/charge rules; extended-hours from `HoursStayedReader` + grace; per-child overrides + payment schedules; append-only ledger (charges, discounts, payments, adjustments, waivers); integer paise INR; receipts per campus per FY (April–March); GST-ready fields; manual payment recording; Razorpay interface stub only.

**Depends on:** Phase B (programme/enrolment keys); Phase 3 attendance hours already available.

**Gap filled:** Brief §2 fees — **largest commercial differentiator**.

---

### Phase E — Attendance settings + pickup verification + birthday

**Status (2026-12-14):** Campus + **per-programme** attendance settings; pickup person QR (`authorised_pickup` credentials) on checkout; staff QR register at `attendance/staff-qr`; legacy `AttendanceRecord` feed via `LegacyProgramAttendanceMirror` (`register_key` `program:{id}`); birthday job 06:00.

**Ship:** Persisted `attendance_settings` (Present/Absent vs In/Out per org/campus/programme; hourly programmes force In/Out with warning); optional pickup verification warn/block; birthday reminder job/notices; retire or feed-only legacy `AttendanceRecord` cutover; staff attendance register on QR.

**Depends on:** Phase C for pickup block mode.

**Gap filled:** Brief §5 polish; former QR Phases 5–6 leftovers.

---

### Phase F — Staff scanner PWA

**Status (2026-12-14):** Standalone PWA at `scanner/app` (Vite bundle, web manifest, service worker shell). Device token setup, `BarcodeDetector` camera loop, manual paste, offline queue + `/api/scanner/v1/sync`, pickup staging, allergy/medical/pickup banners on results. Menu + scanner devices link.

**Ship:** Lightweight staff PWA (camera + offline queue) against existing `/api/scanner/v1`; device registration UX polish; allergy alerts on scan UI.

**Depends on:** Scanner API (done).

**Gap filled:** Brief “mobile-first PWA scanner”; replaces waiting on Expo for pilot.

---

### Phase G — Admissions CRM + chain dashboards

**Ship:** Enquiry → visit/trial → admission → waitlist; source tracking; follow-ups; re-enrolment; chain dashboards (enrolment, attendance, dues, branch comparison).

**Depends on:** Phase B + D for meaningful metrics.

**Gap filled:** Brief §6–7.

---

### Phase H — Parent API `/v1` + parent PWA

**Ship:** Versioned `/api/v1` for guardians (children, attendance, fees/dues, receipts, calendar, FAQ); OTP/PIN login; lightweight PWA (not K–12 portal); strip student portal; WhatsApp deep links into PWA for rich items.

**Depends on:** Phase C + D (+ E for attendance views).

**Gap filled:** Brief parent experience (web half).

---

### Phase I — Autom8 WhatsApp bot + consent/campaigns

**Ship:** Read Autom8 codebase; write/check `docs/bodhini-integration-contract.md`; transactional outbox; signed webhooks; guardian lookup API; Hi → which child → programme-shaped menus; prospect flow → enquiry; step-up for sensitive actions; Meta rate/config tables; org/campus sender model; opt-in/opt-out; usage metering. **No real WhatsApp in tests.**

**Depends on:** Phase G (enquiry), H (PWA links), D (fees/receipts).

**Gap filled:** Brief WhatsApp + Autom8 section.

---

### Phase J — Tenancy hardening (campuses rename + isolation)

**Ship:** Rename `schools` → `campuses` / `campus_id` where practical; broaden `organization_id` / `operating_entity_id` on money and credential rows; org-scoped route bindings; franchisor/franchisee/regional roles; branding edit UI; cross-tenant leak audit (queries, cache, files, jobs, notifications).

**Can run in parallel** with later phases once Phase A is done; do not block Phase D on full rename if `school_id` remains interim (as QR tables do today).

---

## 3. Suggested build order for Vidhya Sadhan pilot

```text
A (cut K–12 + redesign doc)
  → B (programmes/batches/enrolments)
  → C (guardians/pickups/consent)
  → D (fee ledger)     ← commercial core
  → E (attendance settings + birthday)
  → F (staff scanner PWA)
  → H (parent PWA /v1)  ← can start stub API earlier
  → G (admissions + chain dashboards)
  → I (Autom8 WhatsApp)
  → J (campuses rename / franchise polish) interleaved when safe
```

**Already done (do not re-do):** SaaS onboard/subscription (Phase 1 slice); ID credentials + print; programme-scoped attendance events; scanner API + devices.

---

## 4. Explicit non-goals (confirm)

- Mood / meals / naps / activity feeds / photo sharing  
- Native parent or staff apps before PWA proves the API  
- Payment gateway live (interface only until approved)  
- Payroll, LMS, marketplace, Aadhaar collection, open guardian–teacher chat  

---

## 5. Open questions (batch)

1. Approve Phase A deletion list and pre-removal git tag name?  
2. Confirm staff client = **PWA now** (Expo deferred)?  
3. Confirm growth/milestones stay **off** until after Autom8?  
4. Is Autom8 repo path available locally for Phase I contract work?  
5. Pilot fee: start with recurring + hourly extended only, or also session packs in Phase D v1?  

---

## 6. Status

| Item | State |
|------|--------|
| This gap document | **Written 2026-12-14** |
| Next action | Phase C shipped; recommend **Phase D** (fee ledger) or **Phase E** (pickup verification) |
| QR/ID plan Phases 1–4 | Complete |
| Birthday (old QR Phase 5) | Moved into **Phase E** |
| Expo staff app (old QR Phase 6) | Superseded by **Phase F** PWA unless user reinstates Expo |
