<section aria-labelledby="student-guardians-heading" class="flex flex-col gap-3">
    <h2 id="student-guardians-heading" class="text-base font-semibold">Parents and guardians</h2>

    @if ($guardians === [])
        <p class="border-y py-4 text-sm text-muted-foreground">No guardian is linked to this learner yet. Link them from the parent profile.</p>
    @else
        <ul class="divide-y border-y">
            @foreach ($guardians as $guardian)
                <li wire:key="guardian-{{ $guardian['parent_record_id'] }}" class="flex flex-col gap-2 py-4">
                    <div class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            @can('read parent')
                                <a href="{{ route('parents.show', $guardian['user_id']) }}" class="font-medium underline-offset-4 hover:underline">{{ $guardian['name'] }}</a>
                            @else
                                <p class="font-medium">{{ $guardian['name'] }}</p>
                            @endcan
                            <p class="text-sm text-muted-foreground">
                                @if ($guardian['phone'])
                                    {{ $guardian['phone'] }}
                                @endif
                                @if ($guardian['email'])
                                    · {{ $guardian['email'] }}
                                @endif
                            </p>
                        </div>
                        @if ($guardian['is_fee_payer'])
                            <span class="text-xs font-medium text-foreground">Fee payer</span>
                        @endif
                    </div>

                    @if ($canManage)
                        <div class="flex flex-col gap-3 text-sm">
                            <label class="flex flex-col gap-1">
                                <span class="text-muted-foreground">Relationship</span>
                                <input
                                    type="text"
                                    class="h-10 rounded-md border border-input bg-background px-3"
                                    value="{{ $guardian['relationship'] ?? '' }}"
                                    wire:change="saveRelationship({{ $guardian['parent_record_id'] }}, $event.target.value)"
                                >
                            </label>
                            <div class="flex flex-wrap gap-2">
                                @unless ($guardian['is_fee_payer'])
                                    <april:button type="button" variant="outline" class="h-9" wire:click="setFeePayer({{ $guardian['parent_record_id'] }})">
                                        Mark fee payer
                                    </april:button>
                                @endunless
                                <april:button type="button" variant="outline" class="h-9" wire:click="toggleConsent({{ $guardian['parent_record_id'] }}, '{{ App\Enums\GuardianConsentKind::PhotoOnId->value }}')">
                                    {{ $guardian['photo_consent'] ? 'Withdraw photo on ID consent' : 'Record photo on ID consent' }}
                                </april:button>
                                <april:button type="button" variant="outline" class="h-9" wire:click="toggleConsent({{ $guardian['parent_record_id'] }}, '{{ App\Enums\GuardianConsentKind::HealthShare->value }}')">
                                    {{ $guardian['health_consent'] ? 'Withdraw health share consent' : 'Record health share consent' }}
                                </april:button>
                            </div>
                        </div>
                    @else
                        <p class="text-sm text-muted-foreground">
                            @if ($guardian['relationship'])
                                {{ $guardian['relationship'] }}
                            @endif
                            @if ($guardian['photo_consent'])
                                · Photo on ID consented
                            @endif
                            @if ($guardian['health_consent'])
                                · Health sharing consented
                            @endif
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</section>