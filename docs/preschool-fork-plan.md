# Bodhini preschool SaaS fork — Phase 0 plan

**Status:** Phase 0 **approved** (2026-11-23). Phase 1 SaaS + QR attendance (ID plan 1–4) largely shipped.  
**Scope revisit (2026-12-14):** Full academy brief re-audited — remaining work is phased in [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md) (Phases A–J). Daily reports/photos are **out of scope** for the current brief.  
**Codebase:** Skuul V3 hard fork (Laravel 13, Livewire 4, Spatie Permission, MySQL, Redis).  
**Product:** Indian academies — preschool as **one programme type** + daycare + enrichment + tuition; owned chains **and** franchise.  
**Tenant:** Organization (brand) → **Operating entity** (legal entity) → Campus.  
**First pilot:** **Vidhya Sadhan**.  
**Related plans:** [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md), [`id-card-qr-attendance-plan.md`](id-card-qr-attendance-plan.md), Autom8 contract (not yet in repo).

---

## Executive snapshot

| Area | Finding |
|------|---------|
| Scale | ~130 models, ~179 Livewire, ~217 migrations, ~176 feature tests |
| Tenancy today | Organization → School. **Missing operating entity** — cannot express franchise. |
| Target tenancy | Organization (brand) → Operating entity (GSTIN/books) → Campus |
| Already started | Platform admin, onboarding, subscription lock, `app_branding`, gateway, hosts, Phase1 tests |
| Biggest fork cost | Remove K–12; add operating entity; preschool sell features (daily reports, safety, enquiry) |
| Critical gap | No global `InSchool`; campus tables lack `organization_id` / `operating_entity_id` |

---

## 1. Module classification (summary)

| Verdict | Modules |
|---------|---------|
| **KEEP / ADAPT** | Org/campus tenancy, invitations, notices, guardian portal shell, staff profiles + leave, calendar/year, payment channel pattern, health/incidents (as observation/incident) |
| **REMOVE** | Subjects, course offerings, gradebooks, exams, syllabus, timetable, promotions, boarding, library, **student logins / student portal**, Skuul demo seeders / demo-campus installer, K–12 feature flags |
| **DEFER** | Data-sharing / transfer packages (same-org campus moves cover chains); budgets, cash deposits, financial periods (Tally/CSV export instead) |
| **DO NOT BUILD** | Payroll, full accounting, LMS/video classes, guardian–teacher open chat, marketplace, Aadhaar collection |

Copy language: use **incident** and **observation** — never “discipline” for a preschool child.

Full surface inventory for Phase 2 deletion tracking remains: Gradebook*, Exam*, Ranking*, Transcript*, ReportCard*, Syllabus*, Curriculum*, LessonNote*, Timetable*, Subject*, CourseOffering*, TeachingAssignment*, Graduation*, Boarding*, Library*, student portal panels.

---

## 2. Tenancy

### 2.1 Target design

```text
Platform
  └── Organization (brand / franchisor) — app_branding, templates, brand locks
        └── Operating entity (legal entity) — GSTIN, bank, books, receipt series, subscription payer
              └── Campus — rooms, staff, enrolments, daily ops
```

| Mode | Shape |
|------|--------|
| **Owned chain** (Vidhya Sadhan) | One operating entity, auto-created at onboard, mostly invisible in UI |
| **Franchise network** | One operating entity per franchisee |
| **Mixed** | Allowed — owned + franchised campuses under one brand |

Money/legal attach to **operating entity**: GSTIN, FY receipt series, ledger, royalty invoices, entity-pays subscription.

### 2.2 Isolation rules

1. Tables carry `organization_id`; money/legal also `operating_entity_id`; campus-scoped also `campus_id`.  
2. Franchisee A cannot resolve franchisee B at model, route, API, or QR-scan.  
3. Franchisor sees aggregates; child PII only if org toggle on (**legal / DPDP** — default off).  
4. Hosts: `{org-slug}.bodhini.app`; `admin.bodhini.app`. Enforce via `TENANCY_ENFORCE_HOSTS` when DNS ready.

