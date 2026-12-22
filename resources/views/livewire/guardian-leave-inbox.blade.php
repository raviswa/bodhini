<div class="space-y-6">
    @error('decision')
        <april:alert variant="destructive">
            <slot:title>The absence request did not change</slot:title>
            <slot:description>{{ $message }}</slot:description>
        </april:alert>
    @enderror

    <april:card>
        <slot:title>Waiting for an answer</slot:title>
        <slot:description>Parents file these on the family attendance page. Accepting writes informed leave on the register for days that have started.</slot:description>
        <slot:content class="space-y-3">
            @forelse ($pending as $leave)
                <div class="rounded-lg border p-4" wire:key="guardian-leave-{{ $leave->id }}">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div class="space-y-1">
                            <p class="font-medium">{{ $leave->studentRecord?->user?->name ?? 'Unnamed student' }}</p>
                            @if (filled($leave->note))
                                <p class="text-sm text-muted-foreground">{{ $leave->note }}</p>
                            @endif
                        </div>
                        <span class="inline-flex w-fit items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold">Pending</span>
                    </div>

                    <dl class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-medium text-muted-foreground">Days away</dt>
                            <dd class="text-sm">{{ $leave->rangeLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted-foreground">Guardian phone</dt>
                            <dd class="text-sm">{{ $leave->guardian_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-muted-foreground">Class teacher</dt>
                            <dd class="text-sm">{{ $leave->assignedTeacher?->name ?? 'Campus office' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <april:button type="button" size="sm" wire:click="confirmLeave({{ $leave->id }})" wire:loading.attr="disabled">
                            <x-lucide-check class="mr-1 size-4" /> Accept
                        </april:button>
                        <april:button type="button" variant="outline" size="sm" wire:click="rejectLeave({{ $leave->id }})" wire:loading.attr="disabled">
                            <x-lucide-x class="mr-1 size-4" /> Reject
                        </april:button>
                    </div>
                </div>
            @empty
                <x-empty-state icon="lucide-inbox" title="No absence requests waiting" description="Requests guardians send from the family attendance page appear here." />
            @endforelse
        </slot:content>
    </april:card>

    @if ($recent->isNotEmpty())
        <april:card>
            <slot:title>Recently answered</slot:title>
            <slot:content class="space-y-3">
                @foreach ($recent as $leave)
                    <div class="flex items-center justify-between gap-3 rounded-lg border p-3 text-sm" wire:key="guardian-leave-done-{{ $leave->id }}">
                        <span>{{ $leave->studentRecord?->user?->name ?? 'Unnamed student' }} · {{ $leave->rangeLabel() }}</span>
                        <span class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold">{{ ucfirst($leave->status->value) }}</span>
                    </div>
                @endforeach
            </slot:content>
        </april:card>
    @endif
</div>