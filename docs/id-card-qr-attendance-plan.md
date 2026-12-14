# ID card + QR attendance — Phase 0 plan

**Status:** Phase 0 **approved** (2026-12-14). **Phases 1–4** done: credentials, print, program attendance, `/api/scanner/v1` + device registration + offline sync.  
**Follow-ons** (birthday, pickup verification, staff **PWA** scanner, settings) are tracked as **Phases E–F** in [`bodhini-scope-gap-and-phases.md`](bodhini-scope-gap-and-phases.md) — not as a continuation of this QR-only sequence. Expo staff app deferred unless reinstated.  
**Product:** Bodhini (Laravel 13, Livewire 4, MySQL) — Indian preschool + daycare + enrichment.  
**Depends on:** [`preschool-fork-plan.md`](preschool-fork-plan.md). Autom8 events later only.  
**Pilot note:** Phase 1–2 tables use `school_id` (+ `organization_id`) until the fork renames `schools` → `campuses`; then rename FKs to `campus_id`.

### Settled vs fork plan

| Topic | Decision |
|-------|----------|
| **FK naming** | Use **`campus_id`** (after `schools` → `campuses` rebase) and **`operating_entity_id`** on money/credential-adjacent rows. Do not create QR tables with `school_id`. |
| **Franchise isolation** | Scanner/device tokens scoped so franchisee A cannot resolve franchisee B credentials or events. |
| **Attendance model** | `attendance_events` = source of truth; `attendance_days` = derived projection (visit pairs). No separate primary `attendance_visits` write model. |
| **Programme scope** | **Every attendance stream is a Programme**, including preschool (`ProgramType::Core`). Names are configurable. Institutes without preschool simply omit Core programmes. Same-day preschool + enrichment ⇒ **two** `attendance_days` rows (`programme_scope_key` = `program:{id}`). |
| **Scan programme resolve** | **Schedule window → single active participation → refuse with candidates** (staff pick once). No campus-wide mode switch; no silent default to preschool. |
| **Credential subject** | Bind card to **`student_record`** (campus child); resolve **programme participation** at scan time. `HoursStayedReader` is keyed by participation / `program_id`. |
| **Multiple pairs** | Required (`allow_multiple_pairs`). |
| **Scanner / mobile** | Phase 4 = secured `/api/scanner/v1` + device registration + offline-sync only. Client = Expo staff app (fork Phase 7). No Vite PWA. User-bound device tokens. Show **allergy / medical alerts** on successful resolve (safety suite). |
| **Digital ID** | Guardian/pickup QR can live in the mobile app; credential lifecycle already supports rotate/revoke. |
| **Consent / DPDP** | Parental consent before photo/health on cards; legal review (fork Q22/Q23). |

---

## Executive snapshot

| Area | Today | Needed |
|------|-------|--------|
| People | `StudentRecord` → `User`; guardians via `ParentRecord` ↔ child **users**; staff via `StaffProfile` / `TeacherRecord` | Opaque credentials for child, staff, optional guardian/pickup; authorised pickup table does not exist |
| Attendance | One categorical status per day/lesson (`AttendanceRecord`) | Append-only scan/manual **events** + derived daily/session attendance; check-in/out with hours |
| Programmes | `Program` + free-text `ProgramParticipation.schedule`; `Facility` bookings | Batches/sessions so enrichment scans resolve to the right programme |
| Fees | Invoice/payment/ledger; **no** attendance → billing link | Fee engine reads hours stayed from visit pairs |
| Print / QR | Dompdf via `PrintService`; Jetstream photos; **no QR library** | CR80 PDF + QR; Unicode fonts for Indian names |
| Scanner | Staff Livewire register only; Jetstream API off | Staff app (Expo) + device registration API; offline SQLite queue; optional thin web stopgap |
| Events | No attendance domain events / outbox | Emit checked_in/out etc. through notification/outbox interface |

---

## 1. Current model and what must change

### 1.1 People

