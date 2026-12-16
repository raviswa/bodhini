# Bodhini ⇄ Autom8 WhatsApp integration plan (Phase 0)

**Status:** **Approved** (2026-12-14). Autom8 bridge Phases 1–7 may proceed against [`docs/bodhini-integration-contract.md`](bodhini-integration-contract.md) and [`docs/contracts/bodhini/v1/`](contracts/bodhini/v1/).

**Contract source:** Copied from Autom8 repo (`autom8-main`) on 2026-12-14, including OpenAPI and shared fixtures for contract tests.

**Parallel work (approved separately):** Phase **G** (admissions CRM stub extended with enquiries + Autom8 `lead.captured` hook) and Phase **H** (parent `/api/v1` + PWA) proceed in Bodhini without sending WhatsApp or calling Autom8 in production until the bridge is built.

---

## 1. Current Bodhini domain audit (relevant to Autom8)

### 1.1 Tenancy and campuses

| Concept | Today in code | Autom8 brief mapping |
|--------|----------------|----------------------|
| Organization (academy / chain) | `organizations` | One Autom8 **workspace** per organization |
| Campus | `schools` (+ `organization_id`) | Channel `campus_key` = campus ULID or `'org'` for org-default sender |
| Operating entity | `operating_entities` | Billing / GST context on ledger rows; not a separate Autom8 workspace |

**Sender resolution (planned):** For outbound events and lookups, resolve `TenantWhatsappChannel` where `organization_id` matches and `campus_key` matches the event’s campus; if none, use row with `campus_key = 'org'`.

### 1.2 Guardians, children, programme types

| Area | Implementation |
|------|----------------|
| Guardian identity | `users` with role `parent`, `parent_records`, pivot `parent_record_user` → learner `users` |
| Relationship / fee payer | Pivot: `relationship`, `is_fee_payer` |
| Consent (utility features) | Pivot: `consent_photo_on_id_at`, `consent_health_share_at` (+ `by` FKs). **No marketing opt-in column yet** — required before marketing module (Phase 6). |
| Child enrolment | `student_records` per campus (`school_id`) |
| Programme types | `ProgramType`: preschool, daycare, enrichment, tuition |
| Multi-programme | `program_participations` per enrolment |

**Lookup API (Autom8 → Bodhini):** Resolve guardian by E.164 on `users.phone` (parent account). Return linked children **scoped to the channel’s organization** (and campus when channel is campus-bound): minimal fields — display name, programme type slugs, enrolment ids internal to Bodhini only in responses to Autom8 if contract allows; otherwise opaque ULIDs.

### 1.3 Fees (outbound event sources)

| Event (contract) | Origin in Bodhini |
|------------------|-----------------|
| `fee_due_reminder` | `student_fee_payment_schedules` due dates; optional batch job `programme-fees:remind-due` (new) reading schedules + `StudentFeeBalance` |
| `fee_receipt_issued` | `RecordStudentFeePayment` → `StudentFeeReceipt` created |
| `extended_hours_charged` | Future attendance billing hook (not built); defer or post ledger charge action |
| Absent / attendance | See §1.4 |

Ledger: append-only `student_fee_ledger_entries`; balances via `StudentFeeBalance::owedPaise()`. No payment gateway — reminders are informational.

### 1.4 Attendance (outbound event sources)

| Event | Origin |
|-------|--------|
| `attendance_checked_in` / `attendance_checked_out` | `AttendanceEvent` created from `ProcessScannerScan` (and staff QR register) |
| `student_absent_alert` | Scheduled job comparing expected session vs no check-in (not built — needs programme session calendar) |

Source of truth: `attendance_events` (append-only). Programme scope via `program_id`, `programme_scope_key`.

### 1.5 Admissions and CRM (Autom8 inbound)

| Today | Phase G (in progress) |
|-------|------------------------|
| Waitlist only (`admission_waitlist_entries`) | `admission_enquiries` funnel + sources; webhook handler stub `RecordAutom8AdmissionLead` |

