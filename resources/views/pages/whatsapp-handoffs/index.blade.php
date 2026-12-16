@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('whatsapp-handoffs.index'), 'text' => 'WhatsApp handoffs', 'active'],
]])

@section('title', 'WhatsApp handoffs')
@section('page_heading', 'WhatsApp handoffs')

@section('content')
    <livewire:whatsapp-handoff-inbox />
@endsection