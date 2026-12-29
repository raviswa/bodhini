@php
    $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
@endphp
<div class="grid gap-8 xl:grid-cols-2">
    @include('print.experience-certificate-styles')

    <div class="flex flex-col gap-8">
    <form wire:submit="generate" autocomplete="off" class="flex flex-col gap-6" aria-label="Experience certificate">
        <section class="flex flex-col gap-4" aria-labelledby="employment-heading">
            <div>
                <h2 id="employment-heading" class="text-base font-semibold">Employment</h2>
                <p class="text-sm text-muted-foreground">The from and to dates are saved on {{ $staff->name }}'s record when you generate the certificate.</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="from_date" class="text-sm font-medium">From date</label>
                    <input type="date" id="from_date" wire:model.live="fromDate" required class="{{ $controlClasses }}" {{ field_error_bindings('fromDate') }}>
                    <x-field-error name="fromDate" class="mt-1" />
                </div>
                <div>
                    <label for="to_date" class="text-sm font-medium">To date</label>
                    <input type="date" id="to_date" wire:model.live="toDate" required class="{{ $controlClasses }}" {{ field_error_bindings('toDate') }}>
                    <x-field-error name="toDate" class="mt-1" />
                </div>
                <div>
                    <label for="title" class="text-sm font-medium">Title</label>
                    <select id="title" wire:model.live="title" class="{{ $controlClasses }}" {{ field_error_bindings('title') }}>
                        <option value="">None</option>
                        @foreach ($titles as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="title" class="mt-1" />
                </div>
                <div>
                    <label for="designation" class="text-sm font-medium">Designation</label>
                    <input id="designation" wire:model.live.debounce.400ms="designation" required maxlength="150" class="{{ $controlClasses }}" {{ field_error_bindings('designation') }}>
                    <x-field-error name="designation" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="role" class="text-sm font-medium">Kind of work</label>
                    <select id="role" wire:model.live="role" required class="{{ $controlClasses }}" {{ field_error_bindings('role') }}>
                        @foreach ($roles as $option)
                            <option value="{{ $option->value }}">{{ $option->label() }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="role" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="responsibilities" class="text-sm font-medium">Responsibilities</label>
                    <textarea id="responsibilities" wire:model.live.debounce.400ms="responsibilities" rows="4" required maxlength="600" class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring" {{ field_error_bindings('responsibilities') }}></textarea>
                    <x-field-error name="responsibilities" class="mt-1" />
                    <p class="mt-1 text-sm text-muted-foreground">Follows “During their tenure with us, they were responsible for …”.</p>
                </div>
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
                    <label for="issued_on" class="text-sm font-medium">Certificate date</label>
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
                    <input id="signatory_designation" wire:model.live.debounce.400ms="signatoryDesignation" required maxlength="100" placeholder="Founder / Principal / Correspondent" class="{{ $controlClasses }}" {{ field_error_bindings('signatoryDesignation') }}>
                    <x-field-error name="signatoryDesignation" class="mt-1" />
                </div>
            </div>
        </section>

        <div>
            <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="generate">
                <x-lucide-download class="mr-2 size-4" aria-hidden="true" />Generate certificate
            </april:button>
        </div>
    </form>

    @include('livewire.partials.official-document-delivery', ['recipients' => []])
    </div>

    <section class="flex flex-col gap-4" aria-labelledby="preview-heading">
        <h2 id="preview-heading" class="text-base font-semibold">Preview</h2>
        <div class="rounded-md border bg-white p-6 sm:p-10">
            @include('print.experience-certificate-body')
        </div>
    </section>
</div>
