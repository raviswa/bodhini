<div class="mx-auto flex w-full max-w-5xl flex-col gap-8">
    @php
        $controlClasses = 'h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50';
        $sectionTerm = strtolower(school_term('section', 'section'));
        $sectionsTerm = strtolower(school_terms('section', 'sections'));
        $subjectTerm = strtolower(school_term('course', 'subject'));
        $subjectsTerm = strtolower(school_terms('course', 'subjects'));
        $isGroup = $selectedLevel?->is_group ?? false;
        $choosesSections = !$isGroup && in_array($rosterMode, [\App\Enums\RosterMode::HomeSection->value, \App\Enums\RosterMode::CombinedHomeSections->value], true);
    @endphp

    <form wire:submit="save" class="flex flex-col gap-6" aria-label="Add {{ $subjectsTerm }} to this year">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="flex flex-col gap-2">
                <label for="academic-year" class="text-sm font-medium">{{ school_term('academic_year', 'School year') }}</label>
                <select id="academic-year" wire:model.live="academicYearId" class="{{ $controlClasses }}" {{ field_error_bindings('academicYearId') }}>
                    <option value="">Choose</option>
                    @foreach ($academicYears as $academicYear)
                        <option value="{{ $academicYear->id }}">{{ $academicYear->name }}</option>
                    @endforeach
                </select>
                <x-field-error name="academicYearId" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="academic-level" class="text-sm font-medium">{{ school_term('class_level', 'Class') }}</label>
                <select id="academic-level" wire:model.live="academicLevelId" class="{{ $controlClasses }}" {{ field_error_bindings('academicLevelId') }}>
                    <option value="">Choose</option>
                    <optgroup label="{{ school_terms('class_level', 'Classes') }}">
                        @foreach ($academicLevels->where('is_group', false) as $academicLevel)
                            <option value="{{ $academicLevel->id }}">{{ $academicLevel->name }}</option>
                        @endforeach
                    </optgroup>
                    @if ($academicLevels->where('is_group', true)->isNotEmpty())
                        <optgroup label="Groups">
                            @foreach ($academicLevels->where('is_group', true) as $academicLevel)
                                <option value="{{ $academicLevel->id }}">{{ $academicLevel->name }}</option>
                            @endforeach
                        </optgroup>
                    @endif
                </select>
                <x-field-error name="academicLevelId" />
            </div>

            <div class="flex flex-col gap-2">
                <label for="academic-period" class="text-sm font-medium">{{ school_term('period', 'Academic period') }}</label>
                <select id="academic-period" wire:model="academicPeriodId" class="{{ $controlClasses }}" @disabled($selectedYear === null) {{ field_error_bindings('academicPeriodId') }}>
                    <option value="">Choose</option>
                    <option value="all">All {{ strtolower(school_terms('period', 'periods')) }} in the {{ strtolower(school_term('academic_year', 'school year')) }}</option>
                    @foreach ($selectedYear?->topLevelPeriods ?? [] as $academicPeriod)
                        <option value="{{ $academicPeriod->id }}">
                            {{ $academicPeriod->display_name }}@if ($academicPeriod->isClosed()) ({{ $academicPeriod->status->label() }})@endif
                        </option>
                    @endforeach
                </select>
                <x-field-error name="academicPeriodId" />
            </div>
        </div>

        <fieldset class="flex flex-col gap-3">
            <legend class="mb-2 text-sm font-medium">Who attends</legend>
            <div>
                <label for="roster-mode" class="sr-only">Who attends</label>
                <select id="roster-mode" wire:model.live="rosterMode" class="{{ $controlClasses }} sm:w-72" {{ field_error_bindings('rosterMode') }}>
                    @foreach ($rosterModes as $mode)
                        <option value="{{ $mode->value }}">{{ school_roster_label($mode) }}</option>
                    @endforeach
                </select>
            </div>
            <x-field-error name="rosterMode" />

            @if ($choosesSections)
                @if ($selectedLevel === null)
                    <p class="text-sm text-muted-foreground">Choose {{ with_indefinite_article(strtolower(school_term('class_level', 'class'))) }} to see its {{ $sectionsTerm }}.</p>
                @elseif ($sections->isEmpty())
                    <p class="text-sm text-muted-foreground">No {{ $sectionsTerm }} in {{ $selectedLevel->name }} this year.</p>
                @else
                    <div class="flex flex-wrap gap-2" role="group" aria-label="{{ ucfirst($sectionsTerm) }}">
                        @foreach ($sections as $section)
                            <label wire:key="section-{{ $section->id }}" class="flex min-h-11 cursor-pointer items-center gap-2 rounded-md border px-3 text-sm select-none has-[:checked]:border-foreground">
                                <input type="checkbox" value="{{ $section->id }}" wire:model="academicCycleSectionIds" class="size-4 rounded border-input">
                                {{ $section->label ?? $section->name }}
                            </label>
                        @endforeach
                    </div>
                @endif
                <x-field-error name="academicCycleSectionIds" />
                <x-field-error name="academicCycleSectionIds.*" />
            @elseif ($rosterMode === \App\Enums\RosterMode::AcademicLevel->value)
                <p class="text-sm">Everyone in {{ $selectedLevel?->name ?? 'the '.strtolower(school_term('class_level', 'class')) }}</p>
            @elseif ($rosterMode === \App\Enums\RosterMode::IndividualRoster->value)
                @if ($learners->isEmpty())
                    <p class="text-sm text-muted-foreground">{{ $selectedLevel === null ? 'Choose '.with_indefinite_article(strtolower(school_term('class_level', 'class'))).' to see its learners.' : 'No learners in '.$selectedLevel->name.' yet.' }}</p>
                @else
                    <ul class="max-h-72 divide-y overflow-y-auto border-y" aria-label="Learners">
                        @foreach ($learners as $learner)
                            <li wire:key="learner-{{ $learner->id }}">
                                <label class="flex min-h-11 cursor-pointer items-center gap-3 text-sm select-none">
                                    <input type="checkbox" value="{{ $learner->id }}" wire:model="studentRecordIds" class="size-4 rounded border-input">
                                    <span class="min-w-0 flex-1 truncate">{{ $learner->user?->name ?? $learner->admission_number }}</span>
                                    <span class="text-muted-foreground">{{ $isGroup ? $learner->academicCycleSection?->qualifiedName() : ($learner->academicCycleSection?->label ?? $learner->academicCycleSection?->name) }}</span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <x-field-error name="studentRecordIds" />
                <x-field-error name="studentRecordIds.*" />
            @endif
        </fieldset>

        <div class="flex flex-col gap-3">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">{{ ucfirst($subjectsTerm) }}</h2>
                    <p class="text-sm text-muted-foreground">Add each {{ $subjectTerm }} for this class and term. Closed terms stay draft until the term is open again.</p>
                </div>
                @if ($subjects->isEmpty())
                    <a href="{{ route('subjects.create', array_filter(['setup' => $setup ? 1 : null, 'academic_year_id' => $academicYearId])) }}" class="text-sm font-medium underline underline-offset-4">Create a {{ $subjectTerm }} first</a>
                @endif
            </div>

            <div class="overflow-x-auto rounded-md border">
                <table class="w-full min-w-[40rem] text-sm" aria-label="{{ ucfirst($subjectsTerm) }} to add">
                    <thead class="border-b bg-muted/40 text-left">
                        <tr>
                            <th scope="col" class="px-3 py-2 font-medium">{{ school_term('course', 'Subject') }}</th>
                            <th scope="col" class="px-3 py-2 font-medium">Name</th>
                            <th scope="col" class="px-3 py-2 font-medium">Periods a week</th>
                            <th scope="col" class="px-3 py-2 font-medium">Capacity</th>
                            <th scope="col" class="px-3 py-2 font-medium"><span class="sr-only">Remove row</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            <tr wire:key="offering-row-{{ $index }}" class="border-b last:border-b-0">
                                <td class="px-3 py-2 align-top">
                                    <label for="row-subject-{{ $index }}" class="sr-only">{{ school_term('course', 'Subject') }} for row {{ $index + 1 }}</label>
                                    <select id="row-subject-{{ $index }}" wire:model="rows.{{ $index }}.subject_id" class="{{ $controlClasses }}" {{ field_error_bindings('rows.'.$index.'.subject_id') }}>
                                        <option value="">Choose</option>
                                        @foreach ($subjects as $subject)
                                            <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-field-error name="rows.{{ $index }}.subject_id" class="mt-1" />
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <label for="row-name-{{ $index }}" class="sr-only">Name for row {{ $index + 1 }}</label>
                                    <input type="text" id="row-name-{{ $index }}" wire:model="rows.{{ $index }}.name" maxlength="100" placeholder="Optional" class="{{ $controlClasses }}" {{ field_error_bindings('rows.'.$index.'.name') }}>
                                    <x-field-error name="rows.{{ $index }}.name" class="mt-1" />
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <label for="row-periods-{{ $index }}" class="sr-only">Periods a week for row {{ $index + 1 }}</label>
                                    <input type="number" id="row-periods-{{ $index }}" wire:model="rows.{{ $index }}.planned_periods_per_week" min="1" max="80" class="{{ $controlClasses }}" {{ field_error_bindings('rows.'.$index.'.planned_periods_per_week') }}>
                                    <x-field-error name="rows.{{ $index }}.planned_periods_per_week" class="mt-1" />
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <label for="row-capacity-{{ $index }}" class="sr-only">Capacity for row {{ $index + 1 }}</label>
                                    <input type="number" id="row-capacity-{{ $index }}" wire:model="rows.{{ $index }}.capacity" min="1" max="5000" placeholder="No limit" class="{{ $controlClasses }}" {{ field_error_bindings('rows.'.$index.'.capacity') }}>
                                    <x-field-error name="rows.{{ $index }}.capacity" class="mt-1" />
                                </td>
                                <td class="px-3 py-2 align-top">
                                    <button
                                        type="button"
                                        class="h-11 select-none rounded-md px-3 text-sm font-medium text-muted-foreground hover:text-foreground disabled:opacity-50"
                                        wire:click="removeRow({{ $index }})"
                                        wire:loading.attr="disabled"
                                        @disabled(count($rows) <= 1)
                                        aria-label="Remove row {{ $index + 1 }}"
                                    >
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div>
                <april:button type="button" variant="outline" class="h-11 select-none" wire:click="addRow" wire:loading.attr="disabled">
                    Add another {{ $subjectTerm }}
                </april:button>
            </div>
        </div>

        <div class="flex flex-col-reverse gap-3 border-t pt-6 sm:flex-row sm:justify-end">
            <april:button-link href="{{ $setup && $academicYearId ? route('academic-years.setup', [$academicYearId, 'subjects']) : route('course-offerings.index') }}" variant="ghost" class="h-11 select-none">Cancel</april:button-link>
            <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="save">Add {{ $subjectsTerm }}</april:button>
        </div>
    </form>
</div>