### 2.3 Brand lock levels

| Level | Examples |
|-------|----------|
| Locked by brand | Programme definitions, fee floors, curriculum library, receipt/ID/WhatsApp templates |
| Override within limits | Fees inside a band, extra batches, local notices, staff, rooms |
| Fully local | Staff, enrolments, daily operations |

Templates stay **linked** with override flags (not one-time clone) so brand updates can flow down.

---

## 3. Data model (highlights)

Physical rename: `schools` → `campuses` in Phase 2 baseline. New FKs use `campus_id` + `operating_entity_id`.

| Table | Notes |
|-------|-------|
| `organizations` | slug, app_branding, plan limits, `franchisor_child_pii` toggle, brand-lock settings |
| `operating_entities` | organization_id, name, gstin, bank meta, `subscription_payer` (`brand`\|`entity`) |
| `campuses` | organization_id, **operating_entity_id**, … |
| `users` | email nullable, phone unique nullable |
| `organization_subscription_events` | append-only; optional operating_entity_id |
| `programme_templates` / `programmes` | lock_level; linked overrides |
| `enrolments` | multi-enrolment (preschool + daycare + enrichment) |
| `attendance_events` / `attendance_days` | event log source of truth; derived days |
| `ledger_entries` / `receipts` | **operating_entity_id**; FY numbering per entity |
| `royalty_invoices` | v2 — franchisor → franchisee; separate from child receipts |

---

## 4. Product tiers and sell features

### 4.1 Tiers

| Tier | Features |
|------|----------|
| **MVP** | Tenancy + operating entity, programmes/batches, guardians/pickups, QR In/Out, fee ledger + receipts, notices, guardian **web** portal + email |
| **v2** | Expo guardian + staff apps, daily reports + photos (consent), safety suite, enquiry funnel + Autom8 WhatsApp, royalty + brand-lock + lead routing |
| **v3** | Dashboards (owned + franchisor), curriculum library, transport, observations, Razorpay, AI drafting (**human review — never auto-send about a child**) |

### 4.2 Sell features

| Feature | Tier |
|---------|------|
| Daily report (meals/nap/toileting/mood/activities; photos with consent; teacher quick-entry; push → WhatsApp) | v2 |
| Safety (pickup QR+OTP, allergy on scan, medication log, incident ack, ratios, emergency broadcast) | v2 |
| Enquiry → admission via Autom8 (stages, waitlist, conversion) | v2 |
| Indian fees (reminders, defaulters, late fees, deposits, refunds, concessions, UPI on receipts, kit charges) | MVP + v2 polish |
| Development observations (milestone tags; light termly summary — not a gradebook) | v3 |
| Transport, menu planner, document collection (no Aadhaar) | v3 |
| Staff QR attendance, leave, room/shift, visiting instructors | MVP light + v2 app |

### 4.3 Visibility

| Who | Sees |
|-----|------|
| Franchisor admin | Aggregates; child PII only if toggle on |
| Franchisee owner | Own entity only |
| Owned-chain owner | Everything under brand |
| Regional / area manager | Assigned entities/campuses; read-heavy |

---

## 5. Roles

| Role | Scope |
|------|-------|
| Platform super admin | Global |
| Franchisor admin | Brand |
| Franchisee owner | Operating entity |
| Chain owner (owned) | Organization (= one entity) |
| Regional / area manager | Assigned set |
| Campus head / caregiver / visiting instructor / accounts | Campus or entity |
| Guardian | Own children |

---

## 6. Phased implementation

**API-first (Phases 3–5):** `/api/v1/...` beside Livewire.

### Phase 1 — Tenancy, operating entity, super admin *(in progress)*

- `operating_entities`; campus `operating_entity_id`; onboard auto-creates one entity.  
- Franchisor/franchisee/regional role stubs + isolation tests.  
- `app_branding`, slug, plans, `SubscriptionGateway`, subscription events.  
- Nullable email + unique phone; host scaffolding; audited platform campus open.  
- `InOrganization`; org-scoped bindings follow-up.

