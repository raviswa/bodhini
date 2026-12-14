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
                <slot:description>Pick one of the twelve packed designs and override colours for this campus.</slot:description>
                <slot:content>
                    @livewire('id-card-template-form')
                </slot:content>
            </april:card>
        @endcan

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
                Reprint without a QR code uses the saved face only — the scan token is shown once at issue.
                Use “Issue &amp; print” on a child or staff record when you need the QR on the PDF.
            </slot:description>
            <slot:content>
                @if (!$template)
                    <p class="text-sm text-amber-700">Save a template before printing.</p>
                @elseif ($credentials->isEmpty())
                    <p class="text-sm text-gray-600">No active cards yet. Issue a card from a child or staff profile.</p>
                @else
                    <form method="POST" action="{{ route('id-cards.print') }}" class="space-y-4">
                        @csrf
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-sm">
                                <thead>
                                    <tr class="border-b text-left text-gray-500">
                                        <th class="py-2 pr-3 font-medium">Print</th>
                                        <th class="py-2 pr-3 font-medium">Card</th>
                                        <th class="py-2 pr-3 font-medium">Type</th>
                                        <th class="py-2 font-medium">Issued</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($credentials as $credential)
                                        <tr class="border-b border-gray-100">
                                            <td class="py-2 pr-3">
                                                <input type="checkbox" name="credential_ids[]" value="{{ $credential->id }}" class="rounded border-gray-300">
                                            </td>
                                            <td class="py-2 pr-3 font-medium">{{ $credential->card_number }}</td>
                                            <td class="py-2 pr-3">{{ $credential->subject_type->label() }}</td>
                                            <td class="py-2">{{ $credential->issued_at?->toDateString() }}</td>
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
