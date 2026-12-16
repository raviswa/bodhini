@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('guardian-leave.index'), 'text' => 'Guardian leave', 'active'],
]])

@section('title', 'Guardian leave')
@section('page_heading', 'Guardian leave')

@section('content')
    <livewire:guardian-leave-inbox />
@endsection