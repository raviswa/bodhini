<section aria-labelledby="program-fee-templates-heading" class="flex flex-col gap-3">
    <div class="flex items-center justify-between gap-3">
        <h2 id="program-fee-templates-heading" class="text-base font-semibold">Fee templates</h2>
        @if ($canManage)
            <april:button type="button" variant="outline" class="h-9" wire:click="openCreate">Add template</april:button>
        @endif
    </div>

    @if ($templates === [])
        <p class="border-y py-4 text-sm text-muted-foreground">No fee templates for this programme yet.</p>
    @else
        <ul class="divide-y border-y">
            @foreach ($templates as $template)
                <li wire:key="fee-template-{{ $template['id'] }}" class="flex min-h-11 items-center justify-between gap-3 py-3">
                    <div>
                        <p class="font-medium">{{ $template['name'] }}</p>
                        <p class="text-sm text-muted-foreground">{{ $template['kind'] }} · {{ $template['amount'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($showForm)
        <form wire:submit="save" class="flex flex-col gap-3 rounded-lg border border-border p-4">
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Name</span>
                <input type="text" wire:model="name" class="h-10 rounded-md border border-input bg-background px-3" required>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Kind</span>
                <select wire:model.live="feeKind" class="h-10 rounded-md border border-input bg-background px-3">
                    @foreach (App\Enums\ProgramFeeKind::cases() as $kind)
                        <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                    @endforeach
                </select>
            </label>
            @if ($feeKind === App\Enums\ProgramFeeKind::SessionPack->value)
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Sessions per pack</span>
                    <input type="number" min="1" wire:model="sessionsPerPack" class="h-10 rounded-md border border-input bg-background px-3" required>
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Pack price (paise)</span>
                    <input type="number" min="1" wire:model="amountPaise" class="h-10 rounded-md border border-input bg-background px-3" required>
                </label>
            @elseif ($feeKind === App\Enums\ProgramFeeKind::Term->value)
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Bill month (1–12)</span>
                    <input type="number" min="1" max="12" wire:model="termBillMonth" class="h-10 rounded-md border border-input bg-background px-3" required>
                </label>
            @elseif ($feeKind === App\Enums\ProgramFeeKind::HourlyExtended->value)
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Hourly rate (paise)</span>
                    <input type="number" wire:model="hourlyRatePaise" class="h-10 rounded-md border border-input bg-background px-3" min="1" required>
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Included minutes per day</span>
                    <input type="number" wire:model="includedMinutes" class="h-10 rounded-md border border-input bg-background px-3" min="0">
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Grace minutes</span>
                    <input type="number" wire:model="graceMinutes" class="h-10 rounded-md border border-input bg-background px-3" min="0">
                </label>
            @else
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Amount (paise)</span>
                    <input type="number" wire:model="amountPaise" class="h-10 rounded-md border border-input bg-background px-3" min="1" required>
                    <span class="text-xs text-muted-foreground">Enter whole paise (₹100 = 10000 paise).</span>
                </label>
            @endif
            <div class="flex gap-2">
                <april:button type="submit" class="h-10">Save</april:button>
                <april:button type="button" variant="ghost" class="h-10" wire:click="$set('showForm', false)">Cancel</april:button>
            </div>
        </form>
    @endif
</section>