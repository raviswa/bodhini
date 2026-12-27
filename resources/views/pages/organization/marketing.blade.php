@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('organizations.index'), 'text' => 'Organizations'],
    ['href' => route('organizations.show', $organization), 'text' => $organization->name],
    ['href' => route('organizations.marketing', $organization), 'text' => 'Marketing', 'active'],
]])

@section('title', 'Marketing')

@section('page_heading', 'Marketing')

@section('content')
    <div class="mx-auto max-w-4xl space-y-4">
        <p class="text-sm text-muted-foreground">Send WhatsApp campaigns to guardians who opted in. Delivery, consent, and usage stay with Autom8.</p>

        <livewire:organization-marketing-desk :organization="$organization" />
    </div>
@endsection
