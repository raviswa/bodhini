<form wire:submit="save" class="flex flex-col gap-4" aria-label="App appearance">
    <fieldset class="flex flex-col gap-2">
        <legend class="mb-1 text-base font-semibold">App appearance</legend>
        <p class="text-sm text-muted-foreground">Everyone at this school sees the theme you choose.</p>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($appearances as $option)
                <label wire:key="appearance-{{ $option->value }}" for="appearance-{{ $option->value }}"
                    class="flex cursor-pointer flex-col gap-3 rounded-lg border p-3 select-none {{ $appearance === $option->value ? 'border-foreground' : 'border-input' }}">
                    <span @class([
                        'flex h-20 overflow-hidden rounded-md border',
                        'border-slate-200 bg-white' => $option->value === 'light',
                        'border-slate-700 bg-slate-950' => $option->value === 'dark',
                    ]) aria-hidden="true">
                        <span @class([
                            'w-1/4 border-r',
                            'border-slate-200 bg-slate-100' => $option->value === 'light',
                            'border-slate-800 bg-slate-900' => $option->value === 'dark',
                        ])></span>
                        <span class="flex flex-1 flex-col gap-2 p-3">
                            <span @class([
                                'h-2 w-1/2 rounded',
                                'bg-slate-800' => $option->value === 'light',
                                'bg-slate-200' => $option->value === 'dark',
                            ])></span>
                            <span @class([
                                'h-2 w-3/4 rounded',
                                'bg-slate-300' => $option->value === 'light',
                                'bg-slate-700' => $option->value === 'dark',
                            ])></span>
                            <span @class([
                                'mt-auto h-6 w-full rounded',
                                'bg-slate-100' => $option->value === 'light',
                                'bg-slate-800' => $option->value === 'dark',
                            ])></span>
                        </span>
                    </span>
                    <span class="flex min-h-11 items-center gap-3">
                        <input type="radio" id="appearance-{{ $option->value }}" wire:model.live="appearance" value="{{ $option->value }}" class="size-4 shrink-0" {{ field_error_bindings('appearance') }}>
                        <span class="min-w-0">
                            <span class="block text-sm font-medium">{{ $option->label() }}</span>
                            <span class="block text-sm text-muted-foreground">{{ $option->description() }}</span>
                        </span>
                    </span>
                </label>
            @endforeach
        </div>
        <x-field-error name="appearance" />
    </fieldset>
    <div class="flex justify-end">
        <april:button type="submit" class="h-11 w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">Save appearance</april:button>
    </div>
</form>
