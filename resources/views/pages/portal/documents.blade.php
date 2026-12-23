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
                    Published documents for {{ $studentRecord->user?->name ?? $studentRecord->admission_number }} at {{ $studentRecord->school->name }}.
                @else
                    Published documents at {{ $studentRecord->school->name }}.
                @endif
            </p>
        </div>

        <april:card>
            <slot:title>Documents</slot:title>
            <slot:content>
                <x-empty-state icon="lucide-file-text" title="No documents yet"
                    description="The school will publish official documents here when they are ready." />
            </slot:content>
        </april:card>
    </div>
@endsection