| Entity | Current | Change |
|--------|---------|--------|
| **Child** | `StudentRecord` (enrollment at campus) + `User` (name, photo, phone). Photo = Jetstream `profile_photo_path`. | Card subject = enrollment (or child identity once preschool multi-enrolment lands). Prefer credential on **person-at-campus** (`student_record_id` / staff profile), not raw user, so org/campus scope is explicit. |
| **Guardian** | `ParentRecord` + pivot `parent_record_user` to child **users**. No fee-payer / pickup flags. | Optional guardian QR for pickup verification. Need `authorised_pickups` (planned in preschool fork) before pickup-block mode is meaningful. |
| **Staff / teacher / instructor** | `StaffProfile` (`staff_number`, job title, campus); thin `TeacherRecord`. | Staff credentials on `staff_profile_id` (or user+campus membership). Visiting instructors = staff profiles with limited role. |
| **Health on card** | `StudentHealthRecord.blood_group` etc. | Card template flag default **off**; never encode health in QR. |

### 1.2 Attendance today

- **Write:** [`app/Actions/Attendance/RecordAttendance.php`](../app/Actions/Attendance/RecordAttendance.php) upserts one `AttendanceRecord` per `(student_record_id, attended_on, register_key)` and writes `AttendanceChange` on correction.
- **Kinds:** `daily` | `period` (lesson / course offering).
- **Statuses:** present, absent, late, excused, left_early, remote, school_activity, not_recorded.
- **Source:** string default `'teacher'` — useful precedent for distinguishing `qr` vs `manual`.
- **Portal:** aggregates only ([`PortalAttendanceController`](../app/Http/Controllers/PortalAttendanceController.php)).
- **Feature:** `Feature::Attendance`.

**Must change:** keep categorical daily register for Present/Absent schools, but add a **visit/event layer** for In/Out and for hours-based billing. Lesson-tied `register_key` / course offerings should not be the long-term enrichment model (preschool fork replaces that with batches).

### 1.3 Programme / batch / room

| Piece | Fit |
|-------|-----|
| `Program` / `ProgramParticipation` | Closest to enrichment; needs real **batches + schedule slots**, not free-text schedule. |
| `Facility` / `FacilityBooking` | Room inventory + overlap detection — adapt for session rooms. |
| `AcademicCycleSection.room` | String only; prefer `facilities` FK for conflict-aware scanning. |

**Scan resolution** uses active `ProgramParticipation` rows plus minimal `program_sessions` (weekday + start/end time). Device explicit “mode” is not required for dual records. Full batch marketplace remains a later fork phase.

### 1.4 Fees and hours

Nothing under finance reads attendance. Extended-hours and daycare hourly pricing (preschool plan) must call a dedicated interface, e.g.:

```php
HoursStayed::forEnrolment(Enrolment|StudentRecord $enrolment, CarbonInterface $day): MinutesSummary
// open_pairs, closed_pairs, total_minutes, last_check_in_at, last_check_out_at
```

Implemented from **closed in→out pairs** on the event log (see §3). Present/Absent mode returns scheduled minutes only (or null → fee engine uses schedule).

---

## 2. Proposed schema

All tenant tables include `organization_id` + `campus_id` and use global scopes. Credentials never store PII in the token.

### 2.1 Credentials / cards

```text
id_credentials
  id
  organization_id, campus_id
  subject_type          -- student_record | staff_profile | authorised_pickup | guardian
  subject_id            -- for children: student_record_id (enrolment resolved at scan)
  public_token          -- high-entropy; ONLY value in QR (never store plaintext long-term)
  token_hash            -- sha256(public_token)
  status                -- pending | active | replaced | deactivated
  card_number           -- human printable serial (org-scoped), NOT the QR payload
  issued_at, activated_at, replaced_at, deactivated_at
  replaced_by_id
  issued_by, deactivated_by
  replacement_reason
  photo_snapshot_path
  meta JSON
  timestamps

id_credential_events
  id, credential_id, organization_id, campus_id
  action, actor_id, reason, created_at, context JSON

id_card_templates
  id, organization_id, school_id nullable   -- school override; null = org default
  design_key                -- one of 12 packed designs (see §4.2)
  orientation               -- landscape | portrait
  name
  is_default
  colours JSON              -- school overrides: primary, secondary, accent, text, background
  show_blood_group          -- default false
  show_admission_number, show_role_or_programme, …

id_card_print_jobs
  id, organization_id, school_id, requested_by, filter JSON, template_id, status, file_path
```

