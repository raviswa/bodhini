<form wire:submit="save" class="space-y-6">
    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-design">Design</label>
            <select id="id-card-design" wire:model.live="designKey" class="w-full rounded-md border-gray-300 shadow-sm">
                @foreach ($designOptions as $design)
                    <option value="{{ $design['key'] }}">
                        {{ $design['name'] }} ({{ $design['orientation']->value }})
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-name">Template name</label>
            <input id="id-card-name" type="text" wire:model="name" class="w-full rounded-md border-gray-300 shadow-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <p class="mb-2 text-sm font-medium">Colours</p>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ([
                'primary' => 'Primary',
                'secondary' => 'Secondary',
                'accent' => 'Accent',
                'text' => 'Text',
                'background' => 'Background',
            ] as $field => $label)
                <div>
                    <label class="mb-1 block text-xs text-gray-600" for="id-card-{{ $field }}">{{ $label }}</label>
                    <input id="id-card-{{ $field }}" type="color" wire:model.live="{{ $field }}" class="h-10 w-full cursor-pointer rounded border border-gray-300">
                    @error($field) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
        <div class="mt-3 flex h-10 overflow-hidden rounded-md border" aria-hidden="true">
            <span class="flex-1" style="background: {{ $primary }}"></span>
            <span class="flex-1" style="background: {{ $secondary }}"></span>
            <span class="flex-1" style="background: {{ $accent }}"></span>
            <span class="flex-1" style="background: {{ $text }}"></span>
            <span class="flex-1" style="background: {{ $background }}"></span>
        </div>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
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
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-back-phone">Back of card phone</label>
            <input id="id-card-back-phone" type="text" wire:model="backPhone" class="w-full rounded-md border-gray-300 shadow-sm">
            @error('backPhone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="id-card-back-text">Back of card text</label>
            <textarea id="id-card-back-text" wire:model="backText" rows="2" class="w-full rounded-md border-gray-300 shadow-sm"></textarea>
            @error('backText') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <april:button type="submit" wire:loading.attr="disabled">Save template</april:button>
    </div>
</form>
