@php
    $switchClasses = 'relative h-6 w-10 shrink-0 cursor-pointer appearance-none rounded-full transition-colors before:absolute before:left-0.5 before:top-0.5 before:size-5 before:rounded-full before:bg-background before:shadow before:transition-transform focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2';
@endphp

<div class="flex flex-col gap-2 rounded-lg border border-dashed border-amber-600/40 bg-amber-50/40 p-4 dark:bg-amber-950/20">
    <label for="module-support-override" class="flex cursor-pointer items-start justify-between gap-4 select-none">
        <span class="flex min-w-0 flex-col gap-1">
            <span class="text-sm font-medium">Support: show all modules</span>
            <span class="text-sm text-muted-foreground">
                Temporarily reveal modules this campus’s offerings hide. Audited. Session only.
            </span>
        </span>
        <input
            type="checkbox"
            role="switch"
            id="module-support-override"
            wire:model.live="active"
            @class([$switchClasses, 'bg-foreground before:translate-x-4' => $active, 'bg-input' => !$active])
        >
    </label>
</div>
