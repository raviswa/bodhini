@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['text' => 'Signatures and seal', 'active'],
]])

@section('title', 'Signatures and seal')
@section('page_heading', 'Signatures and seal')

@section('content')
    @livewire('official-document-signature-settings')
@endsection
