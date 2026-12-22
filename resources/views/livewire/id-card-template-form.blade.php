<form wire:submit="save" class="space-y-6">
    <div class="grid gap-4 md:grid-cols-2">
        <fieldset>
            <legend class="mb-2 text-sm font-medium">Orientation</legend>
            <div class="flex flex-wrap gap-4">
                @foreach (\App\Enums\IdCardOrientation::cases() as $choice)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" wire:model.live="orientation" value="{{ $choice->value }}" class="border-gray-300">
                        {{ $choice->label() }}
                    </label>
                @endforeach
            </div>
            <x-field-error name="orientation" class="mt-1" />
        </fieldset>
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-name">Template name</label>
            <input id="id-card-name" type="text" wire:model="name" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('name') }}>
            <x-field-error name="name" class="mt-1" />
        </div>
    </div>

    <div>
        <p class="mb-1 text-sm font-medium">Layout</p>
        <p class="mb-3 text-xs text-muted-foreground">Each tile shows the card design and its colour combination. Printed names, class, parents, and school details come from this campus.</p>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($designOptions as $design)
                <button
                    type="button"
                    wire:key="id-card-design-{{ $design['key'] }}"
                    wire:click="selectDesign('{{ $design['key'] }}')"
                    class="rounded-md border p-3 text-left {{ $designKey === $design['key'] ? 'border-primary ring-2 ring-primary' : 'border-gray-300' }}"
                    aria-pressed="{{ $designKey === $design['key'] ? 'true' : 'false' }}"
                    aria-label="{{ $design['name'] }} card design"
                >
                    <span class="mb-2 flex justify-center rounded bg-muted/40 p-2">
                        <x-id-card-preview :face="$design['preview']" size="tile" />
                    </span>
                    <span class="block text-sm font-medium">{{ $design['name'] }}</span>
                    @if (($design['layout'] ?? '') === 'classic')
                        <span class="mt-0.5 block text-xs text-muted-foreground">{{ $design['motif_label'] }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        <x-field-error name="designKey" class="mt-1" />
    </div>

    @if (($selectedMotif ?? '') === 'campus')
        <fieldset>
            <legend class="mb-1 text-sm font-medium">Pattern</legend>
            <p class="mb-3 text-xs text-muted-foreground">Corner triangles and the bottom stripe apply to the campus layout.</p>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ($patternPreviews as $choice)
                    <button
                        type="button"
                        wire:key="id-card-pattern-{{ $choice['value'] }}"
                        wire:click="selectPattern('{{ $choice['value'] }}')"
                        class="rounded-md border p-3 text-left {{ $pattern === $choice['value'] ? 'border-primary ring-2 ring-primary' : 'border-gray-300' }}"
                        aria-pressed="{{ $pattern === $choice['value'] ? 'true' : 'false' }}"
                    >
                        <span class="mb-2 flex justify-center rounded bg-muted/40 p-2">
                            <x-id-card-preview :face="$choice['preview']" size="pattern" />
                        </span>
                        <span class="block text-sm font-medium">{{ $choice['label'] }}</span>
                    </button>
                @endforeach
            </div>
            <x-field-error name="pattern" class="mt-1" />
        </fieldset>
    @endif

    <div>
        <p class="mb-2 text-sm font-medium">School colours</p>
        <p class="mb-3 text-xs text-muted-foreground">Change these colours for this campus. Primary, secondary, and accent paint the chosen design.</p>
        <div class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                'primary' => 'Primary',
                'secondary' => 'Secondary',
                'accent' => 'Accent',
            ] as $field => $label)
                <div>
                    <label class="mb-1 block text-xs text-gray-600" for="id-card-{{ $field }}">{{ $label }}</label>
                    <input id="id-card-{{ $field }}" type="color" wire:model.live="{{ $field }}" class="h-10 w-full cursor-pointer rounded border border-gray-300" {{ field_error_bindings($field) }}>
                    <x-field-error :name="$field" class="mt-1" />
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex h-10 overflow-hidden rounded-md border" aria-hidden="true">
            <span class="flex-[2]" style="background: {{ $primary }}"></span>
            <span class="flex-1" style="background: {{ $secondary }}"></span>
            <span class="flex-1" style="background: {{ $accent }}"></span>
        </div>
        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @foreach ([
                'text' => 'Text',
                'background' => 'Background',
            ] as $field => $label)
                <div>
                    <label class="mb-1 block text-xs text-gray-600" for="id-card-{{ $field }}">{{ $label }}</label>
                    <input id="id-card-{{ $field }}" type="color" wire:model.live="{{ $field }}" class="h-10 w-full cursor-pointer rounded border border-gray-300" {{ field_error_bindings($field) }}>
                    <x-field-error :name="$field" class="mt-1" />
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-md border border-gray-200 p-4">
        <p class="mb-1 text-sm font-medium">Card preview</p>
        <p class="mb-3 text-xs text-muted-foreground">This is how the chosen layout, colours, and pattern will print. Sample details stand in for a child until a real card is issued.</p>
        <div class="flex flex-wrap items-start gap-6">
            <div>
                <p class="mb-2 text-xs text-gray-600">Front</p>
                <x-id-card-preview :face="$selectedPreview" size="hero" />
            </div>
            <div>
                <p class="mb-2 text-xs text-gray-600">Back</p>
                <x-id-card-preview :face="$selectedPreview" side="back" size="hero" />
            </div>
        </div>
    </div>

    <div class="rounded-md border border-gray-200 p-4">
        <label class="flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" wire:model.live="showLogo" class="rounded border-gray-300">
            Show school logo
        </label>

        <fieldset class="mt-4">
            <legend class="mb-2 text-sm font-medium">Remove logo background</legend>
            <div class="flex flex-wrap gap-4">
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model.live="removeLogoBackground" value="no" class="border-gray-300">
                    No
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" wire:model.live="removeLogoBackground" value="yes" class="border-gray-300">
                    Yes
                </label>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">Yes keeps the original file, trims the white padding, and prints the inner emblem. Check the preview, because not every logo is circular.</p>
            <x-field-error name="removeLogoBackground" class="mt-1" />
        </fieldset>

        <div class="mt-3 flex flex-wrap items-start gap-6">
            @if ($hasSchoolLogo)
                <div>
                    <p class="mb-1 text-xs text-gray-600">Current logo</p>
                    <img src="{{ $logoPreview['original'] ?? $school->logo_url }}" alt="Current school logo" class="h-16 w-16 object-contain">
                </div>
                <div>
                    <p class="mb-1 text-xs text-gray-600">After background removal</p>
                    @if (!empty($logoPreview['processed']))
                        <img src="{{ $logoPreview['processed'] }}" alt="School logo with background removed" class="h-16 w-16 object-contain">
                    @else
                        <p class="text-sm text-amber-700">The logo could not be processed.</p>
                    @endif
                </div>
            @else
                <p class="text-sm text-amber-700">No school logo is on file yet.</p>
            @endif
        </div>
        @can('update', $school)
            <p class="mt-2 text-sm">
                <a href="{{ route('schools.edit', $school) }}" class="underline-offset-2 hover:underline">Upload or change the school logo</a>
            </p>
        @else
            <p class="mt-2 text-sm text-muted-foreground">Ask a campus administrator to upload the logo under school details.</p>
        @endcan
    </div>

    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="showAdmissionNumber" class="rounded border-gray-300">
            Show admission / staff number
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="showRoleOrProgramme" class="rounded border-gray-300">
            Show class / job title
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="showBloodGroup" class="rounded border-gray-300">
            Show blood group
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="showGuardianDetails" class="rounded border-gray-300">
            Show parent names and phone
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model.live="showAcademicYear" class="rounded border-gray-300">
            Show academic year
        </label>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-back-phone">Back of card phone</label>
            <input id="id-card-back-phone" type="text" wire:model.live="backPhone" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('backPhone') }}>
            <x-field-error name="backPhone" class="mt-1" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-back-text">Back of card text</label>
            <textarea id="id-card-back-text" wire:model.live="backText" rows="2" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('backText') }}></textarea>
            <x-field-error name="backText" class="mt-1" />
        </div>
    </div>

    <div>
        <april:button type="submit" wire:loading.attr="disabled">Save template</april:button>
    </div>
</form>
