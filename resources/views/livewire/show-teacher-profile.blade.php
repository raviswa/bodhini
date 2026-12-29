<div>
    <dl class="mb-6 flex flex-wrap gap-x-8 gap-y-2 text-sm">
        <div class="flex gap-2">
            <dt class="text-muted-foreground">Designation</dt>
            <dd class="font-medium text-foreground">{{ $designation }}</dd>
        </div>
        <div class="flex gap-2">
            <dt class="text-muted-foreground">From date</dt>
            <dd class="font-medium text-foreground">{{ $fromDate?->format('j M Y') ?? 'Not set' }}</dd>
        </div>
        <div class="flex gap-2">
            <dt class="text-muted-foreground">To date</dt>
            <dd class="font-medium text-foreground">{{ $toDate?->format('j M Y') ?? 'Not set' }}</dd>
        </div>
    </dl>
    <livewire:show-user-profile :user="$teacher" />
</div>
