# WhatsApp onboarding support runbook

Autom8 is the Tech Provider. The school’s Meta business portfolio owns the Messaging account (still returned as `waba_id`) and the payment method. Autom8 stores references and encrypted tokens only. Bodhini mirrors `GET /connections/{org_id}` and `connection.changed`. A number is `connected` only after a successful test send and a received webhook.

Do not register, migrate, or delete a live number unless the school has confirmed the path.

## States

| State | Meaning | Support action |
| --- | --- | --- |
| `not_started` | No signup session has been opened. | Confirm the school admin can open School WhatsApp, then start Connect WhatsApp. |
| `signup_in_progress` | Embedded Signup started, or signup finished and proof is still missing. | Re-open the hosted page. Ask whether Meta finished. If assets exist, check test send and webhook. |
| `number_verification_pending` | Meta is waiting for the SMS or voice code. | See `otp_not_received`. Resume the same session. |
| `display_name_pending` | Display name is pending or was rejected. | See `display_name_rejected`. |
| `waiting_for_routing_switch` | Migration signup finished; the previous provider may still receive traffic. | Confirm the old provider released routing, then mark routing switched and send a test. |
| `connected` | Test send succeeded and a webhook was received. | No onboarding action. Watch quality and payment. |
| `restricted` | Meta banned or restricted the number or account. | Stop sends. Collect the account_update payload and escalate to Meta. |
| `quality_flagged` | Quality rating is RED. | Pause marketing. Review recent templates and opt-outs. |
| `disconnected` | Autom8 unsubscribed and revoked tokens. The school still owns the Messaging account. | Reconnect only if the school asks. Export templates and opt-outs if not already handed over. |
| `action_required` | A machine-readable `reason` and `next_step` are set. | Follow the reason table. |

## Reasons and Meta errors

| Reason | Typical Meta signal | Next step |
| --- | --- | --- |
| `otp_not_received` | OTP / verification code / no auth code | Wait, retry once, offer voice call. Do not hammer resend. |
| `display_name_rejected` | Display name rejected | Match the signboard. Remove promotional words. Resubmit. |
| `two_step_pin_unknown` | Graph `133005`, `133006`, `133008`, `133009` | Disable two-step in WhatsApp Manager, or collect the existing PIN. |
| `number_banned` | Banned number | Do not retry. Escalate with the Meta session id. |
| `number_restricted` | `ACCOUNT_VIOLATION` or restriction | Resolve the policy issue in WhatsApp Manager. |
| `duplicate_number` | Same `phone_number_id` already bound to another org | Disconnect the other school first. Never share one number across two orgs. |
| `other_provider_coexistence` | Coexistence already held by another provider, or path E | School disconnects the other provider. If Meta still fails, escalate. |
| `webhook_subscription_failed` | `POST /{messaging-account-id}/subscribed_apps` failed | Autom8 retries and alerts. Check app subscription and advanced access. |
| `payment_method_required` | Billing missing on the school Messaging account | School admin adds the school’s own card. Autom8 does not attach a credit line. |
| `business_unverified` | Portfolio not verified | Finish verification with GST, Udyam, or trust documents. |
| `waba_not_approved` | Messaging account still pending | Wait for Meta approval before migration. |
| `previous_provider_routing` | Messages still arrive at the old provider | Old provider releases the number. Then confirm routing switched. |
| `signup_abandoned` | Embedded Signup `CANCEL` | Resume Connect WhatsApp. Do not start a second org for the same number. |
| `waba_partner_block` / `#3441034` | Not eligible to register or migrate | Remove the old partner under Assigned Partners. |
| `wa_consumer_account` | Number is on consumer WhatsApp | Delete the consumer account on the phone, then retry. |
| Permission `200` | Missing advanced access to `whatsapp_business_management` | App Review and advanced access must be granted before client accounts work. |

## Paths

- **A New number.** Default. v5 launch with WhatsApp Business app onboarding turned off.
- **B Coexistence.** Separate Embedded Signup configuration and `featureType=whatsapp_business_app_onboarding`. History sync must start within 24 hours if the school shares history.
- **C API only.** Warn that Business app access ends and chat history is not carried over.
- **D Provider migration.** Checklist first: business verified, Messaging account approved, payment method attached, two-step off. Then Template Migration API. Templates copy only between Messaging accounts in the same portfolio. Hold `waiting_for_routing_switch` until the old provider stops routing.
- **E Other coexistence.** Instructions first. Detect failure and escalate.
- **F Existing portfolio or Messaging account.** School picks the existing asset. Ownership stays with the school.
- **G Disconnect.** Unsubscribe Autom8, revoke tokens, export templates and opt-outs. Never delete the school’s Messaging account.

## Ownership checks

- Franchise: one Messaging account per legal entity.
- Company-owned chain: one Messaging account, several numbers mapped to branches.
- Shared number: map one `phone_number_id` to several branch keys.
- Number change: new `phone_number_id` under the same Messaging account. Templates stay. Connected proof is collected again for the new number.
