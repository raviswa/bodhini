@php
    $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
@endphp
<div class="grid gap-8 xl:grid-cols-2">
    @include('print.experience-certificate-styles')

    <div class="flex flex-col gap-8">
        <form wire:submit="generate" autocomplete="off" class="flex flex-col gap-6" aria-label="{{ $kind->label() }}">
            @if ($refusal)
                <p class="rounded-md border border-destructive p-3 text-sm text-destructive" role="alert">{{ $refusal }}</p>
            @endif
            <x-field-error name="document" />

            <section class="flex flex-col gap-4" aria-labelledby="details-heading">
                <div>
                    <h2 id="details-heading" class="text-base font-semibold">Details</h2>
                    <p class="text-sm text-muted-foreground">{{ $kind->description() }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($fields as $field)
                        <div wire:key="field-{{ $field['key'] }}" @class(['sm:col-span-2' => $field['type'] === 'textarea'])>
                            <label for="field-{{ $field['key'] }}" class="text-sm font-medium">{{ $field['label'] }}@unless ($field['required']) <span class="font-normal text-muted-foreground">(optional)</span>@endunless</label>
                            @if ($field['type'] === 'select')
                                <select id="field-{{ $field['key'] }}" wire:model.live="values.{{ $field['key'] }}" @required($field['required']) class="{{ $controlClasses }}" {{ field_error_bindings('values.'.$field['key']) }}>
                                    @foreach ($field['options'] as $option => $label)
                                        <option value="{{ $option }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @elseif ($field['type'] === 'textarea')
                                <textarea id="field-{{ $field['key'] }}" wire:model.live.debounce.400ms="values.{{ $field['key'] }}" rows="3" maxlength="1500" @required($field['required']) class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" {{ field_error_bindings('values.'.$field['key']) }}></textarea>
                            @elseif ($field['type'] === 'date')
                                <input type="date" id="field-{{ $field['key'] }}" wire:model.live="values.{{ $field['key'] }}" @required($field['required']) class="{{ $controlClasses }}" {{ field_error_bindings('values.'.$field['key']) }}>
                            @elseif (in_array($field['type'], ['money', 'number'], true))
                                <input type="number" step="0.01" min="0" inputmode="decimal" id="field-{{ $field['key'] }}" wire:model.live.debounce.400ms="values.{{ $field['key'] }}" @required($field['required']) class="{{ $controlClasses }}" {{ field_error_bindings('values.'.$field['key']) }}>
                            @else
                                <input id="field-{{ $field['key'] }}" wire:model.live.debounce.400ms="values.{{ $field['key'] }}" maxlength="300" @required($field['required']) class="{{ $controlClasses }}" {{ field_error_bindings('values.'.$field['key']) }}>
                            @endif
                            <x-field-error :name="'values.'.$field['key']" class="mt-1" />
                            @if ($field['hint'] !== '')
                                <p class="mt-1 text-sm text-muted-foreground">{{ $field['hint'] }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="flex flex-col gap-4" aria-labelledby="issue-heading">
                <h2 id="issue-heading" class="text-base font-semibold">Issue details</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="reference" class="text-sm font-medium">Reference number</label>
                        <input id="reference" wire:model.live.debounce.400ms="reference" required maxlength="60" class="{{ $controlClasses }}" {{ field_error_bindings('reference') }}>
                        <x-field-error name="reference" class="mt-1" />
                    </div>
                    <div>
                        <label for="issued_on" class="text-sm font-medium">Document date</label>
                        <input type="date" id="issued_on" wire:model.live="issuedOn" required class="{{ $controlClasses }}" {{ field_error_bindings('issuedOn') }}>
                        <x-field-error name="issuedOn" class="mt-1" />
                    </div>
                    <div>
                        <label for="signatory_name" class="text-sm font-medium">Signatory name</label>
                        <input id="signatory_name" wire:model.live.debounce.400ms="signatoryName" required maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('signatoryName') }}>
                        <x-field-error name="signatoryName" class="mt-1" />
                    </div>
                    <div>
                        <label for="signatory_designation" class="text-sm font-medium">Signatory designation</label>
                        <input id="signatory_designation" wire:model.live.debounce.400ms="signatoryDesignation" required maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('signatoryDesignation') }}>
                        <x-field-error name="signatoryDesignation" class="mt-1" />
                    </div>
                </div>
            </section>

            @unless ($refusal)
                <div>
                    <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="generate">
                        <x-lucide-download class="mr-2 size-4" aria-hidden="true" />Download PDF
                    </april:button>
                </div>
            @endunless
        </form>

        @unless ($refusal)
            @include('livewire.partials.official-document-delivery')
        @endunless
    </div>

    <section class="flex flex-col gap-4" aria-labelledby="preview-heading">
        <h2 id="preview-heading" class="text-base font-semibold">Preview</h2>
        <div class="rounded-md border bg-white p-6 sm:p-10">
            @include('print.official-document-body')
        </div>
    </section>
</div>
