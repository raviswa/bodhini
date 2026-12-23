@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('id-cards.index'), 'text' => 'ID cards', 'active'],
]])

@section('title', 'ID cards')
@section('page_heading', 'ID cards')

@section('content')
    <div class="space-y-6">
        @can('create', App\Models\IdCardTemplate::class)
            <april:card>
                <slot:title>Card template</slot:title>
                <slot:description>Choose a card layout, portrait or landscape, and the campus colours. Each design shows a preview of the printed card. Printed details come from this school and its children.</slot:description>
                <slot:content>
                    @livewire('id-card-template-form')
                </slot:content>
            </april:card>
        @endcan

        <april:card>
            <slot:title>Children</slot:title>
            <slot:description>Find a child, see whether a photo is on file, and issue or reprint their card.</slot:description>
            <slot:content>
                <form method="GET" action="{{ route('id-cards.index') }}" class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
                    <div class="min-w-0 flex-1">
                        <label for="id-card-search" class="text-sm text-muted-foreground">Search by name or admission number</label>
                        <input id="id-card-search" type="search" name="q" value="{{ $search }}" class="mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                    </div>
                    <div>
                        <label for="id-card-photos" class="text-sm text-muted-foreground">Photos</label>
                        <select id="id-card-photos" name="photos" class="mt-1 h-11 w-full rounded-md border border-input bg-background px-3 text-sm">
                            <option value="with" @selected($photos === 'with')>With a photo</option>
                            <option value="missing" @selected($photos === 'missing')>No photo</option>
                            <option value="all" @selected($photos === 'all')>All children</option>
                        </select>
                    </div>
                    <april:button type="submit" class="h-11">Search</april:button>
                </form>

                @if ($learners->isEmpty())
                    <p class="text-sm text-gray-600">
                        @if ($photos === 'with')
                            No children with a photo on file match this search.
                        @elseif ($photos === 'missing')
                            No children without a photo match this search.
                        @else
                            No children match this search.
                        @endif
                    </p>
                @else
                    <div class="relative overflow-x-auto">
                        <table class="min-w-full text-sm">
                            <thead>
                                <tr class="border-b text-left text-gray-500">
                                    <th class="py-2 pr-3 font-medium">Child</th>
                                    <th class="py-2 pr-3 font-medium">Photo</th>
                                    <th class="py-2 pr-3 font-medium">Card</th>
                                    <th class="py-2 font-medium">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($learners as $learner)
                                    <tr class="border-b border-gray-100">
                                        <td class="py-2 pr-3">
                                            <a href="{{ $learner['show_url'] }}" class="font-medium underline-offset-2 hover:underline">{{ $learner['name'] }}</a>
                                            @if (filled($learner['admission_number']))
                                                <span class="block text-gray-500">{{ $learner['admission_number'] }}</span>
                                            @endif
                                        </td>
                                        <td class="py-2 pr-3">
                                            @if ($learner['has_photo'])
                                                <span>Photo on file</span>
                                                @unless ($learner['photo_consent'])
                                                    <span class="block text-amber-700">Photo on ID consent needed</span>
                                                @endunless
                                            @else
                                                <span class="text-gray-500">No photo</span>
                                            @endif
                                        </td>
                                        <td class="py-2 pr-3">
                                            {{ $learner['credential']?->card_number ?? 'No card yet' }}
                                        </td>
                                        <td class="py-2">
                                            @if ($learner['credential'])
                                                <form method="POST" action="{{ route('id-cards.print') }}" data-download="true">
                                                    @csrf
                                                    <input type="hidden" name="credential_ids[]" value="{{ $learner['credential']->id }}">
                                                    <april:button type="submit" variant="outline" class="h-9" aria-label="Reprint card for {{ $learner['name'] }}">Reprint</april:button>
                                                </form>
                                            @elseif ($learner['has_photo'] && $learner['photo_consent'])
                                                <form method="POST" action="{{ route('id-cards.issue-and-print') }}" data-download="true">
                                                    @csrf
                                                    <input type="hidden" name="subject_type" value="student_record">
                                                    <input type="hidden" name="subject_id" value="{{ $learner['student_record_id'] }}">
                                                    <april:button type="submit" class="h-9" aria-label="Issue and print card for {{ $learner['name'] }}">Issue &amp; print</april:button>
                                                </form>
                                            @elseif ($learner['has_photo'])
                                                <a href="{{ $learner['show_url'] }}" class="text-sm underline-offset-2 hover:underline">Record consent</a>
                                            @else
                                                <a href="{{ route('students.edit', $learner['user_id']) }}" class="text-sm underline-offset-2 hover:underline">Add photo</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $learners->links('components.pagination-links-view') }}</div>
                @endif
            </slot:content>
        </april:card>

        <april:card>
            <slot:title>Missing photos</slot:title>
            <slot:description>Active cards that will print with a “No photo” placeholder until a profile photo is uploaded.</slot:description>
            <slot:content>
                @if ($missingPhotos->isEmpty())
                    <p class="text-sm text-gray-600">Everyone with an active card has a photo on file.</p>
                @else
                    <ul class="divide-y text-sm">
                        @foreach ($missingPhotos as $row)
                            <li class="flex items-center justify-between py-2">
                                <span>{{ $row['name'] }}</span>
                                <span class="text-gray-500">{{ $row['subject_label'] }} · {{ $row['credential']->card_number }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </slot:content>
        </april:card>

        <april:card>
            <slot:title>Active cards</slot:title>
            <slot:description>
                Printed cards include a QR code that opens the verification page.
            </slot:description>
            <slot:content>
                @if (!$template)
                    <p class="text-sm text-amber-700">Save a template before printing.</p>
                @elseif ($credentials->isEmpty())
                    <p class="text-sm text-gray-600">No active cards yet. Search for a child with a photo and issue the card from the list above.</p>
                @else
                    <form method="POST" action="{{ route('id-cards.print') }}" class="space-y-4" data-download="true">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b text-left text-gray-500">
                                        <th class="py-2 pr-3 font-medium">Print</th>
                                        <th class="py-2 pr-3 font-medium">Name</th>
                                        <th class="py-2 pr-3 font-medium">Card</th>
                                        <th class="py-2 pr-3 font-medium">Type</th>
                                        <th class="py-2 font-medium">Issued</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($credentials as $row)
                                        <tr class="border-b border-gray-100">
                                            <td class="py-2 pr-3">
                                                <input type="checkbox" name="credential_ids[]" value="{{ $row['credential']->id }}" class="rounded border-gray-300" aria-label="Print card for {{ $row['name'] }}">
                                            </td>
                                            <td class="py-2 pr-3 font-medium">{{ $row['name'] }}</td>
                                            <td class="py-2 pr-3">{{ $row['credential']->card_number }}</td>
                                            <td class="py-2 pr-3">{{ $row['credential']->subject_type->label() }}</td>
                                            <td class="py-2">{{ $row['credential']->issued_at?->toDateString() }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('credential_ids')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <april:button type="submit">Download PDF</april:button>
                    </form>
                @endif
            </slot:content>
        </april:card>
    </div>
@endsection
