# Bodhini ⇄ Autom8 Works integration contract

**Status:** Draft for joint review. Product decisions in the shared brief are fixed.  
**API version:** `v1`  
**Date:** 2026-12-14  
**Replaces:** the 2026-11-23 Phase 0 draft (brand / operating-entity / preschool-LOB model).  
**Autom8 public base:** `https://api.autom8.works`  
**Machine-readable schema:** [`docs/contracts/bodhini/v1/openapi.yaml`](contracts/bodhini/v1/openapi.yaml)  
**Shared fixtures:** [`docs/contracts/bodhini/v1/fixtures/`](contracts/bodhini/v1/fixtures/)

Bodhini is the system of record for academies, campuses, children, guardians, programmes, attendance, the fee ledger, admissions, and guardian opt-in. Autom8 is the WhatsApp engine (Embedded Signup, templates, send, bot, metering). School owners use Bodhini’s admin portal. Parents use WhatsApp. Meta still gives the business full WhatsApp Manager access; support and training must expect owners to see it.

This contract was written from a code audit of this repo and from Meta’s documentation retrieved on 2026-12-14. Where the live Meta partner dashboard cannot be seen from the repo, that check is called out.

---

## 1. Partner status and billing

**Treat Autom8 as a Tech Provider for this integration.**

