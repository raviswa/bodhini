{{-- Choose who signs a certificate or letter. The caller passes $controlClasses, $signing and optionally $designationPlaceholder. --}}
@php
    $canSign = $signing['signatories'] !== [] || $signing['hasSeal'];
    $usesStoredSignatory = $applySignature && $signing['signatories'] !== [];
    $signingLabel = match (true) {
        $signing['signatories'] === [] => 'Apply the office seal',
        !$signing['hasSeal'] => 'Apply an official signature',
        default => 'Apply an official signature and the office seal',
    };
@endphp
@if ($signing['allowed'])
    <div wire:key="signing-choice" class="sm:col-span-2">
        @if ($canSign)
            <label class="flex min-h-11 cursor-pointer select-none items-center gap-2 text-sm font-medium">
                <input type="checkbox" wire:model.live="applySignature" class="size-4 shrink-0 rounded border-input" {{ field_error_bindings('applySignature') }}>
                <span>{{ $signingLabel }}</span>
            </label>
            <p class="text-sm text-muted-foreground">
                Untick this to leave blank spaces for signing by hand.
                <a href="{{ route('document-signatures.edit') }}" class="font-medium text-foreground underline underline-offset-4">Manage signatures and seal</a>
            </p>
        @else
            <p class="text-sm text-muted-foreground">
                <a href="{{ route('document-signatures.edit') }}" class="font-medium text-foreground underline underline-offset-4">Set up signatures and seal</a>
                to add them to documents automatically.
            </p>
        @endif
        <x-field-error name="applySignature" class="mt-1" />
    </div>
@endif

@if ($usesStoredSignatory)
    <div wire:key="stored-signatory" class="sm:col-span-2">
        <label for="signatory_id" class="text-sm font-medium">Signatory</label>
        <select id="signatory_id" wire:model.live="signatoryId" required class="{{ $controlClasses }}" {{ field_error_bindings('signatoryId') }}>
            @unless (array_key_exists($signatoryId, $signing['signatories']))
                <option value="">Choose a signatory</option>
            @endunless
            @foreach ($signing['signatories'] as $id => $label)
                <option wire:key="signatory-option-{{ $id }}" value="{{ $id }}">{{ $label }}</option>
            @endforeach
        </select>
        <x-field-error name="signatoryId" class="mt-1" />
    </div>
@else
    <div wire:key="typed-signatory-name">
        <label for="signatory_name" class="text-sm font-medium">Signatory name</label>
        <input id="signatory_name" wire:model.live.debounce.400ms="signatoryName" required maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('signatoryName') }}>
        <x-field-error name="signatoryName" class="mt-1" />
    </div>
    <div wire:key="typed-signatory-designation">
        <label for="signatory_designation" class="text-sm font-medium">Signatory designation</label>
        <input id="signatory_designation" wire:model.live.debounce.400ms="signatoryDesignation" required maxlength="100" placeholder="{{ $designationPlaceholder ?? '' }}" class="{{ $controlClasses }}" {{ field_error_bindings('signatoryDesignation') }}>
        <x-field-error name="signatoryDesignation" class="mt-1" />
    </div>
@endif