**Webhook `lead.captured`:** Create or update `AdmissionEnquiry` with `source = autom8`, `external_lead_id` from payload (exact field name from contract). Staff confirm in CRM — bot never writes attendance or enrolment directly.

### 1.6 Announcements / tours

| Event | Origin |
|-------|--------|
| `announcement_broadcast` | New staff UI + outbox (chunked recipients) — not built |
| `tour_confirmation` | `AdmissionEnquiry` status `visit_scheduled` / admissions actions — partial via Phase G |

### 1.7 Parent channel (Phase H + WhatsApp menu slice)

`/api/v1` + parent PWA at `/v1/app`: OTP login, Sanctum token, children/fees/attendance/receipts/calendar. **Not** the Autom8 lookup API (that is server-to-server signed Autom8 → Bodhini).

**WhatsApp “Hi” menu (Autom8-owned UX):** Bodhini guardian lookup returns `programme_types` and `menu_capabilities` per child (shared with Parent PWA via `ParentMenuCapabilities`). Sensitive reads stay behind step-up verification. Receipt PDFs and child-edit forms use short-lived signed deep links under `/v1/links/...`. Parent `/api/v1` + `/v1/app` now cover dues/pay (Razorpay stub), receipts, leave, FAQ, talk-to-school, tour, announcements, health, pickups (when verification on), referrals, and edit-contact flows. Staff tools cover guardian leave inbox, WhatsApp handoffs, campus FAQ KB sync, tour confirmation outbox, notice WhatsApp broadcast, and admission-time parent provisioning.

---

## 2. Proposed schema: `tenant_whatsapp_channels`

ULID `uuid` as public webhook path segment (`/webhooks/autom8/channels/{uuid}`). Internal `id` remains bigint PK.

```text
tenant_whatsapp_channels
  id                          bigint PK
  uuid                        char(26) unique  -- public webhook id
  organization_id             FK organizations
  school_id                   FK schools nullable  -- null when campus_key = 'org'
  campus_key                  string  -- 'org' or campus stable key (ULID recommended on migrate J)
  autom8_workspace_id         string nullable
  autom8_channel_id           string nullable
  api_key_ciphertext          text nullable      -- Laravel encrypted cast
  api_key_prefix              string nullable    -- display / rotation hints
  webhook_secret_primary      text encrypted
  webhook_secret_secondary    text encrypted nullable
  webhook_secret_primary_version  smallint
  webhook_secret_secondary_version smallint nullable
  waba_id                     string nullable
  phone_number_id             string nullable
  display_phone_number        string nullable
  meta_pin_ciphertext         text nullable
  status                      string  -- not_connected | pending | connected | restricted | disconnected
  quality_rating              string nullable  -- from Autom8/Meta
  messaging_limit_tier        string nullable  -- never hard-code; mirror Autom8
  messaging_limit_snapshot    json nullable
  template_statuses           json nullable    -- per language/slug from webhooks
  enabled_workflows           json nullable    -- fee_due, attendance_in, etc.
  marketing_module_enabled    boolean default false
  marketing_broadcasts_enabled boolean default false
  utility_templates_enabled   boolean default false
  connected_at                timestamp nullable
  disconnected_at             timestamp nullable
  last_usage_synced_at        timestamp nullable
  created_at / updated_at

  UNIQUE (organization_id, campus_key)
  INDEX (organization_id)
  INDEX (uuid)
```

**Supporting tables (post-approval):**