Meta’s current split ([Embedded Signup](https://developers.facebook.com/documentation/business-messaging/whatsapp/embedded-signup/overview), [Become a Partner](https://whatsappbusiness.com/partners/become-a-partner/)):

| Status | Who pays Meta | Credit line |
|---|---|---|
| Tech Provider / Tech Partner | The business customer, on their own Meta payment method | None |
| Solution Partner | The partner, then the partner invoices the customer | Partner shares a line of credit |

Autom8’s Embedded Signup path exchanges the code, calls `POST /{waba_id}/subscribed_apps`, and calls `POST /{phone_number_id}/register`. There is no `whatsapp_credit_sharing_and_attach` call anywhere in this repo. `META_EMBEDDED_SIGNUP_SOLUTION_ID` is optional and is not a credit line.

**Owner check, once:** confirm the same status in Meta Business Suite / partner overview. If that screen says Solution Partner, stop and revise this contract before anyone builds a wallet. Until then:

- The customer adds a payment method on their own Messaging account and pays Meta directly.
- Prepaid wallet and shared credit line are out of scope.
- Per-channel usage counts are in scope, so a chain can charge campuses back. Counts come from Meta delivery statuses. Autom8 does not invoice WhatsApp conversation fees.
- Service messages inside Meta’s free tier still need a payment method once the free tier is exhausted (Meta, effective 2026-10-01). Surface that as channel status `payment_method_required`.

---

## 2. What Autom8 is today

Stack: Node/Express API (`autom8-backend-main`), Python/FastAPI chat in the same backend repo, React dashboard (`autom8-frontend-main`), Supabase Postgres. Railway services: **autom8-backend**, **autom8-chat**, **autom8-frontend**. Prod data is the Autom8 Prod Supabase project.

| Area | Today | This contract |
|---|---|---|
| Tenancy | `tenants` (legacy name `restaurant_id`) and `brands` | One partner **workspace** per Bodhini organization. Campuses are **channels**, not extra tenants. |
| WhatsApp | `tenant_integrations` keyed by `phone_number_id`. Token stored in `access_token` as plaintext. Google and payment secrets already use AES-256-GCM. | Channel row, token and PIN encrypted. API key hashed. |
| Embedded Signup | `src/helpers/embeddedSignupComplete.js`. Default Graph version `v21.0`. Register PIN can fall back to a process-wide `WHATSAPP_REGISTER_PIN`. “Already registered” is treated as success. | Per-channel random PIN. Skip register for coexistence up front. One Graph version. |
| Graph version | Defaults differ: Node `v20.0`, Embedded Signup `v21.0`, Python chat `v22.0`, supply `v18.0` / `v19.0`. | Partner sends read only `META_GRAPH_VERSION` on **autom8-backend** and **autom8-chat**. |
| Partner API | None. Dashboard uses Supabase JWT. Merchant webhooks sign `sha256=` over the raw body only (`merchantEventWebhook.js`). | New `/v1/partner` router. Do not reuse the merchant signature helper. |
| Templates | Live Graph plus `tenant_waba_templates`. | Slug per channel, with rejected / paused / recategorised states. |
| Inbox / bot | Education pack (`lob_type=education`) offers enquiry, admission, fees, FAQs, talk to office, and public Autom8 forms. | Programme-type menu from Bodhini. No Autom8 fee form. No preschool LOB. |
| Knowledge base | `src/routes/kb.js`, scoped by `tenant_id`, 8 MB upload, default similarity `0.55`. | Same limits, scoped by workspace and campus. Campus overrides org defaults. |
| Meta webhook | Node `src/routes/webhook.js` verifies the hub token and does not check `X-Hub-Signature-256`. Python `chat/main.py` checks it in production. | Partner workspaces refuse unsigned Meta posts. |
| Marketing | `/dashboard/marketing` creates `UTILITY` or `MARKETING` templates and sends broadcasts. Broadcasts reject `client_scope=mobile`. Audiences are restaurant segments, lists, and tags. | Attach template create and broadcast only, launched from Bodhini, on that workspace’s WABA. Audiences come from Bodhini. |
| Metering | Campaign caps exist. No per-campus category ledger. | `GET /v1/partner/usage`. |
| Education pilot | Vidhya Sadhan is an `education` tenant (`scripts/seedVidhyaSadhan.js`). | Link that tenant in place when its Bodhini org connects. Do not provision a second outlet. |

---

## 3. Tenancy

```text
Bodhini organization  ──1:1──►  Autom8 workspace
        │
        ├── campus channel (campus_key = campus ULID)     optional, one WhatsApp number
        └── organization default (campus_key = 'org')     required sender of last resort
```

Sender resolution: if the event’s `campus_key` has a connected channel, use it. Otherwise use the organization default (`campus_key = 'org'`). There is no third fallback.

Preschool, KG, daycare, enrichment, and tuition are programme types on the child. KG is `preschool`. An academy with no preschool uses the same APIs and the same bot. Rows the child is not enrolled in are omitted.

**External IDs are ULIDs** (Crockford, 26 chars, `[0-7][0-9A-HJKMNP-TV-Z]{25}`). No serial integers cross this boundary. Autom8-minted public ids (`workspace_id`, `channel_id`, `connect_session_id`, `message_id`, `event_id`) are ULIDs too.

**Webhook path id is a real uuid column.** `partner_channels.id uuid primary key` is returned at claim as `webhook_channel_uuid` and is the only id in the webhook path. It is not the ULID.

```text
partner_workspaces
  public_id            ulid primary key          -- workspace_id
  partner              text                      -- bodhini | bodhini-staging
  external_org_id      ulid
  UNIQUE (partner, external_org_id)

partner_channels
  id                   uuid primary key          -- webhook path
  public_id            ulid unique               -- channel_id
  workspace_id         ulid
  partner              text
  external_org_id      ulid
  campus_key           text                      -- 'org' or campus ULID
  UNIQUE (partner, external_org_id, campus_key)
```

A channel API key is scoped to **one workspace**. Any non-revoked key of that workspace may send and may manage channels in that workspace. It cannot address another organization. Campus isolation of children, invoices, and leave is enforced on lookup and on webhook handling, not by giving each campus a different cryptographic domain.

---

## 4. Security

### 4.1 Launch handshake

1. Bodhini creates a pending connect session: `state` nonce, admin user id, 10-minute expiry. The admin user id stays in Bodhini.
2. Bodhini calls `POST /v1/partner/connect-sessions` with Ed25519 (section 4.2). Body fields: `partner`, `external_org_id`, `campus_key`, `state`, optional `display_name` (academy or campus name). No admin id, no phone, no email, no callback URL.
3. Autom8 returns `connect_session_id`, `expires_at`, and `connect_url`. The URL is `https://app.autom8.works/connect/{opaque}` where `{opaque}` is a single-use code of at least 256 bits. No query string. The code is stored hashed.
4. The connect page may load Meta’s Embedded Signup JS SDK (v4) so the browser can receive the code, WABA id, and phone number id. The browser posts those three values to Autom8. Graph calls, the app secret, and the business token stay on the server.
5. On success, Autom8 `POST`s the pre-registered partner callback (not a URL from the request) with **only** `state`, `workspace_id`, and `channel_id`. That callback is Ed25519-signed. It is not the per-channel HMAC webhook, because the channel secret does not exist until claim.
6. Bodhini `POST /v1/partner/connect-sessions/{id}/claim` with the same `state`. Autom8 accepts the claim once, only for the partner key that created the session, only while the session is unexpired, only when `state` matches. Response, once: `workspace_id`, `channel_id`, `webhook_channel_uuid`, `api_key`, `webhook_secret`, `webhook_secret_id`. Bodhini stores the key and secret encrypted and binds the claim to the admin session that started the handshake.

Callback origins live in `partner_callback_origins` per partner environment. Unknown hosts are rejected. Private and link-local hosts are rejected (same idea as `isBlockedWebhookUrl`).

### 4.2 Partner request signing

Used for connect, claim, the completion callback, and every Autom8 → Bodhini lookup. Each side holds only its own private key. Public keys are registered out of band with a `kid`. Staging (`bodhini-staging`) and production (`bodhini`) use different keys.

```http
X-Autom8-Key-Id: <kid>
X-Autom8-Timestamp: <unix_seconds>
X-Autom8-Nonce: <at least 16 chars>
X-Autom8-Signature: v1=<base64>
X-Correlation-Id: <ulid>
```

Canonical string, UTF-8, no spaces:

```text
v1.{timestamp}.{METHOD}.{path_and_raw_query}.{sha256_hex(raw_body)}
```

`METHOD` is uppercase. `path_and_raw_query` is the path plus `?` and the raw query when a query is present. Query keys are not reordered. Empty body hashes to `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855`. Sign and verify the exact bytes. Do not re-serialize JSON before hashing.

Rules:

- Reject when the absolute clock skew is over 300 seconds.
- Reject a reused `(kid, nonce)` for 10 minutes.
- Compare signatures in constant time.
- HTTPS only.
- A byte-exact vector is in `fixtures/signing-vector.json`. The seed in that file is a contract test key, not a deployed key.

### 4.3 Channel API key

After claim, Bodhini → Autom8 sends, knowledge-base writes, usage reads, and channel management use:

```http
Authorization: Bearer a8k_<prefix>_<secret>
Idempotency-Key: <ulid>
X-Correlation-Id: <ulid>
```

Autom8 stores `sha256(full_key)` and the prefix, plus `last_used_at`. The full key is shown once. Rotate returns a new key and keeps the previous key valid for 60 minutes. Disconnect revokes immediately. Bodhini encrypts the key at rest.

### 4.4 Webhooks Autom8 → Bodhini

```text
POST https://{allow-listed-host}/v1/autom8/channels/{channel_uuid}/events
```

`{channel_uuid}` is `partner_channels.id`. The column exists. The path does not use the ULID.

```http
X-Autom8-Timestamp: <unix_seconds>
X-Autom8-Event-Id: <ulid>
X-Autom8-Signature: <64 lowercase hex chars>
```

Signature is HMAC-SHA256 over the UTF-8 string `{timestamp}.{raw_body}`, using the per-channel secret. Hex only, no `sha256=` prefix. This is a different construction from merchant webhooks.

Two secrets are active: `current` and `previous`. Verifiers try both, constant-time, equal length. Rotate promotes current to previous and mints a new current. The rotate after that drops the old previous.

Reject timestamps skewed more than 300 seconds. Dedupe `X-Autom8-Event-Id` for at least 7 days. Return `200` or `204` quickly and process on a queue. Autom8 retries on `429` and `5xx` with backoff, then dead-letters. Delivery is at-least-once.

### 4.5 Tenant checks

Every child id, invoice id, guardian, and leave date is checked against the channel’s organization and campus before it is acted on.

- Autom8 does not trust a child id typed by a parent. The id must have been returned by the guardian lookup for that phone.
- Bodhini does not trust ids in a webhook until they match the channel’s organization and campus.
- A workspace key cannot read or send for another `external_org_id`.

### 4.6 Meta tokens

Graph calls are server-to-server. Pin the version in `META_GRAPH_VERSION` on **autom8-backend** and **autom8-chat**. Business tokens and the 6-digit register PIN are encrypted with AES-256-GCM (the `v1.<iv>.<ciphertext>.<tag>` layout already used for payment secrets) under `BODHINI_CHANNEL_SECRETS_KEY` on those two services. The key is 32 bytes. It is not a `VITE_*` variable and it is not written to logs. On Graph auth error `190`, mark the channel `degraded` and require the owner to reconnect. Do not log the token, the PIN, the API key, or the webhook secret.

A shared `WHATSAPP_REGISTER_PIN` must not be used for partner channels. Each channel gets `crypto.randomInt` output, zero-padded to 6 digits.

### 4.7 Knowledge base

Documents and embeddings are stored with `workspace_id` and `campus_key`. Retrieval for a campus uses that campus’s documents and, for a slug the campus did not override, the `org` documents. A query embedding from workspace A must not score chunks from workspace B. File types: UTF-8 text, Markdown, PDF. Max 200_000 characters of extracted text per document, max 8 MB source, max 50 documents per campus key. Fee or policy answers below the configured similarity threshold (initial default `0.55`, stored in config) become `handoff.requested`. The bot does not invent a balance.

---

## 5. Meta onboarding

Checked against Meta’s Embedded Signup and pricing docs on 2026-12-14.

Embedded Signup **v4** is the flow. v2 and v3, including public previews, were deprecated on 15 October 2026. The account model is splitting a WABA into a WhatsApp account (numbers, identity) and a Messaging account (templates, billing, webhooks). Existing `waba_id` values stay the Messaging account id. Store that value as `waba_id`. Do not invent a second id until Meta requires one.

After the popup returns the exchangeable code, `waba_id`, and `phone_number_id`:

1. Exchange the code server-to-server for a customer business token.
2. `POST /{waba_id}/subscribed_apps`.
3. For a normal Cloud API number, `POST /{phone_number_id}/register` with the per-channel PIN. For WhatsApp Business app **coexistence**, skip register. Detect coexistence from the Embedded Signup finish event, not from a later “already registered” error.

Limits, kept in configuration and in channel status, never as a hard-coded tier in send code:

- New Embedded Signup customers: about **10 new WhatsApp accounts per rolling 7 days** per app. One customer sharing 3 accounts uses 3. Business Verification plus App Review plus Access Verification raises this to 200. Above 200 requires a Meta Business Partner application. Chain rollouts are batched. The live count is in WhatsApp Manager → Partner overview.
- Messaging limits and quality are shared across the business portfolio (portfolio-based since 7 October 2025). Read the limit and quality from Graph and forward them on `channel.status_updated`. Do not ship a default of 250, 2,000, or any other tier.
- Low starting limits grow with use. A new number inherits the portfolio limit.

Template states the send path must handle: `PENDING`, `APPROVED`, `REJECTED`, `PAUSED`, `DISABLED`. Meta can recategorise an approved utility template to marketing (sometimes with a one-day notice, and with no notice after a misuse warning). When that happens, stop the automatic send, require marketing opt-in, and emit `channel.status_updated` with the slug, language, old category, and new category. Do not silently send English if the requested `ta` or `hi` template is missing or not approved.

### 5.1 Pricing configuration

Meta charges per **delivered** business-to-user message, by category and by the recipient’s country calling code. User-to-business messages are not charged. Failed sends are not charged. Categories: marketing, utility, authentication, service. (Meta Business Agent is a fifth category and is out of scope.)

Effective 1 October 2026, by Messaging account timezone:

- The first **1,000 service messages per business phone number per month** are free (`pricing.subtype = free_tier`). Unused free messages do not roll over. Reset is midnight in the Messaging account timezone.
- A free-entry-point window can still zero-rate messages for up to 7 days when Meta opens one.
- Utility messages inside an open 24-hour customer-service window are billed as `regular` from 1 October 2026. They are not a free utility window.
- Volume tiers apply to utility and authentication only.
- Government and non-profit service-message relief runs through 31 December 2027 only when Meta marks the account eligible (`subtype = paid_exempt`). Do not assume an academy qualifies.

India list rates are a **config seed**, loaded from Meta’s rate card, not constants in send code. Confirm the live table at [WhatsApp pricing](https://developers.facebook.com/documentation/business-messaging/whatsapp/pricing) before the seed is inserted. Figures mirrored from the 1 October 2026 INR card (partner copies of Meta’s table; re-check the official table): marketing ₹0.8631, utility ₹0.1150, authentication ₹0.1150, service ₹0.1150, per delivered message, before tax. Store `market`, `category`, `rate`, `currency`, `effective_from` in configuration.

`message.status` includes Meta’s pricing category, whether it was billable, and `subtype` when Meta sends one. Usage totals count delivered messages. `free_service` counts deliveries Meta marked free, so a chargeback does not treat them as paid.

---

## 6. Bodhini → Autom8

Channel API key, unless the section says Ed25519. Mutating calls require `Idempotency-Key`. Same key and same body replay the original response and set `Idempotent-Replayed: true`. Same key and a different body return `409 idempotency_conflict`. Keys are kept at least 24 hours, per workspace.

`X-Correlation-Id` is required and echoed.

### 6.1 `POST /v1/partner/connect-sessions`

Ed25519. See section 4.1. `201` with `connect_url`.

### 6.2 `POST /v1/partner/connect-sessions/{connect_session_id}/claim`

Ed25519. Body is `{ "state": "..." }`. `200` once, with the secrets. A second call is `409 claim_already_used`.

### 6.3 `POST /v1/partner/events`

`202` when the send is queued. One recipient per call.

```json
{
  "type": "fee_due_reminder",
  "template_slug": "fee_due_reminder",
  "language": "ta",
  "category_intent": "utility",
  "variables": {
    "guardian_name": "Asha",
    "child_first_name": "Ira",
    "campus_name": "Adyar",
    "amount": "2500",
    "due_date": "30 Dec 2026"
  },
  "recipient": "+919876543210",
  "campus_key": "01ARZ3NDEKTSV4RRFFQ69G5FAW",
  "consent_ref": "01ARZ3NDEKTSV4RRFFQ69G5FAX"
}
```

`language` is `en`, `ta`, or `hi`. `variables` values are strings. Autom8 does not calculate fees. `amount` is already formatted by Bodhini. There is no payment link in this version.

`announcement_broadcast` also sends `broadcast_id` (ULID) so a chain send can be reported as one broadcast. Bodhini chunks the audience itself (one HTTP call per recipient). `category_intent` is `marketing` or `utility`. Marketing is refused without an opt-in that Autom8 has not seen overridden by a later opt-out.

`test_message` is capped (initial config: 5 per hour per channel).

| `type` | Intent | Rule |
|---|---|---|
| `fee_due_reminder` | utility | Reminder only. No ledger write. |
| `fee_receipt_issued` | utility | Bodhini has already appended a manual receipt. Autom8 does not mark an invoice paid. |
| `student_absent_alert` | utility | |
| `extended_hours_charged` | utility | Bodhini has already appended the ledger row. |
| `attendance_checked_in` | utility | |
| `attendance_checked_out` | utility | |
| `announcement_broadcast` | utility or marketing | Marketing requires opt-in. Rate-limited. |
| `leave_decision` | utility | Sent after staff accept or decline guardian leave. `decision` is `accepted` or `declined`. |
| `injury_parent_note` | utility | Sent only after staff review the parent note on an injury case. Safeguarding cases are never sent. |
| `family_request_answered` | utility | Sent when staff answer or decline a family request. |
| `tour_confirmation` | utility | Admissions tour. |
| `test_message` | utility | Onboarding test. |

Out of this version: mood, meals, naps, activities, photos, and any daily digest. Growth and milestone reports stay off unless a later contract adds them. The workspace flag `modules.growth_reports` defaults to false and there is no event type for it in v1.

System slugs, per channel and per language: `fee_due_reminder`, `fee_receipt_issued`, `student_absent_alert`, `extended_hours_charged`, `attendance_checked_in`, `attendance_checked_out`, `announcement`, `leave_decision`, `injury_parent_note`, `family_request_answered`, `tour_confirmation`, `test_message`. Names are not prefixed with `preschool`. An institution may replace the Meta template behind a system slug with one they created (section 6.9). The slug on `/events` does not change.

### 6.4 `POST /v1/partner/session-messages`

Staff reply after `handoff.requested`. `202` when queued as a **service** message inside an open 24-hour customer-service window. If the window is closed, `422 window_closed`, and Bodhini must send a template event instead. Body: `recipient`, `campus_key`, `text`, optional `handoff_event_id`. No media in v1.

### 6.5 `POST /v1/partner/opt-outs`

Portal opt-out, one phone per call. `202`. Body: `recipient`, `campus_key`, `scope` (`marketing` or `all`), `at`. Autom8 applies it to the resolved sender (section 7). WhatsApp STOP is recorded by Autom8 itself and does not depend on this call. This call exists so a portal opt-out still blocks a later `/events` request.

### 6.6 `PUT /v1/partner/knowledge-base/{campus_key}`

Replaces the document set for that key. `{campus_key}` is `org` or a campus ULID. A campus document with the same `slug` overrides the org document for that campus. See section 4.7.

### 6.7 `GET /v1/partner/usage?from=YYYY-MM-DD&to=YYYY-MM-DD`

Optional `campus_key`. Maximum range 93 days. Rows are per channel and include `marketing`, `utility`, `authentication`, `service`, `failed`, and `free_service`.

### 6.8 Channel management

| Call | Result |
|---|---|
| `GET /v1/partner/channels` | Every channel in the key’s workspace. No tokens. |
| `GET /v1/partner/channels/{channel_id}` | Status, display phone, `waba_id`, `phone_number_id`, quality, messaging limit string, coexistence flag, template status and category. |
| `POST .../rotate-key` | New API key, once. Previous key valid for 60 minutes. |
| `POST .../rotate-secret` | New current webhook secret, once. Previous secret still verifies. |
| `POST .../disconnect` | Revoke keys and secrets. Status `disconnected`. Meta assets stay on the customer’s account. |

`status`: `pending`, `connected`, `payment_method_required`, `degraded`, `disconnected`.

### 6.9 Marketing module

Marketing UI is Bodhini-native. Bodhini calls Autom8 partner APIs. Autom8 does **not** host a marketing session page, and `POST /v1/partner/marketing-sessions` is out of the contract.

School pays Meta directly (Tech Provider). There is no Autom8 wallet or hosted top-up. Bodhini shows usage plus Autom8 SaaS plan and invoices.

System events in section 6.3 stay on `/events`. Staff write utility templates and send marketing from Bodhini, then:

- bind an approved utility template with `PUT /v1/partner/template-bindings`
- replace a send snapshot with `PUT /v1/partner/audiences/{audience_id}`

Binding body: `{ "slug": "fee_due_reminder", "language": "ta", "template_name": "adyar_fee_due" }`. Later `/events` calls for that slug and language use this template on this channel.

**Marketing sends.** Category `MARKETING` sends only when consent is recorded `opted_in`. Unknown consent is blocked for education tenants. Quiet hours (21:00–08:00 IST) and the weekly frequency cap apply to manual broadcasts and automations. Deliveries count on `GET /v1/partner/usage`.

Audience contacts are `phone` (E.164), `name`, `marketing_opt_in`, `locale` (`en`, `ta`, or `hi`). Maximum 5,000. Bodhini remains the system of record.

### 6.10 Domain state

`PUT /v1/partner/state` upserts one record keyed by `(org_id, entity_type, bodhini_external_id)`. Unknown fields are rejected. A lower `sequence` is ignored. The same sequence with the same payload is a no-op. Deletes are tombstones.

`POST /v1/partner/state/reconcile` diffs Bodhini’s current set and reports drift.

Bodhini is the single writer of admission stage. Inbox or flow `set_stage` calls `POST /v1/partner/stage-change-requests`. Autom8 records the request, webhooks `lead.stage_change_requested`, and waits for Bodhini to push the new state. Transitions land in `partner_state_transitions`.

Admissions stages: Enquiry, Contacted, Tour booked (`visit_scheduled`), Visited, Application, Offered, Admitted, Enrolled, Waitlisted, Lost. These stages are seeded only for education tenants.

Staff identity lives in Bodhini. A staff state push creates a shadow assignable agent in Autom8 keyed by `external_id`. The agent has no Autom8 login. A tombstone deactivates it.

JSON Schemas: `docs/contracts/bodhini/v1/schemas/`.

### 6.11 Chain and franchise

`tenant_groups.mode` is `company_owned` or `franchise`.

**Structure.** A company-owned chain is one Autom8 tenant. Branches are `campus_key` scopes. One WABA. Default is an org-wide number with branch routing; extra numbers per branch are optional. A franchise is an HQ tenant plus one tenant per franchisee legal entity, linked by the group. One WABA per franchisee. Bodhini sends org, chain, branch, and franchisee ids. Autom8 enforces that scope on every call.

**Visibility.** Company-owned: HQ roles read all branches; branch roles read only their branches. Franchise: HQ never reads franchisee contacts or conversations. HQ sees aggregate metrics per franchisee (counts, rates, costs) unless the franchisee grants more.

**Marketing ownership.** Campaigns carry `owner_scope` (`chain` | `branch` | `franchise_hq`), `campus_key`, and `approval_status` (`draft`, `pending_approval`, `approved`, `rejected`). Each chain sets whether branch campaigns need HQ approval. HQ keeps a brand template library. Locked templates expose only editable slots (branch name, address, tour dates, contact). Company-owned: shared with branches. Franchise: pushed to franchisee tenants; Autom8 submits per WABA. Franchise prospect pipeline for HQ (Enquiry, Qualification, Discovery call, Location review, Agreement, Onboarding, Launched) stays separate from parent audiences, with its own consent records. In franchise mode HQ cannot send to franchisee parents. HQ publishes campaign kits; each franchisee chooses to send to its own audience.

**Consent and caps.** Consent is stored per `(guardian phone, sender scope, purpose)` with evidence. Frequency cap and quiet hours apply per phone across the whole chain (company-owned) or per tenant (franchise). Marketing sends require recorded opt-in. Utility messages (attendance, fees) follow the separate utility rule.

An opt-out at any branch also blocks HQ marketing to that phone in the same company-owned chain.

**Roles.** Bodhini pushes HQ admin, HQ marketing, regional manager, branch admin, front desk, teacher, accounts. Each call carries role and `branch_ids`. Autom8 verifies them against the pushed staff state.

**Reporting.** HQ rollup per branch or franchisee: campaigns sent, delivery and read rates, replies, opt-outs, enquiries, admissions conversions, message cost by category. Branch view: its own numbers only.

**Module tiers** (feature flags per org). Tier 1: marketing, conversations, admissions pipeline. Tier 2: AI and knowledge, staff and assignment (roles only), basic routing settings. Tier 3: preset flows with toggles, billing usage view, chain governance (approvals, locked templates, rollup). Routing-rule editor, skill tags, and the visual flow builder stay in the Autom8 dashboard for platform staff.

**Acceptance cases.** Branch A cannot read branch B data. A franchisee cannot read another franchisee. HQ cannot read franchisee contacts. A locked template rejects edits outside its slots. An opt-out at one branch blocks the HQ campaign. A guardian with children in two branches receives at most the capped number of marketing messages. The approval gate blocks an unapproved branch send.

### 6.12 Education incoming-message safety

Education flow editing stays closed until `tenant_keyword_flow_versions` records a publish audit (who, when, diff). Reserved keywords cannot be reused by any published flow: STOP / opt-out / start / help, and the guardian menu (`fees`, `dues`, `receipts`, `absence`, `faq`, `tour`, `admission`, `admissions`).

Precedence, highest first: opt-out/STOP and help; health, incident, safety, or complaint handoff; a flow already in progress; trigger flows; routing rules; AI/knowledge base; default reply.

Unknown senders reach enquiry-type flows and public information only. Known-guardian flows may show only that guardian’s own children. A node that could send marketing content runs consent, quiet-hours, and frequency-cap checks. Loop protection: per-contact rate limit, maximum steps, timeouts, and a hard stop on bot-to-bot loops.

The visual builder, starter flows, simulator, and chain lock/edit rules are later UI. Restaurant tenants keep their existing flows.

---

## 7. Autom8 → Bodhini webhooks

HMAC, section 4.4. Envelope:

```json
{
  "schema_version": "1.0",
  "event": "message.status",
  "event_id": "01ARZ3NDEKTSV4RRFFQ69G5FB4",
  "occurred_at": "2026-12-14T10:15:00+05:30",
  "workspace_id": "01ARZ3NDEKTSV4RRFFQ69G5FB5",
  "channel_id": "01ARZ3NDEKTSV4RRFFQ69G5FB3",
  "campus_key": "01ARZ3NDEKTSV4RRFFQ69G5FAW",
  "correlation_id": "01ARZ3NDEKTSV4RRFFQ69G5FB1",
  "data": {}
}
```

| `event` | `data` |
|---|---|
| `channel.status_updated` | `status`, `quality_rating`, `messaging_limit`, `payment_method_required`, template changes (`slug`, `language`, `meta_status`, `meta_category`, optional `previous_category`) |
| `message.status` | `message_id`, `wamid`, `status` (`sent`, `delivered`, `read`, `failed`), `recipient`, `pricing.category`, `pricing.billable`, `pricing.type`, `pricing.subtype`, `error_code`, `error_title` |
| `lead.captured` | `phone`, optional `name`, optional `note`, `source=whatsapp` |
| `lead.stage_change_requested` | `request_id`, `lead_external_id`, `requested_stage`, `writer=bodhini`. Bodhini applies the stage and pushes the new state. |
| `leave.requested` | `guardian_phone`, `child_id`, `leave_date`, optional `note`, `status=pending` |
| `consent.opt_in` | `phone`, `source`, `at` |
| `consent.opt_out` | `phone`, `scope` (`marketing` or `all`), `source`, `at` |
| `handoff.requested` | `phone`, optional `child_id`, `reason` (`low_confidence`, `fee_or_policy`, `ask_for_person`) |

`leave.requested` asks Bodhini to create a **PENDING** request for staff. It does not edit attendance. Bodhini confirms or rejects in Bodhini.

Opt-out scope is **chain-wide per sender**. The sender is the business phone number id. An opt-out applies to every campus that resolves to that number. A different campus number is a different sender. STOP on WhatsApp is `scope=all` for that sender. Marketing opt-out blocks `category_intent=marketing` and blocks a template Meta has recategorised to marketing. `scope=all` also blocks utility template events; the parent can still write in and receive service-window replies.

---

## 8. Autom8 → Bodhini lookups

Ed25519, section 4.2, plus `X-Autom8-Channel-Id: {channel_id}`. Bodhini checks that the channel belongs to the organization before returning data. Minimal fields only.

| Call | Step-up | Returns |
|---|---|---|
| `GET /v1/autom8/guardians?phone=+E164` | none | `children[]` of `child_id`, `first_name`, `programme_types[]`, `menu_capabilities[]` |
| `GET /v1/autom8/children/{child_id}/attendance?date=` | PIN or OTP | `present`, `absent`, `leave`, or `unmarked`, plus `checked_in_at` and `checked_out_at` |
| `GET /v1/autom8/children/{child_id}/leave` | PIN or OTP | guardian leave requests and `decision` (`pending`, `accepted`, or `declined`) |
| `POST /v1/autom8/children/{child_id}/leave` | PIN or OTP | a pending guardian leave request |
| `GET /v1/autom8/children/{child_id}/injury-notes` | PIN or OTP | staff-reviewed parent notes on injury cases only |
| `GET /v1/autom8/children/{child_id}/family-requests` | PIN or OTP | family requests and the school's answers |
| `POST /v1/autom8/children/{child_id}/family-requests` | PIN or OTP | a family request sent to the school |
| `GET /v1/autom8/children/{child_id}/fees` | PIN or OTP | `currency=INR`, `balance` string, `as_of`, `extended_hours_charges[]` |
| `GET /v1/autom8/children/{child_id}/receipts` | PIN or OTP | list of `receipt_id`, `amount`, `issued_at`, optional short-lived `pdf_url` |
| `POST /v1/autom8/verification` | the check itself | `verification_token`, `expires_at`, `level` |

Sensitive GETs send `X-Autom8-Verification`. Bodhini returns `401 verification_required` when the token is missing, expired, or for another child. Bodhini owns PIN and OTP state. Autom8 does not store the code. Verification logs must omit the code. The bot asks on WhatsApp, then calls the check. A failed check does not reveal whether the child id exists.

Programme types: `preschool`, `daycare`, `enrichment`, `tuition`. The bot menu is built from the types on the looked-up children. An academy without preschool simply has no preschool row.

---

## 9. Bot

Parents talk only on WhatsApp. The bot:

- Resolves the guardian by phone before offering child-specific actions.
- Shows programme rows the children are actually enrolled in.
- Sends no mood, meal, nap, activity, or photo messages, and runs no daily digest job.
- Answers FAQs from the campus knowledge base, then the org default.
- Hands off fee and policy questions it cannot ground, and any “talk to a person” request.
- Collects a leave request and emits `leave.requested`, or posts it to `POST /v1/autom8/children/{child_id}/leave`. It does not tell the parent the leave is approved.
- Offers the menu rows listed in `menu_capabilities`, including `leave_requests`, `injury_notes`, and `family_requests`. Injury notes are only the staff-reviewed parent notes on injury cases.
- Captures an unknown number that asks about admission as `lead.captured`.
- Speaks `en`, `ta`, or `hi`, matching the template language. Customer copy is short and warm, the same tone as Autom8’s other parent-facing WhatsApp.

Staff reply from Bodhini through `POST /v1/partner/session-messages`. Owners stay in Bodhini. The only Autom8 screen they open is the marketing session in section 6.9.

Do not send Bodhini parents to Autom8 public education forms (`/{slug}` fee, admission, or enquiry pages). Those belong to Autom8-native education tenants.

---

## 10. Consent

Bodhini stores opt-in source and timestamp and passes `consent_ref` on every event. Autom8 stores the reference. Marketing sends require `category_intent=marketing` and a consent ref, and they fail when Autom8 has a newer opt-out for that sender and phone. An opt-out always wins over an older opt-in ref. Autom8 webhooks `consent.opt_out` and `consent.opt_in` so Bodhini can update the system of record.

---

## 11. Payments

No payment gateway in this version. Fees are recorded manually in Bodhini’s append-only ledger. `fee_receipt_issued` and `extended_hours_charged` are notifications after that write.

A future payment event has to be verified with the gateway and has to append a ledger row (partial payments, idempotent). Neither side gains a “mark invoice paid” operation in v1.

---

## 12. Errors, limits, versioning

```json
{
  "error": {
    "code": "consent_required",
    "message": "Marketing sends require an opt-in on file.",
    "correlation_id": "01ARZ3NDEKTSV4RRFFQ69G5FB1"
  }
}
```

| HTTP | `code` |
|---|---|
| 400 | `invalid_payload`, `unknown_event_type`, `unsupported_language` |
| 401 | `invalid_signature`, `expired_timestamp`, `replayed_nonce`, `invalid_api_key`, `verification_required` |
| 403 | `tenant_mismatch`, `template_recategorised` |
| 404 | `channel_not_found`, `guardian_not_found` |
| 409 | `idempotency_conflict`, `claim_already_used` |
| 422 | `consent_required`, `opted_out`, `cap_exceeded`, `sender_not_connected`, `template_not_approved`, `template_paused`, `window_closed`, `payment_method_required` |
| 429 | `rate_limited` |
| 503 | `upstream_whatsapp_unavailable` |

`429` includes `Retry-After`.

Initial limits, rows in configuration, not literals in handlers:

| Scope | Default |
|---|---|
| Signed partner calls | 60 / minute / kid |
| Events | 120 / minute / workspace |
| Announcement recipients accepted | 60 / minute / channel |
| Session messages | 60 / minute / workspace |
| Usage reads | 30 / minute / workspace |
| Test messages | 5 / hour / channel |
| Marketing frequency | 3 marketing templates / 7 days / recipient / sender |

Logs may include workspace id, channel id, campus key, event type, and message id. They must not include template bodies that contain a child’s name at info level, and they must not include tokens, PINs, API keys, or webhook secrets.

Additive response fields are non-breaking. Removing a field, renaming an event, or changing the canonical string requires `/v2` and at least 90 days of overlap. Webhook `schema_version` is `"1.0"`.

---

## 13. Contract tests

Both sides run the fixtures under `docs/contracts/bodhini/v1/fixtures/`.

| Fixture | Proves |
|---|---|
| `signing-vector.json` | Ed25519 canonical string and webhook HMAC bytes |
| `event-fee-due-reminder.json` | Event shape and `202` |
| `webhook-message-status.json` | Status plus pricing category |
| `webhook-leave-requested.json` | Pending leave, no attendance write |
| `lookup-guardian.json` | Minimal guardian payload |
| `error-envelope.json` | Error shape |
| `state-push.json` | Domain state upsert, sequence, tombstone |
| `stage-change-request.json` | Inbox or flow asks Bodhini to change admission stage |

Required cases beyond the files:

1. Org A’s key cannot send or read org B.
2. A child id that was not returned for that phone is rejected.
3. `connect_url` has no query and none of: state, phone, name, token, callback.
4. Claim succeeds once and fails the second time.
5. A timestamp older than 5 minutes is rejected. A reused nonce is rejected.
6. Webhook verify accepts `current` and `previous` secrets and rejects a third.
7. Marketing is rejected when opt-in is missing and when an opt-out is newer.
8. A utility template Meta moved to marketing is not sent without marketing opt-in.
9. A knowledge-base query for workspace A returns no chunk stored for workspace B.
10. Tests use a fake WhatsApp sender. No live Graph call in CI.

---

## 14. What to build

| Gap | Notes |
|---|---|
| `/v1/partner` router, Ed25519, nonce store, idempotency store | New. Do not wrap the merchant HMAC helper. |
| `partner_workspaces` / `partner_channels` with the uuid column and the unique `(partner, external_org_id, campus_key)` index | ULID public ids. |
| Connect session, opaque URL, allow-listed completion callback, single-use claim | No personal data in the URL. |
| Embedded Signup v4 inside the connect page, server-side exchange, subscribe, per-channel PIN, skip register on coexistence | Encrypt token and PIN. |
| Event queue, slug map, sender resolution, opt-out check, recategorised-template check | Fake sender in tests. |
| Session replies and portal opt-outs | Service window only. |
| Knowledge base scoped by workspace and campus, handoff webhook | Reuse extraction limits. |
| Signed lookups client (Autom8 calls Bodhini) | Bot must not call Autom8 education forms. |
| HMAC webhooks with two secrets, fast-accept retries | New signer. |
| Usage ledger from `message.status` pricing | Include `free_service`. |
| One `META_GRAPH_VERSION` for this path on backend and chat | Remove the v18–v22 drift for partner sends. |
| Verify `X-Hub-Signature-256` on Meta posts for partner channels | Node webhook does not do this today. |
| Rate card and rate limits in configuration | Seed only after the live Meta table is checked. |
| Marketing session URL plus audience snapshot | Reuse template create (`UTILITY` / `MARKETING`) and `/api/marketing/broadcast`. Hide segments, CSV import, automations, and AI. |
| Template binding of an approved utility template onto a system slug | `/events` keeps the same slug. |

**In Bodhini, not in Autom8:** child records, the fee ledger, attendance writes, opt-in storage, PIN/OTP verification state, the admin portal, and batching chain onboardings inside Meta’s 7-day cap.

**Env**

| Variable | Service |
|---|---|
| `META_APP_ID`, `META_APP_SECRET`, `META_EMBEDDED_SIGNUP_CONFIG_ID`, `META_GRAPH_VERSION` | **autom8-backend**. `META_GRAPH_VERSION` also on **autom8-chat**. |
| `BODHINI_CHANNEL_SECRETS_KEY` | **autom8-backend** and **autom8-chat**. Encrypts business tokens and register PINs. |
| App id and Embedded Signup config id on the connect page | Public Meta values, served by the API to that page. No app secret in `VITE_*`. |

---

## 15. Platform

```text
Platform decision
- Feature / LOB: Bodhini embedded WhatsApp for academies (education programmes)
- Primary: Desktop for owners (Bodhini admin). Parents on WhatsApp.
- Why: template writing and broadcasts are long-form desktop work; parents only need a phone conversation.
- Android / tablet ships: none yet. No Autom8 owner app for this integration.
- Desktop ships: Bodhini admin, plus the scoped marketing page (template editor and broadcast) opened from Bodhini. Not the rest of the Autom8 dashboard.
- Push topic / deep link: no. Parents are on WhatsApp. Staff handoff is a Bodhini webhook.
- Open on web if Android lacks it: n/a (owners are already on Bodhini web)
- Owner override: awaiting feedback
```

---

## 16. Still to confirm outside the repo

1. Meta partner dashboard: Tech Provider, Tech Partner, or Solution Partner. This contract assumes Tech Provider until that screen says otherwise.
2. The India rupee cells on Meta’s live rate card, the week the config seed is loaded.
3. The single Graph version string to pin, chosen from Meta’s current stable version that week. The repo does not have one version today.
4. Bodhini’s production and staging callback origins, to be inserted into `partner_callback_origins` before the first handshake.
