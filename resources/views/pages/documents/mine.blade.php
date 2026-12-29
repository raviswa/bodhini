@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['text' => 'My letters', 'active'],
]])

@section('title', 'My letters')
@section('page_heading', 'My letters')

@section('content')
    @livewire('official-document-requests')
@endsection
