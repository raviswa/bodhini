<div class="space-y-6">
    <div class="grid gap-4 md:grid-cols-3">
        <div>
            <label class="mb-1 block text-sm font-medium" for="program-attendance-program">Programme</label>
            <select id="program-attendance-program" wire:model.live="programId" class="w-full rounded-md border-gray-300 shadow-sm">
                <option value="">Select…</option>
                @foreach ($programs as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium" for="program-attendance-date">Date</label>
            <input id="program-attendance-date" type="date" wire:model.live="attendedOn" class="w-full rounded-md border-gray-300 shadow-sm">
        </div>
    </div>

    @if ($feedback)
        <p class="text-sm text-gray-700">{{ $feedback }}</p>
    @endif

    @if ($programs->isEmpty())
        <p class="text-sm text-amber-700">
            @if ($family === 'core')
                No core / preschool programmes yet. Create a programme with type “Core day / preschool”.
            @else
                No enrichment programmes yet. Create a club or extracurricular programme first.
            @endif
        </p>
    @elseif ($program === null)
        <p class="text-sm text-gray-600">Choose a programme to open the register.</p>
    @elseif ($rows->isEmpty())
        <p class="text-sm text-gray-600">No children are active in {{ $program->name }} on this date.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b text-left text-gray-500">
                        <th class="py-2 pr-3 font-medium">Child</th>
                        <th class="py-2 pr-3 font-medium">Status</th>
                        <th class="py-2 pr-3 font-medium">In</th>
                        <th class="py-2 pr-3 font-medium">Out</th>
                        <th class="py-2 pr-3 font-medium">Minutes</th>
                        <th class="py-2 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        @php
                            $day = $row['day'];
                            $name = $row['student']?->user?->name ?? 'Unknown';
                        @endphp
                        <tr class="border-b border-gray-100" wire:key="prog-att-{{ $row['participation']->id }}">
                            <td class="py-2 pr-3 font-medium">{{ $name }}</td>
                            <td class="py-2 pr-3">{{ $day?->status?->label() ?? 'Not recorded' }}</td>
                            <td class="py-2 pr-3">{{ $day?->first_in_at?->format('H:i') ?? '—' }}</td>
                            <td class="py-2 pr-3">{{ $day?->last_out_at?->format('H:i') ?? '—' }}</td>
                            <td class="py-2 pr-3">{{ $day?->total_minutes ?? 0 }}</td>
                            <td class="py-2">
                                @can('take attendance')
                                    <div class="flex flex-wrap gap-2">
                                        <april:button type="button" size="sm" wire:click="checkIn({{ $row['student']->id }})">Check in</april:button>
                                        <april:button type="button" size="sm" variant="secondary" wire:click="checkOut({{ $row['student']->id }})">Check out</april:button>
                                        @if ($day === null || $day->status === \App\Enums\AttendanceDayStatus::NotRecorded)
                                            <april:button type="button" size="sm" variant="outline" wire:click="markAbsent({{ $row['student']->id }})">Absent</april:button>
                                        @endif
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
