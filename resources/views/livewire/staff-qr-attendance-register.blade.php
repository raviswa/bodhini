<section aria-labelledby="staff-qr-attendance-heading" class="flex flex-col gap-3">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h2 id="staff-qr-attendance-heading" class="text-base font-semibold">Staff QR attendance</h2>
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Date</span>
            <input type="date" wire:model.live="attendedOn" class="h-10 rounded-md border border-input bg-background px-3">
        </label>
    </div>

    @if ($rows->isEmpty())
        <p class="border-y py-4 text-sm text-muted-foreground">No staff profiles on this campus.</p>
    @else
        <ul class="divide-y border-y">
            @foreach ($rows as $row)
                <li class="grid grid-cols-2 gap-2 py-3 text-sm sm:grid-cols-5">
                    <span class="font-medium sm:col-span-2">{{ $row['name'] }}</span>
                    <span>{{ $row['status'] }}</span>
                    <span>In {{ $row['in'] }}</span>
                    <span>Out {{ $row['out'] }} · {{ $row['minutes'] }} min</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>