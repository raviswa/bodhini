@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('attendance.staff-qr'), 'text' => 'Staff QR attendance', 'active'],
]])

@section('title', 'Staff QR attendance')
@section('page_heading', 'Staff QR attendance')

@section('content')
    @livewire('staff-qr-attendance-register')
@endsection