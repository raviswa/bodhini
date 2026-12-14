<div class="flex flex-col gap-10">
    @php
        $controlClasses = 'mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring';
        $learnerName = fn ($place) => $place->studentRecord?->user?->name ?? $place->studentRecord?->admission_number ?? '—';
        $weekdays = [0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday'];
    @endphp

    <section class="flex flex-col gap-3" aria-labelledby="program-heading">
        <div class="flex items-center justify-between gap-3">
            <h2 id="program-heading" class="text-base font-semibold">The programme</h2>
            @if ($canWrite && !$isEditing)
                <april:button type="button" variant="outline" class="h-11 select-none" wire:click="startEditing">
                    <x-lucide-pencil class="mr-2 size-4" aria-hidden="true" />Change
                </april:button>
            @endif
        </div>

        @if ($isEditing)
            <form wire:submit="save" class="flex flex-col gap-3" aria-label="Change the programme">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="name" class="text-sm text-muted-foreground">Name</label>
                        <input id="name" wire:model="name" required maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('name') }}>
                        <x-field-error name="name" class="mt-1" />
                    </div>
                    <div>
                        <label for="description" class="text-sm text-muted-foreground">What it is (optional)</label>
                        <input id="description" wire:model="description" maxlength="1000" class="{{ $controlClasses }}" {{ field_error_bindings('description') }}>
                        <x-field-error name="description" class="mt-1" />
                    </div>
                </div>
                <label class="flex min-h-11 select-none items-center gap-3 text-sm">
                    <input type="checkbox" wire:model="isActive" class="size-4 rounded border-input">
                    Open. A closed programme gives no new places; the places held keep running.
                </label>
                <div class="flex justify-end gap-2">
                    <april:button type="button" variant="ghost" class="h-11 select-none" wire:click="stopEditing">Cancel</april:button>
                    <april:button type="submit" class="h-11 select-none" wire:loading.attr="disabled" wire:target="save">Save</april:button>
                </div>
            </form>
        @else
            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-muted-foreground">Kind</dt>
                    <dd>{{ $program->type->label() }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">State</dt>
                    <dd>{{ $program->is_active ? 'Open' : 'Closed' }}</dd>
                </div>
                <div>
                    <dt class="text-muted-foreground">Taking part now</dt>
                    <dd>{{ $running->count() }} of {{ $program->participations->count() }} places given</dd>
                </div>
                <div class="sm:col-span-3">
                    <dt class="text-muted-foreground">What it is</dt>
                    <dd>{{ $program->description ?? '—' }}</dd>
                </div>
            </dl>
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="batches-heading">
        <h2 id="batches-heading" class="text-base font-semibold">Batches</h2>
        <div>
            <label for="selected_batch_id" class="text-sm text-muted-foreground">Working batch</label>
            <select id="selected_batch_id" wire:model.live="selectedBatchId" class="{{ $controlClasses }}" {{ field_error_bindings('selectedBatchId') }}>
                <option value="">Choose a batch</option>
                @foreach ($batches as $batch)
                    <option value="{{ $batch->id }}">{{ $batch->name }}{{ $batch->capacity ? ' · cap '.$batch->capacity : '' }}{{ $batch->is_active ? '' : ' · closed' }}</option>
                @endforeach
            </select>
            <x-field-error name="selectedBatchId" class="mt-1" />
        </div>

        @if ($canWrite && $program->is_active)
            <form wire:submit="saveBatch" class="grid gap-3 sm:grid-cols-3 sm:items-end" aria-label="Add a batch">
                <div>
                    <label for="batch_name" class="text-sm text-muted-foreground">New batch name</label>
                    <input id="batch_name" wire:model="batchName" maxlength="100" class="{{ $controlClasses }}" {{ field_error_bindings('batchName') }}>
                    <x-field-error name="batchName" class="mt-1" />
                </div>
                <div>
                    <label for="batch_capacity" class="text-sm text-muted-foreground">Capacity (optional)</label>
                    <input id="batch_capacity" type="number" min="1" wire:model="batchCapacity" class="{{ $controlClasses }}" {{ field_error_bindings('batchCapacity') }}>
                    <x-field-error name="batchCapacity" class="mt-1" />
                </div>
                <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="saveBatch">Add batch</april:button>
            </form>
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="places-heading">
        <h2 id="places-heading" class="text-base font-semibold">Places</h2>

        @if ($program->participations->isEmpty())
            <p class="text-sm text-muted-foreground">Nobody takes part yet.</p>
        @else
            <ul class="divide-y border-y">
                @foreach ($program->participations as $place)
                    <li wire:key="place-{{ $place->id }}" @class(['flex items-center gap-3 py-3', 'text-muted-foreground' => !$place->status->isRunning()])>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $learnerName($place) }}</p>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ $place->status->label() }} · {{ $place->batch?->name ?? 'No batch' }} · from {{ $place->starts_on?->format('j M Y') ?? '—' }}{{ $place->ends_on ? ' to '.$place->ends_on->format('j M Y') : '' }}
                                · {{ $place->schedule ?? '—' }} · run by {{ $place->staff?->name ?? '—' }}
                            </p>
                        </div>
                        @if ($canWrite && $place->status->allowedNext() !== [])
                            <april:dropdown-menu>
                                <slot:trigger>
                                    <april:button type="button" variant="ghost" size="icon" class="size-11 select-none" aria-label="Move the place of {{ $learnerName($place) }}">
                                        <x-lucide-ellipsis class="size-4" />
                                    </april:button>
                                </slot:trigger>
                                <slot:content align="end">
                                    @foreach ($place->status->allowedNext() as $next)
                                        <april:dropdown-menu-item wire:click="movePlace({{ $place->id }}, '{{ $next->value }}', '{{ $place->status->value }}')">Mark as {{ Str::lower($next->label()) }}</april:dropdown-menu-item>
                                    @endforeach
                                </slot:content>
                            </april:dropdown-menu>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($canWrite && $program->is_active)
            <form wire:submit="givePlace" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end" aria-label="Give a learner a place">
                <div class="sm:col-span-2">
                    <label for="student_record_id" class="text-sm text-muted-foreground">Learner</label>
                    <select id="student_record_id" wire:model="studentRecordId" required class="{{ $controlClasses }}" {{ field_error_bindings('studentRecordId') }}>
                        <option value="">Choose a learner</option>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}">{{ $student->user?->name ?? '—' }} · {{ $student->admission_number }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="studentRecordId" class="mt-1" />
                </div>
                <div>
                    <label for="starts_on" class="text-sm text-muted-foreground">Starts on</label>
                    <input type="date" id="starts_on" wire:model="startsOn" required class="{{ $controlClasses }}" {{ field_error_bindings('startsOn') }}>
                    <x-field-error name="startsOn" class="mt-1" />
                </div>
                <div>
                    <label for="schedule" class="text-sm text-muted-foreground">Note (optional)</label>
                    <input id="schedule" wire:model="schedule" maxlength="255" placeholder="Tuesday, 15:30" class="{{ $controlClasses }}" {{ field_error_bindings('schedule') }}>
                    <x-field-error name="schedule" class="mt-1" />
                </div>
                <div class="sm:col-span-2">
                    <label for="staff_id" class="text-sm text-muted-foreground">Mentor (optional)</label>
                    <select id="staff_id" wire:model="staffId" class="{{ $controlClasses }}" {{ field_error_bindings('staffId') }}>
                        <option value="">Nobody yet</option>
                        @foreach ($staff as $person)
                            <option value="{{ $person->id }}">{{ $person->name }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="staffId" class="mt-1" />
                </div>
                <div class="flex flex-wrap gap-2 sm:col-span-2 lg:justify-self-end">
                    <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="givePlace">
                        <x-lucide-user-plus class="mr-2 size-4" aria-hidden="true" />Give a place
                    </april:button>
                    <april:button type="button" variant="ghost" class="h-11 select-none" wire:click="enqueueWaitlist" wire:loading.attr="disabled" wire:target="enqueueWaitlist">
                        Add to waitlist
                    </april:button>
                </div>
            </form>
        @elseif ($canWrite)
            <p class="text-sm text-muted-foreground">The programme is closed, so it gives no new places.</p>
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="waitlist-heading">
        <div class="flex items-center justify-between gap-3">
            <h2 id="waitlist-heading" class="text-base font-semibold">Waitlist</h2>
            @if ($canWrite && $selectedBatch)
                <april:button type="button" variant="outline" class="h-11 select-none" wire:click="promoteWaitlist" wire:loading.attr="disabled" wire:target="promoteWaitlist">
                    Promote next
                </april:button>
            @endif
        </div>

        @if (!$selectedBatch)
            <p class="text-sm text-muted-foreground">Choose a batch to see its waitlist.</p>
        @elseif ($selectedBatch->waitlistEntries->isEmpty())
            <p class="text-sm text-muted-foreground">Nobody is waiting for this batch.</p>
        @else
            <ul class="divide-y border-y">
                @foreach ($selectedBatch->waitlistEntries as $entry)
                    <li wire:key="wait-{{ $entry->id }}" class="flex items-center gap-3 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $entry->studentRecord?->user?->name ?? '—' }}</p>
                            <p class="text-xs text-muted-foreground">#{{ $entry->position }} · {{ $entry->status->label() }}</p>
                        </div>
                        @if ($canWrite && $entry->status->isOpen())
                            <april:button type="button" variant="ghost" class="h-11 select-none" wire:click="withdrawWaitlist({{ $entry->id }})">Withdraw</april:button>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="sessions-heading">
        <h2 id="sessions-heading" class="text-base font-semibold">Sessions</h2>

        @if (!$selectedBatch)
            <p class="text-sm text-muted-foreground">Choose a batch to manage sessions.</p>
        @else
            @if ($selectedBatch->sessions->isEmpty())
                <p class="text-sm text-muted-foreground">No weekly windows yet. Attendance can still resolve a single place without a schedule.</p>
            @else
                <ul class="divide-y border-y">
                    @foreach ($selectedBatch->sessions as $session)
                        <li wire:key="session-{{ $session->id }}" class="flex items-center gap-3 py-3">
                            <div class="min-w-0 flex-1 text-sm">
                                {{ $session->weekday === null ? 'Every day' : ($weekdays[$session->weekday] ?? 'Day '.$session->weekday) }}
                                · {{ \Illuminate\Support\Str::of((string) $session->starts_at)->substr(0, 5) }}–{{ \Illuminate\Support\Str::of((string) $session->ends_at)->substr(0, 5) }}
                                · {{ $session->facility?->name ?? 'No room' }}
                                {{ $session->is_active ? '' : ' · inactive' }}
                            </div>
                            @if ($canWrite)
                                <april:button type="button" variant="ghost" class="h-11 select-none" wire:click="removeSession({{ $session->id }})">Remove</april:button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canWrite)
                <form wire:submit="addSession" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end" aria-label="Add a session">
                    <div>
                        <label for="session_weekday" class="text-sm text-muted-foreground">Weekday</label>
                        <select id="session_weekday" wire:model="sessionWeekday" class="{{ $controlClasses }}" {{ field_error_bindings('sessionWeekday') }}>
                            <option value="">Every day</option>
                            @foreach ($weekdays as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="sessionWeekday" class="mt-1" />
                    </div>
                    <div>
                        <label for="session_starts_at" class="text-sm text-muted-foreground">Starts</label>
                        <input id="session_starts_at" type="time" wire:model="sessionStartsAt" class="{{ $controlClasses }}" {{ field_error_bindings('sessionStartsAt') }}>
                        <x-field-error name="sessionStartsAt" class="mt-1" />
                    </div>
                    <div>
                        <label for="session_ends_at" class="text-sm text-muted-foreground">Ends</label>
                        <input id="session_ends_at" type="time" wire:model="sessionEndsAt" class="{{ $controlClasses }}" {{ field_error_bindings('sessionEndsAt') }}>
                        <x-field-error name="sessionEndsAt" class="mt-1" />
                    </div>
                    <div>
                        <label for="session_facility_id" class="text-sm text-muted-foreground">Room (optional)</label>
                        <select id="session_facility_id" wire:model="sessionFacilityId" class="{{ $controlClasses }}" {{ field_error_bindings('sessionFacilityId') }}>
                            <option value="">No room</option>
                            @foreach ($facilities as $facility)
                                <option value="{{ $facility->id }}">{{ $facility->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="sessionFacilityId" class="mt-1" />
                    </div>
                    <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="addSession">Add session</april:button>
                </form>
            @endif
        @endif
    </section>

    <section class="flex flex-col gap-3" aria-labelledby="instructors-heading">
        <h2 id="instructors-heading" class="text-base font-semibold">Instructors</h2>

        @if (!$selectedBatch)
            <p class="text-sm text-muted-foreground">Choose a batch to assign instructors.</p>
        @else
            @if ($selectedBatch->instructors->isEmpty())
                <p class="text-sm text-muted-foreground">No instructors assigned yet.</p>
            @else
                <ul class="divide-y border-y">
                    @foreach ($selectedBatch->instructors as $assignment)
                        <li wire:key="instructor-{{ $assignment->id }}" class="flex items-center gap-3 py-3">
                            <div class="min-w-0 flex-1 text-sm">
                                {{ $assignment->user?->name ?? '—' }} · {{ $assignment->role->label() }}
                            </div>
                            @if ($canWrite)
                                <april:button type="button" variant="ghost" class="h-11 select-none" wire:click="removeInstructor({{ $assignment->id }})">Remove</april:button>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($canWrite)
                <form wire:submit="assignInstructor" class="grid gap-3 sm:grid-cols-3 sm:items-end" aria-label="Assign an instructor">
                    <div class="sm:col-span-1">
                        <label for="instructor_id" class="text-sm text-muted-foreground">Instructor</label>
                        <select id="instructor_id" wire:model="instructorId" class="{{ $controlClasses }}" {{ field_error_bindings('instructorId') }}>
                            <option value="">Choose staff</option>
                            @foreach ($staff as $person)
                                <option value="{{ $person->id }}">{{ $person->name }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="instructorId" class="mt-1" />
                    </div>
                    <div>
                        <label for="instructor_role" class="text-sm text-muted-foreground">Role</label>
                        <select id="instructor_role" wire:model="instructorRole" class="{{ $controlClasses }}" {{ field_error_bindings('instructorRole') }}>
                            @foreach ($instructorRoles as $role)
                                <option value="{{ $role->value }}">{{ $role->label() }}</option>
                            @endforeach
                        </select>
                        <x-field-error name="instructorRole" class="mt-1" />
                    </div>
                    <april:button type="submit" variant="outline" class="h-11 select-none" wire:loading.attr="disabled" wire:target="assignInstructor">Assign</april:button>
                </form>
            @endif
        @endif
    </section>

    @can('read programme fee ledger')
        <livewire:program-fee-templates :program="$program" :key="'program-fees-'.$program->id" />
        <livewire:program-fee-discount-rules :program="$program" :key="'program-fee-rules-'.$program->id" />
    @endcan

    @if (features()->enabled(App\Enums\Feature::Attendance))
        <livewire:program-attendance-settings :program="$program" :key="'program-att-'.$program->id" />
    @endif
</div>
