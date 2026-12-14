<section aria-labelledby="student-programme-fees-heading" class="flex flex-col gap-3">
    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
        <h2 id="student-programme-fees-heading" class="text-base font-semibold">Programme fees</h2>
        <p class="text-sm text-muted-foreground">
            Balance owed:
            <span class="font-medium text-foreground">₹{{ number_format($owedPaise / 100, 2) }}</span>
        </p>
    </div>

    @if ($studentRecord === null)
        <p class="border-y py-4 text-sm text-muted-foreground">This learner is not enrolled at this campus.</p>
    @else
        <div class="flex flex-wrap gap-2">
            @if ($canRecordPayment)
                <april:button type="button" variant="outline" class="h-9" wire:click="openPayment">Record payment</april:button>
            @endif
            @if ($canPostCharges)
                <april:button type="button" variant="outline" class="h-9" wire:click="openDiscount">Post discount</april:button>
            @endif
        </div>

        @if ($showPaymentForm)
            <form wire:submit="recordPayment" class="flex flex-col gap-3 rounded-lg border border-border p-4">
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Amount (₹)</span>
                    <input type="number" step="0.01" min="0.01" wire:model="paymentRupees" class="h-10 rounded-md border border-input bg-background px-3" required>
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Method</span>
                    <select wire:model="paymentMethod" class="h-10 rounded-md border border-input bg-background px-3">
                        <option value="UPI">UPI</option>
                        <option value="Cash">Cash</option>
                        <option value="Bank transfer">Bank transfer</option>
                        <option value="Card">Card</option>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Reference (optional)</span>
                    <input type="text" wire:model="paymentReference" class="h-10 rounded-md border border-input bg-background px-3" placeholder="UTR, receipt no.">
                </label>
                <div class="flex gap-2">
                    <april:button type="submit" class="h-10">Save payment</april:button>
                    <april:button type="button" variant="ghost" class="h-10" wire:click="$set('showPaymentForm', false)">Cancel</april:button>
                </div>
            </form>
        @endif

        @if ($showDiscountForm)
            <form wire:submit="postDiscount" class="flex flex-col gap-3 rounded-lg border border-border p-4">
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Discount amount (₹)</span>
                    <input type="number" step="0.01" min="0.01" wire:model="discountRupees" class="h-10 rounded-md border border-input bg-background px-3" required>
                </label>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="font-medium">Reason</span>
                    <input type="text" wire:model="discountDescription" class="h-10 rounded-md border border-input bg-background px-3" required>
                </label>
                <div class="flex gap-2">
                    <april:button type="submit" class="h-10">Post discount</april:button>
                    <april:button type="button" variant="ghost" class="h-10" wire:click="$set('showDiscountForm', false)">Cancel</april:button>
                </div>
            </form>
        @endif

        @if ($canPostCharges && $chargeOptions !== [])
            <form wire:submit="postTemplateCharge" class="flex flex-col gap-3 rounded-lg border border-dashed border-border p-4">
                <p class="text-sm font-medium">Charge from programme template</p>
                <label class="flex flex-col gap-1 text-sm">
                    <span class="text-muted-foreground">Programme place</span>
                    <select wire:model.live="chargeParticipationId" class="h-10 rounded-md border border-input bg-background px-3" required>
                        <option value="">Choose…</option>
                        @foreach ($chargeOptions as $option)
                            <option value="{{ $option['participation_id'] }}">{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($chargeParticipationId)
                    <label class="flex flex-col gap-1 text-sm">
                        <span class="text-muted-foreground">Template</span>
                        <select wire:model="chargeTemplateId" class="h-10 rounded-md border border-input bg-background px-3" required>
                            <option value="">Choose…</option>
                            @foreach (collect($chargeOptions)->firstWhere('participation_id', $chargeParticipationId)['templates'] ?? [] as $template)
                                <option value="{{ $template['id'] }}">{{ $template['label'] }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <april:button type="submit" variant="outline" class="h-10 w-fit">Post charge</april:button>
            </form>
        @endif

        @if ($entries === [])
            <p class="border-y py-4 text-sm text-muted-foreground">No programme fee ledger lines yet.</p>
        @else
            <ul class="divide-y border-y text-sm">
                @foreach ($entries as $entry)
                    <li wire:key="fee-entry-{{ $entry['id'] }}" class="flex flex-col gap-1 py-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-medium">{{ $entry['description'] }}</p>
                            <p class="text-muted-foreground">{{ $entry['effective_on'] }} · {{ $entry['type'] }}</p>
                        </div>
                        <p class="font-medium tabular-nums">{{ $entry['amount'] }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</section>