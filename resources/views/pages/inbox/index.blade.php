@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['text' => 'Inbox', 'active'],
]])

@section('title', 'Inbox')
@section('page_heading', 'Inbox')

@section('content')
    @livewire('work-inbox-list')
@endsection
