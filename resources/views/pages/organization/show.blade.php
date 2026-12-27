@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('organizations.index'), 'text' => 'Organizations'],
    ['href' => route('organizations.show', $organization), 'text' => $organization->name, 'active'],
]])

@section('title', $organization->name)

@section('page_heading', $organization->name)

@section('content')
    <april:card>
        <slot:title>{{ $organization->name }}</slot:title>
        <slot:description>{{ $organization->code }}</slot:description>
        <slot:content class="space-y-6">
            <div class="rounded-lg border p-5">
                <h2 class="font-semibold">Subscription</h2>
                <p class="mt-1 text-sm text-muted-foreground">{{ $organization->subscription_status->label() }}@if ($organization->trial_ends_at) · trial ends {{ $organization->trial_ends_at->toFormattedDateString() }}@endif</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ $organization->subscription_status->lockMessage() }}</p>
                @can('manageSubscription', $organization)
                    <div class="mt-4">
                        @livewire('organization-subscription', ['organization' => $organization])
                    </div>
                @endcan
            </div>
            <div class="flex flex-wrap justify-end gap-2">
                @can('viewReports', $organization)
                    <april:button-link href="{{ route('organizations.dashboard', $organization) }}" variant="outline">Organization overview</april:button-link>
                @endcan
                <april:button-link href="{{ route('organizations.whatsapp', $organization) }}" variant="outline">School WhatsApp</april:button-link>
                <april:button-link href="{{ route('organizations.marketing', $organization) }}" variant="outline">Marketing</april:button-link>
                @can('manageMembers', $organization)
                    <april:button-link href="{{ route('organizations.members.index', $organization) }}" variant="outline">Members</april:button-link>
                @endcan
                @can('manageDomains', $organization)
                    <april:button-link href="{{ route('organizations.domains.index', $organization) }}" variant="outline">Web addresses</april:button-link>
                @endcan
                @can('manageDomains', $organization)
                    <april:button-link href="{{ route('organizations.billing-groups.index', $organization) }}" variant="outline">Billing groups</april:button-link>
                @endcan
                @can('manageCalendar', $organization)
                    <april:button-link href="{{ route('organizations.calendar-templates.index', $organization) }}" variant="outline">Calendar templates</april:button-link>
                @endcan
                @can('update', $organization)
                    <april:button-link href="{{ route('organizations.edit', $organization) }}">Organization settings</april:button-link>
                @endcan
            </div>
            <div>
                <h2 class="font-semibold">Campuses</h2>
                <p class="mt-1 text-sm text-muted-foreground">An organization administrator can manage campus setup. Operational access still needs a school membership and school role.</p>
            </div>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($organization->schools as $school)
                    @can('update', $school)
                        <a href="{{ route('schools.edit', $school) }}" class="rounded-lg border p-5 transition hover:bg-muted/50">
                            <p class="font-semibold">{{ $school->name }}</p>
                            <p class="text-sm text-muted-foreground">{{ $school->address ?: '—' }}</p>
                        </a>
                    @else
                        <div class="rounded-lg border p-5">
                            <p class="font-semibold">{{ $school->name }}</p>
                            <p class="text-sm text-muted-foreground">{{ $school->address ?: '—' }}</p>
                        </div>
                    @endcan
                @empty
                    <p class="text-muted-foreground">No campuses have been added.</p>
                @endforelse
            </div>
            @can('createForOrganization', [\App\Models\School::class, $organization])
                <april:button-link href="{{ route('schools.create') }}" class="h-11 select-none">Add campus</april:button-link>
            @endcan
        </slot:content>
    </april:card>
@endsection