**Design pack (settled 2026-12-14):** **6 landscape + 6 portrait** fixed layouts (12 total). Schools pick a design and **override colours** (primary / secondary / accent / text / background). Logo comes from the school logo field. No free-form card designer in v1.

**Token strategy (recommended):**

1. Generate `random_bytes(32)` → `base64url` (~43 chars) as `public_token`.  
2. Store **only** `hash('sha256', $public_token)` in DB for lookup (like API tokens); keep plaintext solely for the QR at issue time and never log it.  
3. Optional QR content: `https://{app}/c/{token}` so phone cameras open a public landing page. Landing resolves hash → shows **campus name + campus phone only** when token active; otherwise generic “Invalid card”. Never name/photo of the person on the public page.  
4. Scanner app uses authenticated API with the raw token (or path segment); server scopes to device’s campus/org.

**Reissue:** create new credential, mark old `replaced`, set `replaced_by_id`, append lifecycle event; old hash stops resolving for attendance immediately. Optional org setting: create ad hoc fee ledger charge on replace.

### 2.2 Attendance settings

```text
attendance_settings
  organization_id, campus_id nullable
  programme_id nullable
  mode                           -- present_absent | in_out
  absent_cutoff_time
  late_after_time nullable
  allow_multiple_pairs           -- default true (settled)
  debounce_seconds
  pickup_verification            -- off | warn | block
  offline_max_skew_minutes
  require_in_out_for_hourly_fees
```

**Config guard:** saving Present/Absent for a programme (or campus default covering daycare) that has hourly/extended-hours fee rules → validation error or blocking warning (product choice in open questions).

### 2.3 Append-only attendance events vs derived day state

```text
attendance_events          -- SOURCE OF TRUTH (fork Phase 4 + QR Phase 3)
  id, organization_id, campus_id
  subject_type, subject_id   -- student_record / staff_profile
  enrolment_id nullable      -- resolved at scan from schedule/device mode
  batch_id / programme_id nullable
  credential_id nullable
  scanner_device_id nullable
  event_type                 -- check_in | check_out | mark_present | mark_absent | mark_late | void
  source                     -- qr | manual | system_cutoff | offline_sync
  recorded_at, received_at
  actor_id, reason nullable
  client_event_id            -- device UUID; UNIQUE(organization_id, client_event_id)
  meta JSON
  created_at
  INDEX(campus_id, subject_id, recorded_at)

attendance_days              -- DERIVED projection (= “visits” rebuildable from events)
  id, organization_id, campus_id
  subject_type, subject_id
  enrolment_id / programme_id / batch_id nullable
  attended_on
  mode_snapshot, status
  first_in_at, last_out_at, total_minutes
  open_check_in_at nullable
  derived_from_event_id
  UNIQUE(campus_id, subject_id, attended_on, programme_scope_key)
```

Legacy `attendance_records` retired or fed from derivation during cutover — not a second write path.

### 2.4 Scanner devices and offline sync

```text
scanner_devices
  id, organization_id, campus_id
  name, device_uuid
  user_id                    -- staff who registered / owns this device session
  api_token_hash             -- user-bound device token; revocable (not PAT reuse)
  status, last_seen_at, registered_by
  default_mode, default_programme_id / batch_id nullable
  platform nullable          -- ios | android | web_stopgap
  app_version nullable

offline_scan_batches
  id, scanner_device_id, uploaded_at, event_count, status
```

