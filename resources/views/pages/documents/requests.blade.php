@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['text' => 'Document requests', 'active'],
]])

@section('title', 'Document requests')
@section('page_heading', 'Document requests')

@section('content')
    @livewire('official-document-request-inbox')
@endsection