- `autom8_connect_sessions` — state nonce, admin_user_id, organization_id, campus_key, expires_at, claimed_at, autom8_session_id
- `autom8_outbox_events` — idempotency_key, channel_id, event_type, payload json, status, attempts, last_error
- `autom8_webhook_events` — event_id dedupe, channel_id, type, payload, processed_at
- `whatsapp_template_bindings` — channel_id, system_slug, template_id, language, status, category, variables_schema_version
- `guardian_marketing_consents` — guardian user_id, organization_id, opted_in_at, source, wording_version; chain-wide opt-out timestamp
- `marketing_launch_audits` — who launched console, audience id, size, broadcast id (no message body)
- `parent_lookup_audit_logs` — Autom8 request id, phone hash, fields disclosed, verification_level

---

## 3. Outbound bridge (design)

```text
Domain action / job
    → Autom8Outbox (DB row, same transaction when possible)
    → Queue job Autom8DeliverOutboxEvent
    → Autom8Client::postEvent(channel api key, Idempotency-Key)
    → 202 + autom8 event id stored
```

**Consent gate:** Before enqueue, check utility vs marketing category (after template resolution). Marketing requires `guardian_marketing_consents`. Opt-out on any STOP webhook sets chain-wide block for that sender phone.

**Slug registry (Bodhini-owned):** Document in contract appendix — e.g. `fee_due_reminder` variables: `child_name`, `invoice_label`, `amount_inr`, `due_date`, `pay_instructions`. At send time: if bound approved utility template exists use it; else default pack; on mismatch/pause/reclassify → default utility + admin warning (Phase 3 amendment).

---

## 4. Inbound webhooks (design)

Route: `POST /api/webhooks/autom8/channels/{uuid}` (CSRF excluded).

1. Load channel by `uuid`; verify `X-Autom8-Timestamp` (±5 min), `X-Autom8-Event-Id` (dedupe), `X-Autom8-Signature` HMAC over `{timestamp}.{raw_body}` with primary or secondary secret.
2. Return 200 quickly; dispatch job.
3. Handlers tenant-scope every id in payload against `channel.organization_id` (+ campus when bound).

**Handlers:** `channel.status_updated`, `message.status`, `lead.captured`, `leave.requested`, `consent.opt_in` / `opt_out`, `handoff.requested`, template status/category changes, broadcast progress/complete (per contract names).

---

## 5. Partner connect + marketing console launch

Same security pattern:

1. Bodhini creates pending session (10 min TTL, state nonce, admin id).
2. `POST /v1/partner/connect-sessions` (signed partner request, Ed25519, `kid`, timestamp, body digest).
3. Autom8 returns single-use `connect_url` (opaque code only).
4. On completion webhook/callback: only `state`, `workspace_id`, `channel_id`.
5. Bodhini `POST .../claim` once with session auth → encrypted API key + webhook secrets.

**Marketing module:** `POST /v1/partner/marketing-sessions` (contract §6.9). Open `marketing_url` in a **new tab** (desktop only). **No iframe** in v1 — Autom8 hosts `https://app.autom8.works/m/{opaque}` with its own session cookie.

---

## 6. Lookup API (Autom8 → Bodhini, synchronous)

Signed partner requests (not channel API key). Endpoints per brief:

- Guardian by phone → children + programme types
- Per-child attendance summary, fee balance, receipts / PDF URL
- Step-up: Bodhini owns PIN/OTP verification state; contract defines `verification_level` header/param

Implement under `routes/api.php` prefix `partner/v1` or as contract dictates. Rate limits + audit log mandatory.

Phase H parent `/api/v1` is **guardian-facing** and separate from this.

---

## 7. Marketing audience sync (design)

Bodhini builds named audiences (campus all guardians, programme type, batch, language). Sync to Autom8 with **only**: `phone` (E.164), `name`, `opt_in` (marketing), `language` (en/ta/hi). Idempotent replace/append per contract; purge after campaign. Double-check opt-in at sync and at send.

**Decided (a) — caps and library (2026-12-14):**

