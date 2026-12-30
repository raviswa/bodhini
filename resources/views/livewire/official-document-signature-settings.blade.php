@php
    $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
    $fileClasses = 'mt-2 block w-full min-w-0 text-sm file:mr-3 file:h-11 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:text-sm';
@endphp
<div class="flex max-w-3xl flex-col gap-10">
    <p class="text-sm text-muted-foreground">Administrators can put these on the certificates and letters they issue. Use a PNG with a transparent background, or a JPG on plain white paper, up to 5 MB. Crop the image close to the edges first.</p>

    <section class="flex flex-col gap-4" aria-labelledby="seal-heading">
        <h2 id="seal-heading" class="text-base font-semibold">Office seal</h2>

        @if ($seal !== null)
            <div class="flex flex-wrap items-center gap-4">
                <div class="rounded-md border bg-white p-3">
                    <img src="{{ $seal->image }}" alt="Current office seal" class="h-28 w-36 object-contain">
                </div>
                <div>
                    <april:button type="button" variant="outline" class="h-11" wire:click="removeSeal" wire:confirm="Remove the office seal? New documents will leave a blank space for it.">Remove seal</april:button>
                </div>
            </div>
        @else
            <p class="text-sm text-muted-foreground">No seal yet. Documents leave a blank space for it.</p>
        @endif

        <form wire:submit="saveSeal" class="flex flex-col gap-4" aria-label="Office seal">
            <div wire:key="seal-input-{{ $sealInput }}">
                <label for="seal_upload" class="text-sm font-medium">{{ $seal === null ? 'Seal image' : 'Replace the seal image' }}</label>
                <input id="seal_upload" type="file" wire:model="sealUpload" accept="image/png,image/jpeg" required class="{{ $fileClasses }}" {{ field_error_bindings('sealUpload') }}>
                <p wire:loading wire:target="sealUpload" class="mt-1 text-sm text-muted-foreground">Uploading…</p>
                <x-field-error name="sealUpload" class="mt-1" />
            </div>
            <div>
                <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="saveSeal,sealUpload">Save seal</april:button>
            </div>
        </form>
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="signatories-heading">
        <div>
            <h2 id="signatories-heading" class="text-base font-semibold">Authorised signatories</h2>
            <p class="text-sm text-muted-foreground">A document starts with the signatory who matches the person issuing it, or else the first one here.</p>
        </div>

        @if ($signatories->isEmpty())
            <p class="text-sm text-muted-foreground">No signatories yet. Documents leave a blank space for a signature.</p>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($signatories as $signatory)
                    <li wire:key="signatory-{{ $signatory->id }}" class="flex flex-col gap-4 rounded-md border p-4 sm:flex-row sm:items-center">
                        <div class="w-fit shrink-0 rounded-md border bg-white p-2">
                            <img src="{{ $signatory->image }}" alt="Signature of {{ $signatory->name }}" class="h-14 w-40 object-contain">
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="break-words font-medium">{{ $signatory->name }}</div>
                            <div class="break-words text-sm text-muted-foreground">{{ $signatory->designation }}</div>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            <april:button type="button" variant="outline" class="h-11" wire:click="editSignatory({{ $signatory->id }})" aria-label="Edit {{ $signatory->name }}">Edit</april:button>
                            <april:button type="button" variant="ghost" class="h-11" wire:click="removeSignatory({{ $signatory->id }})" wire:confirm="Remove {{ $signatory->name }} as a signatory?" aria-label="Remove {{ $signatory->name }}">Remove</april:button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <form wire:submit="saveSignatory" autocomplete="off" class="flex flex-col gap-4 rounded-md border p-4" aria-labelledby="signatory-form-heading">
            <h3 id="signatory-form-heading" class="text-sm font-semibold">{{ $editingId === null ? 'Add a signatory' : 'Edit signatory' }}</h3>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="signatory_name" class="text-sm font-medium">Name</label>
                    <input id="signatory_name" wire:model="name" required maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('name') }}>
                    <x-field-error name="name" class="mt-1" />
                </div>
                <div>
                    <label for="signatory_designation" class="text-sm font-medium">Designation</label>
                    <input id="signatory_designation" wire:model="designation" required maxlength="100" placeholder="Founder / Principal / Correspondent" class="{{ $controlClasses }}" {{ field_error_bindings('designation') }}>
                    <x-field-error name="designation" class="mt-1" />
                </div>
                <div wire:key="signature-input-{{ $signatureInput }}" class="sm:col-span-2">
                    <label for="signature_upload" class="text-sm font-medium">Signature image@if ($editingId !== null) <span class="font-normal text-muted-foreground">(leave empty to keep the current one)</span>@endif</label>
                    <input id="signature_upload" type="file" wire:model="signatureUpload" accept="image/png,image/jpeg" @required($editingId === null) class="{{ $fileClasses }}" {{ field_error_bindings('signatureUpload') }}>
                    <p wire:loading wire:target="signatureUpload" class="mt-1 text-sm text-muted-foreground">Uploading…</p>
                    <x-field-error name="signatureUpload" class="mt-1" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="saveSignatory,signatureUpload">{{ $editingId === null ? 'Add signatory' : 'Save signatory' }}</april:button>
                @if ($editingId !== null)
                    <april:button type="button" variant="ghost" class="h-11" wire:click="cancelEditing">Cancel</april:button>
                @endif
            </div>
        </form>
    </section>
</div>