**API:** `/api/scanner/v1/...` is the contract for the Expo staff app (and optional thin web stopgap). Offline queue uses `client_event_id` idempotency (already designed). Client stores pending scans in SQLite and shows a pending-count. Photos on scan UI: do not write to device gallery; wipe cache on logout.

---

## 3. Scan → attendance derivation (edge cases)

### 3.1 Engine (plain PHP, deterministic)

```text
AttendanceEngine
  apply(AttendanceEvent $event): AttendanceDay
  recompute(DayKey $key): AttendanceDay
  hoursStayed(DayKey $key): MinutesSummary   // fee interface
```

**Resolution pipeline for QR scan:**

1. Authenticate scanner device → org + campus.  
2. Hash token → `id_credentials` where status=`active` and `organization_id` (+ campus match or org-wide staff rule).  
3. Wrong campus → red error, no PII from other campuses.  
4. Inactive/replaced → red error (“Card inactive”).  
5. Debounce: same subject + same event_type within `debounce_seconds` → ignore with “Already scanned”.  
6. Resolve programme: schedule window at `recorded_at` among active participations → else exactly one active participation → else **refuse** and return candidate programmes for an explicit pick on that scan.  
7. Append `attendance_events` with `program_id` + `programme_scope_key`; recompute that scope’s `attendance_days`; emit domain event.

### 3.2 Mode rules

**Present/Absent**

| Scan | Effect |
|------|--------|
| First valid scan of day | `mark_present` (or late if after `late_after_time`) |
| Further scans | Debounced / “already present” |
| Cutoff job | Subjects with no event → `mark_absent` (`source=system_cutoff`) |
| Hours for fees | Scheduled hours only |

**In/Out**

| Sequence | Effect |
|----------|--------|
| In (no open pair) | Open pair; day status present/partial |
| Out (open pair) | Close pair; add minutes |
| In while open (double in) | Auto-close previous at new in time **or** void-orphan + warn (configurable); default: **treat as check-out of previous + check-in** with `meta.auto_closed=true` and staff-visible warning on device |
| Out with no open in | Record `check_out` orphan; do not invent in; flag `needs_review`; optional soft check-in at campus open time **off by default** |
| Multiple pairs | Allowed when `allow_multiple_pairs` |
| Still open at midnight / campus close job | Auto check-out at configured close time or leave open until next day with “still on premises” report |

### 3.3 Offline reconciliation

| Rule | Behaviour |
|------|-----------|
| Ordering | Apply by `recorded_at` ascending, then `client_event_id` |
| Clock skew | If `|recorded_at - received_at| > offline_max_skew_minutes` → accept but flag `clock_skew`; or reject (org setting) |
| Duplicate `client_event_id` | Return original result |
| Conflict with later server-side manual mark | Events remain append-only; recompute from full log; manual `void` can cancel a bad scan |
| Never drop | Device keeps queue until 2xx; show pending count |

### 3.4 Fee engine interface

```php
interface HoursStayedReader
{
    /** @return array{total_minutes: int, pairs: list<array{in: string, out: string|null}>, incomplete: bool} */
    public function forEnrolment(
        int $organizationId,
        int $campusId,
        int $enrolmentId,
        CarbonInterface $day,
    ): array;
}
```

Enrolment is the fee key; credential resolves to `student_record`, then to the active enrolment for that scan context.

- In/Out + closed pairs → `total_minutes`.  
- Open pair at query time → `incomplete: true`; extended-hours charge waits for checkout or close job.  
- Present/Absent → return scheduled minutes from enrolment/batch schedule, `source: schedule`.  
- Extended-hours: `max(0, last_out - scheduled_end - grace)` using same day key.

### 3.5 Enrichment same day

Separate `attendance_days` rows (and event `programme_scope_key`) for Core (preschool) vs enrichment programmes. Staff UI: **Preschool attendance** (Core types) and **Programmes attendance** (non-Core). Scanner must not merge them into one daily present mark.

