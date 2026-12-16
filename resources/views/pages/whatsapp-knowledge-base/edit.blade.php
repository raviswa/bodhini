@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('whatsapp-knowledge-base.edit'), 'text' => 'WhatsApp FAQ', 'active'],
]])

@section('title', 'WhatsApp FAQ')
@section('page_heading', 'WhatsApp FAQ')

@section('content')
    <livewire:campus-knowledge-base-form />
@endsection