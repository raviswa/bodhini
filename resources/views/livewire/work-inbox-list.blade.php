<div class="space-y-6">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold">{{ $total }} {{ \Illuminate\Support\Str::plural('request', $total) }} waiting for you</h2>
            <p class="mt-1 text-sm text-muted-foreground">Open a request to deal with it. It leaves this list by itself once it is done.</p>
        </div>
        @if (count($kinds) > 1)
            <div class="space-y-1.5 sm:w-64">
                <label for="work-inbox-kind" class="text-sm font-medium">Show</label>
                <select id="work-inbox-kind" wire:model.live="kind" class="h-10 w-full rounded-md border border-input bg-background px-3 text-sm">
                    <option value="">All requests ({{ array_sum($counts) }})</option>
                    @foreach ($kinds as $option)
                        <option wire:key="kind-{{ $option->value }}" value="{{ $option->value }}">{{ $option->label() }} ({{ $counts[$option->value] }})</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    <section aria-label="Waiting requests" class="space-y-3" wire:loading.class="opacity-60" wire:target="kind">
        @forelse ($items as $item)
            <article wire:key="inbox-{{ $item['key'] }}" class="flex flex-col gap-4 rounded-lg border bg-card p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                <div class="min-w-0 flex-1 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <april:badge variant="outline">{{ $item['kind']->label() }}</april:badge>
                        <span class="text-sm text-muted-foreground">{{ $item['receivedLabel'] }}</span>
                    </div>
                    <h3 class="break-words text-base font-semibold">{{ $item['title'] }}</h3>
                    @if (filled($item['detail']))
                        <p class="break-words text-sm text-muted-foreground">{{ $item['detail'] }}</p>
                    @endif
                </div>
                <div class="shrink-0">
                    <april:button-link href="{{ $item['url'] }}" variant="outline" aria-label="Open: {{ $item['title'] }}">Open request</april:button-link>
                </div>
            </article>
        @empty
            <div class="rounded-lg border border-dashed px-5 py-10 text-center">
                <h3 class="font-medium">Nothing is waiting for you</h3>
                <p class="mt-1 text-sm text-muted-foreground">New requests you can handle appear here.</p>
            </div>
        @endforelse

        @if ($hidden > 0)
            <p class="text-sm text-muted-foreground">{{ $hidden }} older {{ \Illuminate\Support\Str::plural('request', $hidden) }} not shown. Open the page for that kind of request to see them all.</p>
        @endif
    </section>
</div>
