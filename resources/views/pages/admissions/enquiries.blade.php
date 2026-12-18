@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('admissions.enquiries.index'), 'text' => 'Admission enquiries', 'active'],
]])

@section('title', 'Admission enquiries')

@section('page_heading', 'Admission enquiries')

@section('content')
    <div class="mx-auto max-w-6xl space-y-4">
        <p class="text-sm text-muted-foreground">Enquiry → visit → admission. WhatsApp bot leads appear with source “WhatsApp bot lead”.</p>

        <livewire:admission-enquiries-board />
    </div>
@endsection
