<section aria-labelledby="authorised-pickups-heading" class="flex flex-col gap-3">
    <div class="flex items-center justify-between gap-3">
        <h2 id="authorised-pickups-heading" class="text-base font-semibold">Authorised pickups</h2>
        @if ($canManage && $studentRecord !== null)
            <april:button type="button" variant="outline" class="h-9" wire:click="openCreate">Add pickup person</april:button>
        @endif
    </div>

    @if ($studentRecord === null)
        <p class="border-y py-4 text-sm text-muted-foreground">This learner is not enrolled at this campus.</p>
    @elseif ($pickups === [] && ! $showForm)
        <p class="border-y py-4 text-sm text-muted-foreground">No authorised pickup people yet.</p>
    @else
        <ul class="divide-y border-y">
            @foreach ($pickups as $pickup)
                <li wire:key="pickup-{{ $pickup['id'] }}" class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="font-medium">{{ $pickup['name'] }}</p>
                        <p class="text-sm text-muted-foreground">
                            @if ($pickup['relationship'])
                                {{ $pickup['relationship'] }}
                            @endif
                            @if ($pickup['phone'])
                                · {{ $pickup['phone'] }}
                            @endif
                        </p>
                        @if ($pickup['notes'])
                            <p class="text-sm text-muted-foreground">{{ $pickup['notes'] }}</p>
                        @endif
                    </div>
                    @if ($canManage || $canIssuePickupCard)
                        <div class="flex flex-wrap gap-2">
                            @if ($canIssuePickupCard && ! $pickup['has_active_card'])
                                <april:button type="button" variant="outline" class="h-9" wire:click="issuePickupCard({{ $pickup['id'] }})">Issue pickup QR</april:button>
                            @elseif ($pickup['has_active_card'])
                                <span class="text-xs text-muted-foreground self-center">Pickup QR active</span>
                            @endif
                            @if ($canManage)
                                <april:button type="button" variant="ghost" class="h-9" wire:click="openEdit({{ $pickup['id'] }})">Edit</april:button>
                                <april:button type="button" variant="ghost" class="h-9 text-destructive" wire:confirm="Remove {{ $pickup['name'] }}?" wire:click="delete({{ $pickup['id'] }})">Remove</april:button>
                            @endif
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="flex flex-col gap-3 rounded-lg border border-border p-4">
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Name</span>
                <input type="text" wire:model="name" class="h-10 rounded-md border border-input bg-background px-3" required>
                @error('name') <span class="text-destructive">{{ $message }}</span> @enderror
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Phone</span>
                <input type="text" wire:model="phone" class="h-10 rounded-md border border-input bg-background px-3">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Relationship</span>
                <input type="text" wire:model="relationship" class="h-10 rounded-md border border-input bg-background px-3" placeholder="e.g. Grandmother">
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Notes</span>
                <textarea wire:model="notes" rows="2" class="rounded-md border border-input bg-background px-3 py-2"></textarea>
            </label>
            <div class="flex gap-2">
                <april:button type="submit" class="h-10">Save</april:button>
                <april:button type="button" variant="ghost" class="h-10" wire:click="$set('showForm', false)">Cancel</april:button>
            </div>
        </form>
    @endif
</section>