| Concern | Owner |
|--------|--------|
| Per-guardian marketing frequency (3 / 7 days / recipient / sender) | **Autom8** at send time (contract §6.9, §12) |
| API rate limits and `cap_exceeded` | **Autom8** |
| Audience composition (marketing opt-in, four fields only, max 5,000, campus scope) | **Bodhini** before `PUT /v1/partner/audiences/{id}` |
| Permissions (who may sync, launch marketing session, bind slugs) | **Bodhini** |
| Per-campus **daily** marketing caps (chain policy) | **Bodhini** optional guardrails pre-sync; not in contract v1 — surface Autom8 `422 cap_exceeded` if hit |
| Chain master-approved marketing templates for branches | **Bodhini** records org-approved template names per campus; branches may only launch sessions with audiences + templates allowed by org policy; binding still via `PUT /v1/partner/template-bindings` |

---

## 8. Permissions (planned)

| Permission | Who |
|------------|-----|
| `whatsapp.connect` | Org admin |
| `whatsapp.disconnect` | Org admin |
| `whatsapp.settings.manage` | Org admin (workflows, FAQ upload) |
| `whatsapp.templates.manage` | Org admin; campus staff for own campus channel only |
| `whatsapp.broadcasts.send` | Same |
| `read whatsapp usage` | Org admin / finance |

Campus staff cannot connect channels or act on another campus’s channel.

---

## 9. Usage and billing views (Phase 7)

Poll `GET /v1/partner/usage` per channel, date range → store snapshots for org dashboard chargebacks. Meta rate card in `config/autom8-meta-rates.php` (or DB settings) — **never hard-code in code**. Include marketing broadcast volume.

Extend organization dashboard (Phase G) with operational metrics; Autom8 usage overlays when channel exists.

---

## 10. Risks and open questions

| # | Item | Action |
|---|------|--------|
| 1 | **Contract** | ✅ In repo; run contract tests against `docs/contracts/bodhini/v1/fixtures/` |
| 2 | **Tech Provider vs Solution Partner** | **Locked:** Tech Provider per contract §1; owner to confirm Meta dashboard once |
| 3 | **`schools` vs `campuses` rename (Phase J)** | `campus_key` should survive rename; use stable ULID on school row when available |
| 4 | **Marketing consent schema** | Add `guardian_marketing_consents` + STOP handling before marketing Phase 6 |
| 5 | **Absent alert** | Needs session expectations model |
| 6 | **Extended hours** | No product rule in fee engine yet |
| 7 | **Graph API version** | Pin in config when implementing token exchange |
| 8 | **Marketing session endpoint** | ✅ `POST /v1/partner/marketing-sessions` (contract §6.9) |
| 9 | **Iframe vs new tab (b)** | ✅ **New tab only** — contract returns `marketing_url` on Autom8 app origin |
| 10 | **Knowledge base** | `PUT /v1/partner/knowledge-base/{campus_key}` — Bodhini uploads campus FAQ/brochure; parent PWA FAQ stub until synced |

---

## 11. Implementation phases (approved)

| Phase | Deliverable |
|-------|-------------|
| 1 | Channel model, encryption, resolution, permissions |
| 2 | Connection wizard Livewire |
| 3 | `Autom8Client`, outbox, events, slug registry |
| 4 | Webhook receiver + handlers |
| 5 | Partner lookup API |
| 6 | Marketing launch, audience sync, consent |
| 7 | Usage views |

**Tests:** Fake `Autom8Client`; signing/replay vectors from contract fixtures; tenant isolation; consent; outbox idempotency; reclassification fallback (explicit test in addendum).

---

## 12. Phase G / H alignment (this sprint)

- **G:** `admission_enquiries` + `RecordAutom8AdmissionLead` action (no HTTP until contract fixtures); chain dashboard dues/attendance/enquiry counts.
- **H:** Parent OTP + Sanctum `/api/v1`; PWA shell; policies for guardian→child data; receipt PDF policy extended for fee-paying guardians.

**Next:** Implement Autom8 Phases 1–7 per §11 against the contract; tests must use shared fixtures in §13 of the contract.