@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('scanner-devices.index'), 'text' => 'Scanner devices', 'active'],
]])

@section('title', 'Scanner devices')
@section('page_heading', 'Scanner devices')

@section('content')
    <div class="flex flex-col gap-6">
        @can('scan attendance')
            <p class="text-sm text-muted-foreground">
                Open the mobile scanner PWA:
                <a href="{{ route('scanner.app') }}" class="font-medium text-primary-foreground underline" target="_blank" rel="noopener">Scanner app</a>
                (add to home screen after opening).
            </p>
        @endcan
        @can('manage attendance settings')
            @livewire('attendance-settings-form')
        @endcan
        @livewire('scanner-device-manager')
    </div>
@endsection
