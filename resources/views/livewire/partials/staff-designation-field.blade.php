<div class="max-w-sm">
    <label for="designation" class="text-sm font-medium">Designation</label>
    <select id="designation" wire:model="designation" required class="{{ $controlClasses }}" {{ field_error_bindings('designation') }}>
        @foreach ($designations as $option)
            <option value="{{ $option->value }}">{{ $option->label() }}</option>
        @endforeach
    </select>
    <x-field-error name="designation" class="mt-1" />
    <p class="mt-1 text-sm text-muted-foreground">Lead teacher, teacher, and assistant teacher can be assigned to classes. A caretaker is recorded as staff.</p>
</div>
