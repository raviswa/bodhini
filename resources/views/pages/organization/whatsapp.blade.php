@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('organizations.index'), 'text' => 'Organizations'],
    ['href' => route('organizations.show', $organization), 'text' => $organization->name],
    ['href' => route('organizations.whatsapp', $organization), 'text' => 'School WhatsApp', 'active'],
]])

@section('title', 'School WhatsApp')

@section('page_heading', 'School WhatsApp')

@section('content')
    <div class="mx-auto max-w-4xl space-y-4">
        <p class="text-sm text-muted-foreground">Connect your academy’s WhatsApp Business number through Autom8. Org default sends when a campus has no dedicated number.</p>

        <livewire:organization-whatsapp-connect :organization="$organization" />
    </div>
@endsection
