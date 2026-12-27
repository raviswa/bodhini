<div class="space-y-6" @if ($activeSession && !$activeSession->callback_received_at) wire:poll.5s @endif>
    <april:card>
        <slot:title>Connection status</slot:title>
        <slot:content class="space-y-3 text-sm">
            <p class="font-medium">{{ $connection->state->label() }}</p>
            @if ($currentWhatsappNumber)
                <p>WhatsApp number: {{ $currentWhatsappNumber }}</p>
            @else
                <p>No WhatsApp number is linked to this school.</p>
            @endif
            @if ($connection->messaging_account_id)
                <p class="text-muted-foreground">Messaging account: {{ $connection->messaging_account_id }}</p>
            @endif
            @if ($connection->autom8_tenant_id)
                <p class="text-muted-foreground">Autom8 tenant: {{ $connection->autom8_tenant_id }}</p>
            @endif
            @if ($connection->state === \App\Enums\WhatsappConnectionState::NotLinked)
                <p>This school is not linked to an Autom8 WhatsApp tenant.</p>
            @endif
            @if ($connection->path === 'link_existing')
                <p>Linked to the existing Autom8 number. Embedded Signup and number migration were not used.</p>
            @endif
            @if ($connection->reason)
                <p>Reason: {{ $connection->reason }}</p>
            @endif
            @if ($connection->next_step)
                <p class="text-muted-foreground">{{ $connection->next_step }}</p>
            @endif
            @if (($connection->phone_numbers ?? []) !== [] && !$connection->test_send_succeeded)
                <p>Send a connection test to the configured test number. This does not message a parent.</p>
                @can('connect', $orgChannel)
                    <april:button type="button" variant="outline" wire:click="sendTestMessage" wire:loading.attr="disabled" wire:target="sendTestMessage">
                        Send connection test
                    </april:button>
                @endcan
            @endif
            <p class="text-muted-foreground">Autom8 is the source of truth. This page mirrors that status. Connected requires a successful test send and a received webhook.</p>
            <ul class="list-disc space-y-1 pl-5">
                @foreach (($connection->checklist ?? []) as $item)
                    <li>{{ ($item['done'] ?? false) ? 'Done' : 'Open' }}: {{ str_replace('_', ' ', (string) ($item['id'] ?? '')) }}</li>
                @endforeach
            </ul>
            <dl class="grid gap-2 sm:grid-cols-2">
                <div><dt class="text-muted-foreground">Templates approved</dt><dd>{{ $connection->template_counts['approved'] ?? 0 }}</dd></div>
                <div><dt class="text-muted-foreground">Templates pending</dt><dd>{{ $connection->template_counts['pending'] ?? 0 }}</dd></div>
                <div><dt class="text-muted-foreground">Templates rejected</dt><dd>{{ $connection->template_counts['rejected'] ?? 0 }}</dd></div>
                <div><dt class="text-muted-foreground">Quality rating</dt><dd>{{ $connection->quality_rating ?: 'Not rated yet' }}</dd></div>
                <div><dt class="text-muted-foreground">Messaging limit</dt><dd>{{ $connection->messaging_limit_tier ?: 'Not reported yet' }}</dd></div>
                <div><dt class="text-muted-foreground">Business verification</dt><dd>{{ $connection->business_verification_complete ? 'Complete' : 'Not complete' }}</dd></div>
            </dl>
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Enquiry QR</slot:title>
        <slot:content class="space-y-4 text-sm">
            <p class="text-muted-foreground">Each WhatsApp number has an Enquiry QR. A parent can scan it to open chat on that number and start an enquiry.</p>
            @forelse ($enquiryQrs as $enquiryQr)
                <div class="flex flex-col gap-3 rounded-lg border p-4 sm:flex-row sm:items-start">
                    <img src="{{ $enquiryQr['qr_data_uri'] }}" alt="Enquiry QR for {{ $enquiryQr['label'] }} {{ $enquiryQr['display_number'] }}" class="h-40 w-40 rounded-md border bg-white p-2">
                    <div class="space-y-2">
                        <p class="font-medium">{{ $enquiryQr['label'] }}</p>
                        <p>{{ $enquiryQr['display_number'] }}</p>
                        <p><a href="{{ $enquiryQr['click_url'] }}" target="_blank" rel="noopener" class="text-sky-600 underline">{{ $enquiryQr['click_url'] }}</a></p>
                        <a href="{{ $enquiryQr['qr_data_uri'] }}" download="{{ $enquiryQr['download_name'] }}" class="inline-flex text-sky-600 underline">Download Enquiry QR</a>
                    </div>
                </div>
            @empty
                <p class="text-muted-foreground">Connect a WhatsApp number to get an Enquiry QR for that number.</p>
            @endforelse
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Before you connect</slot:title>
        <slot:content class="list-disc space-y-2 pl-5 text-sm text-muted-foreground">
            <li>The school’s own Meta business portfolio owns the Messaging account and the payment method. Autom8 only receives access.</li>
            <li>Dedicated WhatsApp number, or Business App number with coexistence ready.</li>
            <li>GST / Udyam / Trust certificate for Meta business verification.</li>
            <li>Display name matches the school signboard. You are an admin of the school’s Meta business portfolio.</li>
            <li>Payment method ready to add on Meta. The school pays Meta directly.</li>
        </slot:content>
    </april:card>

    @if ($currentWhatsappNumber)
        <april:card>
            <slot:title>Change WhatsApp number</slot:title>
            <slot:content class="space-y-4">
                <p class="text-sm text-muted-foreground">The school can move to a different WABA API number. Changing the number unlinks {{ $currentWhatsappNumber }} from Bodhini. An existing Autom8 number stays on Autom8. After that, link another existing Autom8 number or connect a new WABA API number.</p>
                @can('connect', $orgChannel)
                    <april:button type="button" variant="outline" wire:click="changeWhatsappNumber" wire:confirm="Change the WhatsApp number for this school? {{ $currentWhatsappNumber }} will be unlinked from Bodhini." wire:loading.attr="disabled" wire:target="changeWhatsappNumber">
                        Change WhatsApp number
                    </april:button>
                @endcan
            </slot:content>
        </april:card>
    @endif

    <april:card>
        <slot:title>Link an existing Autom8 number</slot:title>
        <slot:content class="space-y-4">
            <p class="text-sm text-muted-foreground">Use this when the school already has a WhatsApp number on Autom8. Linking keeps that number. It does not start Embedded Signup and it does not migrate the number.</p>
            @can('connect', $orgChannel)
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="autom8-tenant-id">Autom8 tenant id</label>
                    <input id="autom8-tenant-id" wire:model="autom8_tenant_id" class="h-10 max-w-xl rounded-md border border-input bg-background px-3 text-sm" {{ field_error_bindings('autom8_tenant_id') }}>
                    <x-field-error name="autom8_tenant_id" />
                </div>
                <april:button type="button" wire:click="linkExisting" wire:loading.attr="disabled" wire:target="linkExisting">
                    Link existing number
                </april:button>
            @else
                <p class="text-sm text-muted-foreground">You need organization manage access and the WhatsApp connect permission.</p>
            @endcan
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Connect WhatsApp</slot:title>
        <slot:content class="space-y-4">
            <p class="text-sm text-muted-foreground">Connect WhatsApp starts Meta Embedded Signup for a new setup. Do not use it for a number that is already live on Autom8.</p>
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="sender-scope">Which number are you connecting?</label>
                <select id="sender-scope" wire:model.live="sender_scope" class="h-10 max-w-md rounded-md border border-input bg-background px-3 text-sm">
                    <option value="org">Organization default (all campuses fallback)</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}">Campus: {{ $campus->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="onboarding-path">How should this number be connected?</label>
                <select id="onboarding-path" wire:model.live="onboarding_path" class="h-10 max-w-xl rounded-md border border-input bg-background px-3 text-sm">
                    <option value="A">A. New number</option>
                    <option value="B">B. Keep the WhatsApp Business app active (coexistence)</option>
                    <option value="C">C. Move a Business app number to API only</option>
                    <option value="D">D. Migrate a number already on Cloud API with another provider</option>
                    <option value="E">E. Number is in another provider’s coexistence</option>
                    <option value="F">F. Use an existing portfolio or Messaging account</option>
                </select>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="ownership-model">Organization type</label>
                <select id="ownership-model" wire:model="ownership_model" class="h-10 max-w-md rounded-md border border-input bg-background px-3 text-sm">
                    <option value="company_owned">Company-owned chain: one Messaging account, numbers mapped to branches</option>
                    <option value="franchise">Franchise: one Messaging account per legal entity</option>
                </select>
            </div>

            @if ($onboarding_path === 'C')
                <april:alert variant="warning">API-only onboarding ends WhatsApp Business app access. Chat history is not carried over.</april:alert>
            @endif
            @if ($onboarding_path === 'D')
                <april:alert>Migration needs a verified business, an approved Messaging account, a payment method on the school account, and two-step verification turned off. Templates move with the Template Migration API. Until the previous provider stops routing, status stays waiting for routing switch.</april:alert>
            @endif
            @if ($onboarding_path === 'E')
                <april:alert variant="warning">Disconnect coexistence with the other provider first. If Meta still refuses, support will take the case.</april:alert>
            @endif

            @php($channel = $selectedChannel)
            <div class="rounded-lg border p-4 text-sm">
                <p class="font-medium">Channel: {{ $channel->status->label() }}</p>
                @if ($channel->display_phone_number)
                    <p class="mt-1 text-muted-foreground">{{ $channel->display_phone_number }}</p>
                @endif
            </div>

            <x-display-validation-errors />

            @can('connect', $channel)
                <div class="flex flex-wrap gap-2">
                    @if ($connection->state !== \App\Enums\WhatsappConnectionState::Connected)
                        <april:button type="button" wire:click="startConnect" wire:loading.attr="disabled" wire:target="startConnect">
                            Connect WhatsApp
                        </april:button>
                    @endif
                    <april:button type="button" variant="outline" wire:click="disconnectWhatsapp" wire:confirm="Disconnect Autom8 from this school? The Messaging account stays with the school." wire:loading.attr="disabled" wire:target="disconnectWhatsapp">
                        Disconnect Autom8
                    </april:button>
                </div>
            @else
                <p class="text-sm text-muted-foreground">You need organization manage access and the WhatsApp connect permission.</p>
            @endcan

            @if ($disconnect_export)
                <p class="text-sm">Export ready for the school. Templates: {{ count($disconnect_export['templates'] ?? []) }}. Opt-outs: {{ count($disconnect_export['opt_outs'] ?? []) }}. The Messaging account was not deleted.</p>
            @endif
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Guardian marketing status</slot:title>
        <slot:content class="space-y-4 text-sm">
            <p class="text-muted-foreground">Bodhini can send consent evidence to Autom8. It cannot override an opt-out. Only the guardian can opt back in.</p>
            @can('connect', $selectedChannel)
                <div class="grid gap-2 sm:grid-cols-2">
                    <div>
                        <label class="text-sm font-medium" for="consent-phone">Guardian phone</label>
                        <input id="consent-phone" wire:model="consent_phone" class="mt-1 h-10 w-full rounded-md border border-input bg-background px-3 text-sm" {{ field_error_bindings('consent_phone') }}>
                        <x-field-error name="consent_phone" />
                    </div>
                    <div>
                        <label class="text-sm font-medium" for="consent-form">Form id</label>
                        <input id="consent-form" wire:model="consent_form_id" class="mt-1 h-10 w-full rounded-md border border-input bg-background px-3 text-sm" {{ field_error_bindings('consent_form_id') }}>
                        <x-field-error name="consent_form_id" />
                    </div>
                </div>
                <x-display-validation-errors errorBag="consent" />
                <april:button type="button" wire:click="captureConsent">Send consent evidence</april:button>
            @endcan
            <div class="relative overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="py-2 pr-3">Guardian</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2 pr-3">Source</th>
                            <th class="py-2 pr-3">Timestamp</th>
                            <th class="py-2 pr-3">Last delivery</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($guardianStatuses as $row)
                            <tr>
                                <td class="py-2 pr-3">{{ $row['name'] }} · {{ $row['phone'] }}</td>
                                <td class="py-2 pr-3">{{ str_replace('_', ' ', $row['status']) }}</td>
                                <td class="py-2 pr-3">{{ $row['source'] ?: '—' }}</td>
                                <td class="py-2 pr-3">{{ $row['captured_at'] ?: '—' }}</td>
                                <td class="py-2 pr-3">{{ $row['last_delivery_status'] ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td class="py-2" colspan="5">No guardians with a phone number yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </slot:content>
    </april:card>

    @php($channel = $selectedChannel)
    @if ($channel->canSendMessages() && $channel->marketing_module_enabled)
        <april:card>
            <slot:title>Marketing module</slot:title>
            <slot:content class="space-y-3 text-sm">
                <p class="text-muted-foreground">Sync opted-in guardians (marketing consent only). Campaigns stay in Bodhini and send through Autom8 partner APIs.</p>
                <x-display-validation-errors errorBag="marketing" />
                @can('sendBroadcasts', $channel)
                    <div class="flex flex-wrap gap-2">
                        <april:button type="button" variant="outline" wire:click="syncMarketingAudience" wire:loading.attr="disabled" wire:target="syncMarketingAudience">Sync audience</april:button>
                        <april:button-link href="{{ route('organizations.marketing', $organization) }}" variant="outline">Open marketing</april:button-link>
                    </div>
                @endcan
            </slot:content>
        </april:card>
    @endif

    @if ($activeSession)
        <april:card>
            <slot:title>Finish setup</slot:title>
            <slot:content class="space-y-3 text-sm">
                @if ($activeSession->callback_received_at)
                    <p>Meta signup finished. Claim credentials once to store encrypted keys in Bodhini. The number is not connected until Autom8 records a test send and a webhook.</p>
                    <april:button type="button" wire:click="claimCredentials">Complete connection</april:button>
                @else
                    <p>Waiting for Meta Embedded Signup to finish. You can resume if the window was closed midway.</p>
                    @if ($activeSession->connect_url)
                        <p><a href="{{ $activeSession->connect_url }}" target="_blank" rel="noopener" class="text-sky-600 underline">Re-open connect page</a></p>
                    @endif
                @endif
            </slot:content>
        </april:card>
    @endif

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('open-autom8-connect', ({ url }) => {
                if (url) {
                    window.open(url, '_blank', 'noopener,noreferrer');
                }
            });
        });
    </script>
</div>
