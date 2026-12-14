<section aria-labelledby="program-fee-discount-rules-heading" class="flex flex-col gap-3">
    <div class="flex items-center justify-between gap-3">
        <h2 id="program-fee-discount-rules-heading" class="text-base font-semibold">Discount rules</h2>
        @if ($canManage)
            <april:button type="button" variant="outline" class="h-9" wire:click="openCreate">Add rule</april:button>
        @endif
    </div>

    @if ($rules === [])
        <p class="border-y py-4 text-sm text-muted-foreground">No automatic discount rules for this programme.</p>
    @else
        <ul class="divide-y border-y">
            @foreach ($rules as $rule)
                <li class="py-3 text-sm" wire:key="discount-rule-{{ $rule['id'] }}">
                    <span class="font-medium">{{ $rule['name'] }}</span>
                    <span class="text-muted-foreground"> · {{ $rule['detail'] }}</span>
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
                <select wire:model="ruleKind" class="h-10 rounded-md border border-input bg-background px-3">
                    @foreach ($kinds as $kind)
                        <option value="{{ $kind->value }}">{{ $kind->label() }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">{{ $ruleKind === App\Enums\ProgramFeeDiscountRuleKind::PercentBps->value ? 'Basis points (100 = 1%)' : 'Amount (paise)' }}</span>
                <input type="number" min="1" wire:model="value" class="h-10 rounded-md border border-input bg-background px-3" required>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                <span class="font-medium">Template (optional)</span>
                <select wire:model="templateId" class="h-10 rounded-md border border-input bg-background px-3">
                    <option value="">All templates on programme</option>
                    @foreach ($templates as $template)
                        <option value="{{ $template->id }}">{{ $template->name }}</option>
                    @endforeach
                </select>
            </label>
            <april:button type="submit" class="h-9 w-fit">Save rule</april:button>
        </form>
    @endif
</section>