### Phase 2 — Remove + migration baseline

- Delete REMOVE modules; preschool demo seeder; rename `schools` → `campuses`.

### Phase 3 — Core domain

- Programmes/batches/enrolments/rooms/guardians/pickups; consent; incident language.

### Phase 4 — Attendance event log

- See QR plan; allergy flags for scan UI.

### Phase 5 — Fees / ledger (entity-keyed)

- Ledger + receipts per operating entity; UPI on receipts; Tally/CSV; no full accounting.

### Phase 6 — Guardian Expo app

- Pilot Vidhya Sadhan; Tamil/Hindi strings structured.

### Phase 7 — Staff Expo app + scanner

- `/api/scanner/v1` client; SQLite offline queue.

### Phase 8 — Dashboards

- Owned-chain + franchisor views.

### Later (v2–v3)

Royalty, brand-lock UI, lead routing, daily reports, safety, enquiry funnel, transport, observations, Razorpay, AI drafting.

---

## 7. Decisions

Legal/CA still required for GST, DPDP retention, franchisor child PII, royalty GST.

| # | Decision |
|---|----------|
| 1–5 | Hosts, campuses rename, single DB, audited platform open-campus |
| 5b | **Operating entity in Phase 1**; owned = one auto entity; franchise = per franchisee; mixed OK |
| 6 | Linked templates + lock_level (not one-time clone) |
| 7–11 | Daycare/enrichment OK; age groups; room hard-block; multi in/out; visiting instructors |
| 12–20 | Fee rules; **GSTIN on entity**; FY Apr–Mar; UPI on receipts MVP; Razorpay v3 |
| 20b | Franchise fees within brand band |
| 21–23 | Autom8 channel matrix; consent; no Aadhaar; retention from legal |
| M1–M5 | Expo; branding; email invite; scanner in staff app; user-bound devices |
| F1 | Both brand-pays and entity-pays |
| F2 | Franchisor child PII aggregates-only unless toggle (**legal**) |
| F3 | Royalty on collected; %, fixed, tiered (v2); CA on GST |
| F4 | Per-franchisee WABA allowed |
| F5–F6 | Fee band; no inter-franchisee transfers in v1 |
| F7 | English first; Tamil + Hindi structured |
| 24–25 | Rebase migrations; portal+email for pilot day one |
| 26 | **Pilot = Vidhya Sadhan owned single centre.** Owned path first; entity layer day one; apps before multi-campus dashboards |

---

## 8. Mobile + channel rule

Expo guardian (Phase 6) and staff+scanner (Phase 7). No Vite PWA. Offline SQLite + `client_event_id`.

| Event | Has app | No app / push fails* |
|-------|---------|----------------------|
| Check-in / check-out | Push | WhatsApp |
| Daily report, announcements | Push | WhatsApp |
| Fee / payment / extended hours | Push **and** WhatsApp | WhatsApp |
| Late pickup, incident | Push **and** WhatsApp | WhatsApp |
| Marketing | WhatsApp opt-in only | WhatsApp only |

\*Token missing, rejected, or no delivery/open within window (default 15 min). Safety/money cannot be fully disabled.

---

## 9. Settled assumptions

- Org → operating entity → campus; INR/paise.  
- No student login, payroll, full accounting, open chat, LMS, marketplace.  
- Incident/observation language only.  
- Hard fork; Vidhya Sadhan on owned-chain path.

---

## 10. Phase 1 status

**Shipped:** org slug / branding / plans / gateway / subscription events / flexible user ids / host scaffolding / platform campus audit / `InOrganization` / **`operating_entities` + campus FK + onboard auto-create** / franchise isolation test stubs / `Phase1SaaSHardeningTest`.

**Next:** Sail migrate + test; org-scoped route bindings; branding edit UI; franchisor/franchisee role permissions.
