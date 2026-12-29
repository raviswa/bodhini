@extends('layouts.app', ['breadcrumbs' => [
     ['href'=> route('dashboard'), 'text'=> 'Dashboard'],
    ['href'=> route('teachers.index'), 'text'=> 'Teachers'],
    ['href'=> route('teachers.show', $teacher->id), 'text'=> "View $teacher->name's profile", 'active'],
]])

@section('title', __("$teacher->name's profile"))

@section('page_heading', __("$teacher->name's profile") )

@section('page_actions')
    @if ($mayIssueCertificate)
        <april:button-link href="{{ route('teachers.documents.index', $teacher) }}" variant="outline">
            <x-lucide-printer class="mr-2 size-4" />
            Certificates and letters
        </april:button-link>
    @endif
@endsection

@section('content')
    @livewire('show-teacher-profile', ['teacher' => $teacher])
@endsection
