<div class="space-y-6">
    @error('handoff')
        <april:alert variant="destructive">
            <slot:title>The reply was not sent</slot:title>
            <slot:description>{{ $message }}</slot:description>
        </april:alert>
    @enderror

    <april:card>
        <slot:title>Waiting for a person</slot:title>
        <slot:description>Guardians who asked on WhatsApp to talk to someone. Your reply goes into their chat.</slot:description>
        <slot:content class="space-y-3">
            @forelse ($open as $handoff)
                <div class="rounded-lg border p-4" wire:key="handoff-{{ $handoff->id }}">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div class="space-y-1">
                            <p class="font-medium">{{ $handoff->guardian_phone }}</p>
                            @if ($handoff->studentRecord?->user?->name)
                                <p class="text-sm text-muted-foreground">About {{ $handoff->studentRecord->user->name }}</p>
                            @endif
                            @if (filled($handoff->reason))
                                <p class="text-sm text-muted-foreground">Reason: {{ $handoff->reason }}</p>
                            @endif
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold">{{ $handoff->status->label() }}</span>
                    </div>

                    <form wire:submit="reply({{ $handoff->id }})" class="mt-4 flex flex-col gap-2">
                        <april:label for="handoff-reply-{{ $handoff->id }}">Your reply</april:label>
                        <april:textarea id="handoff-reply-{{ $handoff->id }}" wire:model="replies.{{ $handoff->id }}" rows="2" />
                        <x-field-error name="replies.{{ $handoff->id }}" />
                        <div class="flex flex-wrap gap-2">
                            <april:button type="submit" size="sm" wire:loading.attr="disabled">
                                <x-lucide-send class="mr-1 size-4" /> Send reply
                            </april:button>
                            @if ($handoff->student_record_id === null)
                                @can('create', \App\Models\AdmissionEnquiry::class)
                                    <april:button type="button" size="sm" variant="secondary" wire:click="recordAsAdmissionEnquiry({{ $handoff->id }})" wire:loading.attr="disabled">
                                        Record as admission enquiry
                                    </april:button>
                                @endcan
                            @endif
                        </div>
                    </form>
                </div>
            @empty
                <x-empty-state icon="lucide-message-circle" title="Nobody is waiting" description="Requests to talk to a person appear here." />
            @endforelse
        </slot:content>
    </april:card>

    @if ($answered->isNotEmpty())
        <april:card>
            <slot:title>Recently answered</slot:title>
            <slot:content class="space-y-3">
                @foreach ($answered as $handoff)
                    <div class="rounded-lg border p-3 text-sm" wire:key="handoff-done-{{ $handoff->id }}">
                        <p class="font-medium">{{ $handoff->guardian_phone }} · {{ school_time($handoff->answered_at)?->format('j M Y') }}</p>
                        <p class="text-muted-foreground">{{ $handoff->staff_reply }}</p>
                    </div>
                @endforeach
            </slot:content>
        </april:card>
    @endif
</div>