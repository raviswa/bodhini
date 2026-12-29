@extends('layouts.app', ['breadcrumbs' => $breadcrumbs])

@section('title', 'Experience certificate')
@section('page_heading', 'Experience certificate for '.$staff->name)

@section('content')
    @livewire('experience-certificate-form', ['staff' => $staff])
@endsection
