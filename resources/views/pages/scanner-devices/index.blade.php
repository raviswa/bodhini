@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('scanner-devices.index'), 'text' => 'Scanner devices', 'active'],
]])

@section('title', 'Scanner devices')
@section('page_heading', 'Scanner devices')

@section('content')
    @livewire('scanner-device-manager')
@endsection
