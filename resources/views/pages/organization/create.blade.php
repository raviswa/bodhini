@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('organizations.index'), 'text' => 'Organizations'],
    ['href' => route('organizations.create'), 'text' => 'Onboard a school', 'active'],
]])

@section('title', __('Onboard a school'))

@section('page_heading', __('Onboard a school'))

@section('content')
    @livewire('onboard-organization-form')
@endsection
