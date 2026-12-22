<div>
    @if ($canManage)
        <section aria-labelledby="program-attendance-settings-heading" class="flex flex-col gap-3 rounded-lg border border-border p-4">
            <h2 id="program-attendance-settings-heading" class="text-base font-semibold">Attendance (this programme)</h2>
            <p class="text-sm text-muted-foreground">Overrides campus scanner defaults for this programme only.</p>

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
                    <span class="font-medium">Pickup verification</span>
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
                <april:button type="submit" class="h-9 w-fit">Save programme settings</april:button>
            </form>
        </section>
    @endif
</div>