---

## 4. Print pipeline and library choices

### 4.1 Recommendation

| Concern | Choice | Why |
|---------|--------|-----|
| **QR** | Add **`endroid/qr-code`** (^5/6, PHP 8.4-friendly) | Pure PHP, no Node; PNG/SVG; well maintained; easy to embed in Dompdf as data-URI PNG. Alternative `chillerlan/php-qrcode` is also fine; Endroid is the more common Laravel choice. |
| **PDF** | Keep **`barryvdh/laravel-dompdf`** + existing [`PrintService`](../app/Services/Print/PrintService.php) for v1 | Already in the stack; CR80 single cards and A4 sheets are HTML/CSS feasible. |
| **Unicode names (Hindi/Tamil)** | Dompdf needs **explicit Unicode TTF** (e.g. Noto Sans Devanagari + Noto Sans Tamil) registered in Dompdf options; subset fonts to keep PDF size down | Dompdf does **not** magically render Indic scripts with DejaVu alone. **Must test** with sample names before calling Phase 2 done. If Dompdf fails complex conjuncts, escalate to **Browsershot/Chromium** (heavier ops) or vendor PDF — tell you before adding that dependency. |
| **Browser print** | `PrintService::page()` for staff preview | Aligns with current print philosophy. |
| **PVC vendor export** | PDF of CR80 fronts (bleed) + CSV of card_number/token URL for vendor systems that re-encode QR | Documented export profile. |

**Dependency note:** QR uses existing `bacon/bacon-qr-code` (SVG). No `endroid/qr-code`. Dompdf CR80 custom paper works; Indic glyph fidelity needs Noto TTFs in `storage/app/fonts` (see README there). PDF generation with Tamil sample names is covered by `IdCardPrintTest`.

### 4.2 Layouts and colour themes

- **CR80:** 85.6 × 54 mm content; bleed ~2–3 mm; crop marks on sheet layout.  
- **Orientations:** 6 **landscape** designs + 6 **portrait** designs (12 packed `design_key` values).  
- **Colours:** each school template stores overrides for primary, secondary, accent, text, and background; defaults ship with each design.  
- **Logo:** school logo field (existing); missing logo → template placeholder / warn on print.  
- **A4 sheet:** e.g. 8–10 cards with gutters.  
- **Bulk filters:** campus, age group/class, batch, selected credential ids; skip / warn missing photos (“missing photo” queue).  
- Front: logo, photo, name, programme or role, QR. Back: campus phone, emergency instructions, org policy text — **no** health by default.

### 4.3 Photo pipeline

Reuse Jetstream upload disk; add crop UI (Livewire + JS cropper already common). Store optional `photo_snapshot_path` at print time so reprints match what was issued.

---

## 5. Security and privacy

| Topic | Design |
|-------|--------|
| **Token** | Opaque, unguessable; hashed at rest; never sequential admission_number in QR |
| **Public landing** | Campus name + phone only; no auth bypass into PII |
| **Scan API** | Device token + rate limit + org/campus scope; response may include photo+name **only** for resolved subject on **that** campus after successful auth |
| **Cross-tenant** | Tests: org A device cannot resolve org B token; wrong-campus token fails closed |
| **Photos** | Private disk or signed URLs for scanner; not on public card landing page |
| **Card face** | Minimal PII; blood group opt-in; QR carries no PII |
| **Logs** | Log credential id / card_number, not raw token; avoid child full name in info logs where possible |
| **Permissions** | Separate: `issue id cards`, `print id cards`, `scan attendance`, `manage attendance settings`, `view attendance reports` |
| **Audit** | Lifecycle + every manual mark + voids via `id_credential_events` / `attendance_events` + existing `AuditEvent` where sensitive |
| **DPDP (flag for legal)** | Children’s data; parental consent for photos on cards; retention of scan events; cross-border storage of photos; purpose limitation (attendance vs marketing); right to erasure vs append-only ledger tension — **legal review required before production** |

