<form wire:submit="save" class="flex max-w-xl flex-col gap-4" aria-label="Subscription">
    @php
        $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
    @endphp

    <div>
        <label for="subscription-status" class="text-sm text-muted-foreground">Status</label>
        <select id="subscription-status" wire:model="status" class="{{ $controlClasses }}" {{ field_error_bindings('status') }}>
            @foreach ($statuses as $option)
                <option value="{{ $option->value }}">{{ $option->label() }}</option>
            @endforeach
        </select>
        <x-field-error name="status" class="mt-1" />
    </div>
    <div>
        <label for="subscription-trial-ends" class="text-sm text-muted-foreground">Trial ends</label>
        <input id="subscription-trial-ends" type="date" wire:model="trialEndsAt" class="{{ $controlClasses }}" {{ field_error_bindings('trialEndsAt') }}>
        <p class="mt-1 text-xs text-muted-foreground">Required while the organization is on a trial. Changing the date does not change the status.</p>
        <x-field-error name="trialEndsAt" class="mt-1" />
    </div>
    <div>
        <label for="subscription-plan-code" class="text-sm text-muted-foreground">Plan code</label>
        <input id="subscription-plan-code" type="text" wire:model="planCode" class="{{ $controlClasses }}" {{ field_error_bindings('planCode') }} placeholder="e.g. starter">
        <x-field-error name="planCode" class="mt-1" />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="subscription-max-campuses" class="text-sm text-muted-foreground">Max campuses</label>
            <input id="subscription-max-campuses" type="number" min="1" wire:model="maxCampuses" class="{{ $controlClasses }}" {{ field_error_bindings('maxCampuses') }} placeholder="Unlimited">
            <x-field-error name="maxCampuses" class="mt-1" />
        </div>
        <div>
            <label for="subscription-max-children" class="text-sm text-muted-foreground">Max children</label>
            <input id="subscription-max-children" type="number" min="1" wire:model="maxChildren" class="{{ $controlClasses }}" {{ field_error_bindings('maxChildren') }} placeholder="Unlimited">
            <x-field-error name="maxChildren" class="mt-1" />
        </div>
    </div>
    <div class="flex justify-end">
        <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="save">Save subscription</april:button>
    </div>
</form>
