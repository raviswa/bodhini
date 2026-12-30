<div>
    @if ($total > 0)
        <section aria-labelledby="work-inbox-summary-heading" class="mb-8 rounded-lg border bg-card p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="work-inbox-summary-heading" class="font-semibold">{{ $total }} {{ \Illuminate\Support\Str::plural('request', $total) }} in your inbox</h2>
                <april:button-link href="{{ route('inbox.index') }}" variant="outline">Open inbox</april:button-link>
            </div>
            <ul class="mt-3 flex flex-wrap gap-2">
                @foreach ($rows as $row)
                    <li wire:key="summary-{{ $row['key'] }}">
                        <a href="{{ $row['url'] }}" class="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-sm hover:bg-muted">
                            <span>{{ $row['label'] }}</span>
                            <span class="font-semibold tabular-nums">{{ $row['count'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