---

## 6. Phases, risks, open questions

### 6.1 Implementation phases (approved build order)

| Phase | Scope | Ship criteria |
|-------|--------|----------------|
| **1** | Credentials: issue/replace/deactivate for child + staff, hashed tokens, audit, permissions, QR render for issue preview | Isolation + lifecycle tests |
| **2** | 6 landscape + 6 portrait templates, colour overrides, Dompdf CR80 + A4, logo, photo, QR on card, missing-photo list | Print fixtures; Unicode sample PDF reviewed |
| **3** | Settings, `attendance_events`, In/Out derivation, manual marks, fee `HoursStayedReader` | Deterministic engine tests |
| **4** | Secured **`/api/scanner/v1`** + device registration + offline-sync | Isolation + idempotency tests |
| **5** | Birthday reminders (school); then guardian/pickup credentials as needed | Reminder job + notice/email |
| **6** | Expo staff app scanner (fork Phase 7); domain events / reports | Camera scan → API |

**Scanner client** = Expo staff app (fork Phase 7). Phase 4 is API-only until the app lands.

### 6.2 Risks

| Risk | Mitigation |
|------|------------|
| Migrations before `campuses` rename | Block QR Phase 1 until fork baseline uses `campus_id` |
| Enrichment schedule not ready | Gate enrichment mode until programme batches exist |
| Dompdf Indic rendering | Font test early; escalate renderer if needed |
| Double-in / orphan-out | needs_review; fee ignores incomplete pairs |
| Offline clock skew | Limits + anomaly report |
| Token leakage | Hash at rest; no tokens in logs |
| Parallel old `AttendanceRecord` | Cutover from event log only |

### 6.3 Remaining open questions (QR-specific)

**Settled (including former Q8 / Q13):** child credential → `student_record` + enrolment at scan; multiple pairs; instructors have logins; consent/DPDP legal track; `campus_id` naming; **device tokens = user-bound custom device table (not PAT reuse)**; **scanner client = staff Expo app (fork Phase 7), not a Vite PWA**; Phase 4 = API + registration + offline-sync only. First Bodhini pilot = Vidhya Sadhan (single centre).

**Defaults adopted (2026-12-14):**

1. **Org-wide staff cards:** campus-only for v1 (credential scoped to issuing school).  
2. **Double-in:** auto close previous open pair and open a new one; log `needs_review` if within debounce.  
3. **Orphan check-out:** accept with `needs_review`.  
4. **Present/Absent + hourly fee:** allow config; hourly fees use schedule minutes only unless In/Out is on.  
5. **Pickup verification v1:** warn-only until `authorised_pickups` ships.  
6. **Public QR URL:** `{APP_URL}/c/{token}` (works with `bodhini.co.in` now).  
7. **Replacement fee:** default **off**.  
8. **Auto checkout at campus close:** deferred; manual/orphan-review until daycare billing needs it.  
9. **Retention:** await legal (fork Q23); keep append-only events for now.

### 6.4 Assumptions

- Hashed opaque tokens; campus-only public landing.  
- Event log + derived days; enrolment-keyed hours.  
- In/Out when hourly/extended-hours rules apply.  
- `endroid/qr-code` + Dompdf; Chromium only if fonts fail.  
- Events to Notifier only (Bodhini chooses push vs WhatsApp — see fork §7).  
- Manual marking always available.  
- Scanner product client = Expo staff app; Phase 4 is API-only.  
- Isolation / sequence / offline / fee-hours tests first.

---

## 7. Stop / go

**Approved to implement** (2026-12-14): defaults above; `school_id` until campuses rename; 6+6 templates with colour overrides; build order §6.1.

**Dependency:** prefer `bacon/bacon-qr-code` (already in lockfile via Fortify) for Phase 1 QR PNGs; add `endroid/qr-code` only if bacon proves awkward for Dompdf embeds.
