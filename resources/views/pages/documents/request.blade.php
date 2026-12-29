@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('document-requests.index'), 'text' => 'Document requests'],
    ['text' => $documentRequest->template->label(), 'active'],
]])

@section('title', $documentRequest->template->label())
@section('page_heading', $documentRequest->template->label().' for '.$documentRequest->subject->name)

@section('content')
    <div class="space-y-8">
        @livewire('official-document-request-details', ['documentRequest' => $documentRequest])

        @if ($mayIssue)
            @if ($documentRequest->template === \App\Enums\OfficialDocumentTemplate::ExperienceCertificate)
                @livewire('experience-certificate-form', ['staff' => $documentRequest->subject, 'documentRequestId' => $documentRequest->id])
            @else
                @livewire('official-document-form', ['person' => $documentRequest->subject, 'template' => $documentRequest->template->value, 'documentRequestId' => $documentRequest->id])
            @endif
        @endif
    </div>
@endsection
