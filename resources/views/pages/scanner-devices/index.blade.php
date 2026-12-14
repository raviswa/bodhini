@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('scanner-devices.index'), 'text' => 'Scanner devices', 'active'],
]])

@section('title', 'Scanner devices')
@section('page_heading', 'Scanner devices')

@section('content')
    <div class="flex flex-col gap-6">
        @can('manage attendance settings')
            @livewire('attendance-settings-form')
        @endcan
        @livewire('scanner-device-manager')
    </div>
@endsection
