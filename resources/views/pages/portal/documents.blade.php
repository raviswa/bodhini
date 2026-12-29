@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('portal.overview'), 'text' => 'My school'],
    ['text' => 'Documents', 'active'],
]])

@section('title', 'Documents')
@section('page_heading', 'Official documents')

@section('content')
    <div class="space-y-6">
        <div>
            <p class="text-sm text-muted-foreground">
                @if (auth()->user()?->namesPortalChild($studentRecord))
                    Certificates and letters for {{ $studentRecord->user?->name ?? $studentRecord->admission_number }} at {{ $studentRecord->school->name }}.
                @else
                    Certificates and letters at {{ $studentRecord->school->name }}.
                @endif
            </p>
        </div>

        @livewire('official-document-requests', ['studentRecord' => $studentRecord])
    </div>
@endsection