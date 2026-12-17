@php
    $periodLabel = strtolower(school_term('period', 'term'));
    $yearLabel = strtolower(school_term('academic_year', 'school year'));
    $workingPeriodDiffers = $currentPeriod?->id !== null && $workingPeriod?->id !== $currentPeriod->id;
    $canPick = $this->canChange() && $academicPeriods->isNotEmpty() && !$calendarError;
    $canChooseYear = $this->canChangeYear() && $academicYears->isNotEmpty();
    $showBar = $academicYear !== null || $canChooseYear;
    $yearOptions = $academicYear === null
        ? $academicYears
        : ($academicYears->contains('id', $academicYear->id) ? $academicYears : $academicYears->prepend($academicYear));
    $showYearSelect = $canChooseYear && ($academicYear === null || $yearOptions->count() > 1);
@endphp

{{-- Keep the root unconditional; leading directive markers break Livewire's root-tag detection. --}}
<div @class([
    'border-b px-4 py-1.5 md:px-6' => $showBar && $compact,
    'min-w-0' => $showBar && !$compact,
])>
    @if ($showBar)
        <div @class([
            'flex flex-wrap items-center gap-x-4 gap-y-1',
            'mx-auto max-w-screen-2xl text-xs' => $compact,
            'text-sm' => !$compact,
        ])>
            @php
                $selectClasses = [
                    'rounded-md border border-input bg-background px-2 font-medium disabled:opacity-60',
                    'h-11 text-xs sm:h-8' => $compact,
                    'h-11 text-sm' => !$compact,
                ];
            @endphp
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-muted-foreground">Working</span>
                @if ($showYearSelect)
                    <label for="working-year" class="sr-only">Working {{ $yearLabel }}</label>
                    <select id="working-year" wire:model.live="workingYearId" wire:loading.attr="disabled" @class($selectClasses) {{ field_error_bindings('workingYearId') }}>
                        @if ($academicYear === null)
                            <option value="">Choose {{ $yearLabel }}</option>
                        @endif
                        @foreach ($yearOptions as $yearOption)
                            <option value="{{ $yearOption->id }}">{{ $yearOption->name }}</option>
                        @endforeach
                    </select>
                @elseif ($academicYear !== null)
                    <span class="font-medium">{{ $academicYear->name }}</span>
                @endif
                @if ($canPick)
                    <label for="working-period-{{ $compact ? 'bar' : 'page' }}" class="sr-only">Working {{ $periodLabel }}</label>
                    <select id="working-period-{{ $compact ? 'bar' : 'page' }}" wire:model.live="workingPeriodId" wire:loading.attr="disabled" @class($selectClasses) {{ field_error_bindings('workingPeriodId') }}>
                        @foreach ($academicPeriods as $academicPeriod)
                            <option value="{{ $academicPeriod->id }}">{{ $academicPeriod->displayName }}</option>
                        @endforeach
                    </select>
                @elseif ($academicYear !== null)
                    <span class="font-medium">{{ $workingPeriod?->displayName ?? 'No '.$periodLabel }}</span>
                @endif
            </div>

            @if ($calendarError)
                <span class="inline-flex items-center gap-1.5 text-destructive" role="alert">
                    <x-lucide-triangle-alert class="size-3.5 shrink-0" />
                    {{ $calendarError }}
                </span>
            @elseif ($workingPeriodDiffers)
                <span class="inline-flex items-center gap-1.5 text-amber-700 dark:text-amber-300">
                    <span class="size-1.5 rounded-full bg-current"></span>
                    Today is {{ $currentPeriod->displayName }}
                </span>
            @elseif ($academicYear !== null && $currentPeriod === null)
                <span class="text-muted-foreground">No {{ $periodLabel }} today</span>
            @endif

            <x-field-error name="workingYearId" />
            <x-field-error name="workingPeriodId" />
        </div>
    @endif
</div>
