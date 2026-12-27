<div class="space-y-6">
    <april:card>
        <slot:title>Sender</slot:title>
        <slot:content class="space-y-4 text-sm">
            <p class="text-muted-foreground">Marketing stays in Bodhini. Autom8 delivers the WhatsApp message. An opt-out at any campus blocks marketing to that phone for the whole organization.</p>
            <div class="flex flex-col gap-2">
                <label class="text-sm font-medium" for="marketing-sender-scope">Which number should send?</label>
                <select id="marketing-sender-scope" wire:model.live="sender_scope" class="h-10 max-w-md rounded-md border border-input bg-background px-3 text-sm">
                    <option value="org">Organization default</option>
                    @foreach ($campuses as $campus)
                        <option value="{{ $campus->id }}">Campus: {{ $campus->name }}</option>
                    @endforeach
                </select>
            </div>
            <p>
                Channel: {{ $channel->status->label() }}
                @if ($channel->display_phone_number)
                    · {{ $channel->display_phone_number }}
                @endif
            </p>
            @if (!$canSend)
                <april:alert>
                    <slot:title>This sender cannot market yet</slot:title>
                    <slot:description>Connect the campus WhatsApp number, then return here. The organization default stays unused while the live number is mapped to a campus.</slot:description>
                </april:alert>
            @endif
            @if ($quietHours)
                <april:alert variant="warning">
                    <slot:title>Quiet hours</slot:title>
                    <slot:description>Marketing messages wait until 08:00. Quiet hours run from 21:00 to 08:00.</slot:description>
                </april:alert>
            @endif
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Marketing template</slot:title>
        <slot:content class="space-y-3 text-sm">
            <p class="text-muted-foreground">Campaigns send the Meta template <span class="font-medium">announcement_broadcast</span>. Submit it once, then wait for approval. Utility templates cannot carry a marketing campaign.</p>
            @if ($template)
                <p>
                    Status: {{ $template->status->value }}
                    · {{ $template->category->value }}
                    @if ($template->template_name)
                        · {{ $template->template_name }}
                    @endif
                </p>
            @else
                <p>No marketing template has been submitted for this sender yet.</p>
            @endif
            @can('manageTemplates', $channel)
                <div class="flex flex-wrap gap-2">
                    <april:button type="button" wire:click="submitMarketingTemplate" wire:loading.attr="disabled" wire:target="submitMarketingTemplate">
                        Submit marketing template
                    </april:button>
                    <april:button type="button" variant="outline" wire:click="refreshMarketingTemplate" wire:loading.attr="disabled" wire:target="refreshMarketingTemplate">
                        Refresh template status
                    </april:button>
                </div>
            @endcan
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Consent</slot:title>
        <slot:content class="space-y-3 text-sm">
            <p class="text-muted-foreground">A marketing send needs a recorded opt-in. Unknown consent is not enough. Guardians opt back in only on WhatsApp.</p>
            <dl class="grid gap-2 sm:grid-cols-3">
                <div><dt class="text-muted-foreground">Opted in</dt><dd>{{ $consentCounts['opted_in'] }}</dd></div>
                <div><dt class="text-muted-foreground">Opted out</dt><dd>{{ $consentCounts['opted_out'] }}</dd></div>
                <div><dt class="text-muted-foreground">Campus audience</dt><dd>{{ $optedInCount }}</dd></div>
            </dl>
            @if ($audience)
                <p>
                    Last audience sync: {{ $audience->last_contact_count }} contacts
                    @if ($audience->last_synced_at)
                        · {{ $audience->last_synced_at->timezone($organization->timezone ?: 'Asia/Kolkata')->toDayDateTimeString() }}
                    @endif
                </p>
            @else
                <p>No audience has been synced for this sender yet.</p>
            @endif
            <x-display-validation-errors errorBag="marketing" />
            @can('sendBroadcasts', $channel)
                <april:button type="button" variant="outline" wire:click="syncAudience" wire:loading.attr="disabled" wire:target="syncAudience">
                    Sync audience
                </april:button>
            @endcan
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Send a campaign</slot:title>
        <slot:content class="space-y-4 text-sm">
            <p class="text-muted-foreground">The first live campaign goes only to staff of this campus. Later campaigns go to guardians who opted in. Unknown consent is never treated as opted in.</p>
            @can('sendBroadcasts', $channel)
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="marketing-headline">Headline</label>
                    <input id="marketing-headline" wire:model="headline" class="h-10 max-w-xl rounded-md border border-input bg-background px-3 text-sm" {{ field_error_bindings('headline') }}>
                    <x-field-error name="headline" />
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="marketing-body">Message</label>
                    <textarea id="marketing-body" wire:model="body" rows="4" class="max-w-xl rounded-md border border-input bg-background px-3 py-2 text-sm" {{ field_error_bindings('body') }}></textarea>
                    <x-field-error name="body" />
                </div>
                @if ($confirming && is_array($sendPreview))
                    <dl class="grid gap-2 sm:grid-cols-2">
                        <div><dt class="text-muted-foreground">Audience</dt><dd>{{ $sendPreview['staff_only'] ? 'Staff only' : 'Opted-in guardians' }} · {{ $sendPreview['audience_size'] }}</dd></div>
                        <div><dt class="text-muted-foreground">Excluded for consent</dt><dd>{{ $sendPreview['excluded_consent'] }}</dd></div>
                        <div><dt class="text-muted-foreground">Excluded for quiet hours</dt><dd>{{ $sendPreview['excluded_quiet_hours'] }}</dd></div>
                        <div><dt class="text-muted-foreground">Excluded for weekly cap</dt><dd>{{ $sendPreview['excluded_caps'] }}</dd></div>
                        <div><dt class="text-muted-foreground">Estimated cost</dt><dd>₹{{ number_format((float) $sendPreview['estimated_cost_inr'], 2) }}</dd></div>
                    </dl>
                    <div class="flex flex-wrap gap-2">
                        <april:button type="button" wire:click="sendBroadcast" wire:loading.attr="disabled" wire:target="sendBroadcast">
                            Confirm send
                        </april:button>
                        <april:button type="button" variant="outline" wire:click="cancelPreview">
                            Back
                        </april:button>
                    </div>
                @else
                    <april:button type="button" wire:click="previewBroadcast" wire:loading.attr="disabled" wire:target="previewBroadcast">
                        Review send
                    </april:button>
                @endif
                <april:button type="button" variant="outline" wire:click="cancelScheduledSends" wire:confirm="Cancel marketing messages that have not left yet?" wire:loading.attr="disabled" wire:target="cancelScheduledSends">
                    Cancel scheduled sends
                </april:button>
            @else
                <p class="text-muted-foreground">You need permission to send WhatsApp broadcasts.</p>
            @endcan
        </slot:content>
    </april:card>

    <april:card>
        <slot:title>Usage this week</slot:title>
        <slot:content class="space-y-3 text-sm">
            <p class="text-muted-foreground">The school pays Meta. This is the Autom8 delivery count for the last seven days.</p>
            @if ($usage === null)
                <p>Usage is unavailable until this sender is connected.</p>
            @else
                <div class="relative overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead>
                            <tr>
                                <th class="py-2 pr-3">Campus</th>
                                <th class="py-2 pr-3">Marketing</th>
                                <th class="py-2 pr-3">Utility</th>
                                <th class="py-2 pr-3">Failed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($usage['rows'] ?? []) as $row)
                                <tr>
                                    <td class="py-2 pr-3">{{ $row['campus_key'] ?? 'org' }}</td>
                                    <td class="py-2 pr-3">{{ $row['marketing'] ?? 0 }}</td>
                                    <td class="py-2 pr-3">{{ $row['utility'] ?? 0 }}</td>
                                    <td class="py-2 pr-3">{{ $row['failed'] ?? 0 }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="py-2" colspan="4">No deliveries recorded this week.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </slot:content>
    </april:card>
</div>
