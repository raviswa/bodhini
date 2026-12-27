<div class="space-y-6">
    <section>
        <h2 class="text-lg font-semibold">New enquiry</h2>
        <p class="mt-1 text-sm text-muted-foreground">Track prospects from walk-ins, phone, website, and WhatsApp bot leads.</p>
        @can('create', \App\Models\AdmissionEnquiry::class)
            <form wire:submit="createEnquiry" class="mt-4 grid gap-4 md:grid-cols-2">
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="enquiry-contact-name">Contact name</label>
                    <input id="enquiry-contact-name" wire:model="contact_name" required class="h-10 rounded-md border border-input bg-background px-3 text-sm" />
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="enquiry-phone">Phone (E.164)</label>
                    <input id="enquiry-phone" wire:model="contact_phone" required class="h-10 rounded-md border border-input bg-background px-3 text-sm" />
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="enquiry-child">Child name</label>
                    <input id="enquiry-child" wire:model="child_name" class="h-10 rounded-md border border-input bg-background px-3 text-sm" />
                </div>
                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="enquiry-source">Source</label>
                    <select id="enquiry-source" wire:model="source" class="h-10 rounded-md border border-input bg-background px-3 text-sm">
                        @foreach ($sources as $sourceOption)
                            <option value="{{ $sourceOption->value }}">{{ $sourceOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-col gap-2 md:col-span-2">
                    <label class="text-sm font-medium" for="enquiry-notes">Notes</label>
                    <textarea id="enquiry-notes" wire:model="notes" rows="2" class="rounded-md border border-input bg-background px-3 py-2 text-sm"></textarea>
                </div>
                <div class="md:col-span-2">
                    <april:button type="submit">Save enquiry</april:button>
                </div>
            </form>
        @endcan
    </section>

    <april:card>
        <slot:title>Open pipeline</slot:title>
        <slot:content class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-muted-foreground">
                        <th class="p-2">Contact</th>
                        <th class="p-2">Child</th>
                        <th class="p-2">Source</th>
                        <th class="p-2">Status</th>
                        <th class="p-2">Follow-up</th>
                        <th class="p-2"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($enquiries as $enquiry)
                        <tr wire:key="enquiry-{{ $enquiry->id }}" class="border-b">
                            <td class="p-2">
                                <p class="font-medium">{{ $enquiry->contact_name }}</p>
                                <p class="text-muted-foreground">{{ $enquiry->contact_phone }}</p>
                            </td>
                            <td class="p-2">{{ $enquiry->child_name ?? '—' }}</td>
                            <td class="p-2">{{ $enquiry->source->label() }}</td>
                            <td class="p-2">
                                {{ $enquiry->status->label() }}
                                @if ($enquiry->stage_change_status === 'pending')
                                    <p class="text-xs text-muted-foreground">Stage change pending{{ $enquiry->stage_change_requested_stage ? ': '.$enquiry->stage_change_requested_stage : '' }}</p>
                                @elseif ($enquiry->stage_change_status === 'failed')
                                    <p class="text-xs text-muted-foreground">Stage change failed{{ $enquiry->stage_change_error ? ': '.$enquiry->stage_change_error : '' }}</p>
                                @elseif ($enquiry->stage_change_status === 'expired')
                                    <p class="text-xs text-muted-foreground">Stage change expired</p>
                                @endif
                            </td>
                            <td class="p-2">{{ $enquiry->follow_up_at?->format('d M Y') ?? '—' }}</td>
                            <td class="p-2">
                                @can('update', $enquiry)
                                    <select
                                        class="rounded-md border bg-background px-2 py-1 text-xs"
                                        wire:change="advanceStatus({{ $enquiry->id }}, $event.target.value)"
                                    >
                                        @foreach ($statuses as $statusOption)
                                            <option value="{{ $statusOption->value }}" @selected($enquiry->status === $statusOption)>{{ $statusOption->label() }}</option>
                                        @endforeach
                                    </select>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-4 text-muted-foreground">No enquiries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </slot:content>
    </april:card>
</div>