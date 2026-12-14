<section aria-labelledby="attendance-settings-heading" class="flex flex-col gap-3 rounded-lg border border-border p-4">
    <h2 id="attendance-settings-heading" class="text-base font-semibold">Attendance settings</h2>
    <p class="text-sm text-muted-foreground">Campus defaults for scanner behaviour and checkout pickup checks.</p>

    <form wire:submit="save" class="flex flex-col gap-3">
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Day mode</span>
            <select wire:model="mode" class="h-10 rounded-md border border-input bg-background px-3">
                @foreach ($modes as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Pickup verification on checkout</span>
            <select wire:model="pickupVerification" class="h-10 rounded-md border border-input bg-background px-3">
                @foreach ($pickupModes as $case)
                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                @endforeach
            </select>
        </label>

        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Debounce (seconds)</span>
            <input type="number" min="5" max="300" wire:model="debounceSeconds" class="h-10 rounded-md border border-input bg-background px-3">
        </label>

        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Offline clock skew limit (minutes)</span>
            <input type="number" min="60" max="10080" wire:model="offlineMaxSkewMinutes" class="h-10 rounded-md border border-input bg-background px-3">
        </label>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="requireInOutForHourlyFees" class="size-4 rounded border-input">
            <span>Force In/Out on preschool and daycare programmes when day mode is Present/Absent</span>
        </label>

        <div>
            <april:button type="submit" class="h-9">Save settings</april:button>
        </div>
    </form>
</section>