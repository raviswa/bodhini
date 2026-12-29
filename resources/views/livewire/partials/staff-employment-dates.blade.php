{{-- The days a member of staff worked from and to. The caller passes $controlClasses. --}}
<div>
    <div class="grid gap-4 md:grid-cols-3">
        <div>
            <label for="employment_type" class="text-sm font-medium">Employment type</label>
            <select id="employment_type" wire:model="employmentType" required class="{{ $controlClasses }}" {{ field_error_bindings('employmentType') }}>
                @foreach (App\Enums\EmploymentType::cases() as $option)
                    <option value="{{ $option->value }}">{{ $option->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="employmentType" class="mt-1" />
        </div>
        <div>
            <label for="from_date" class="text-sm font-medium">From date</label>
            <input type="date" id="from_date" wire:model="fromDate" class="{{ $controlClasses }}" {{ field_error_bindings('fromDate') }}>
            <x-field-error name="fromDate" class="mt-1" />
        </div>
        <div>
            <label for="to_date" class="text-sm font-medium">To date</label>
            <input type="date" id="to_date" wire:model="toDate" class="{{ $controlClasses }}" {{ field_error_bindings('toDate') }}>
            <x-field-error name="toDate" class="mt-1" />
        </div>
    </div>
    <p class="mt-1 text-sm text-muted-foreground">The joining date and last working day shown on their experience certificate. Leave the to date empty while they still work here.</p>
</div>
