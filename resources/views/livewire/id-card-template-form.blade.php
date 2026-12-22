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

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-design">Design</label>
            <select id="id-card-design" wire:model.live="designKey" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('designKey') }}>
                @foreach ($designOptions as $design)
                    <option value="{{ $design['key'] }}">{{ $design['name'] }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-muted-foreground">The layout stays the same. Printed names, class, parents, and school details come from this campus.</p>
            <x-field-error name="designKey" class="mt-1" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-pattern">Pattern</label>
            <select id="id-card-pattern" wire:model.live="pattern" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('pattern') }}>
                @foreach (\App\Enums\IdCardPattern::cases() as $choice)
                    <option value="{{ $choice->value }}">{{ $choice->label() }}</option>
                @endforeach
            </select>
            <x-field-error name="pattern" class="mt-1" />
            <p class="mt-1 text-xs text-muted-foreground">Corner triangles and the bottom stripe apply to the campus layout.</p>
        </div>
    </div>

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
        <label class="flex items-center gap-2 text-sm font-medium">
            <input type="checkbox" wire:model="showLogo" class="rounded border-gray-300">
            Show school logo
        </label>
        <div class="mt-3 flex items-center gap-3">
            @if ($hasSchoolLogo)
                <img src="{{ $school->logo_url }}" alt="School logo" class="h-12 w-12 rounded-full object-cover">
                <p class="text-sm text-muted-foreground">The logo comes from campus details.</p>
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
            <input type="checkbox" wire:model="showAdmissionNumber" class="rounded border-gray-300">
            Show admission / staff number
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="showRoleOrProgramme" class="rounded border-gray-300">
            Show class / job title
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="showBloodGroup" class="rounded border-gray-300">
            Show blood group
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="showGuardianDetails" class="rounded border-gray-300">
            Show parent names and phone
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" wire:model="showAcademicYear" class="rounded border-gray-300">
            Show academic year
        </label>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-back-phone">Back of card phone</label>
            <input id="id-card-back-phone" type="text" wire:model="backPhone" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('backPhone') }}>
            <x-field-error name="backPhone" class="mt-1" />
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-back-text">Back of card text</label>
            <textarea id="id-card-back-text" wire:model="backText" rows="2" class="w-full rounded-md border-gray-300 shadow-sm" {{ field_error_bindings('backText') }}></textarea>
            <x-field-error name="backText" class="mt-1" />
        </div>
    </div>

    <div>
        <april:button type="submit" wire:loading.attr="disabled">Save template</april:button>
    </div>
</form>
