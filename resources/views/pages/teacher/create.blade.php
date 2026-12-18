@extends('layouts.app', ['breadcrumbs' => [
        ['href'=> route('dashboard'), 'text'=> 'Dashboard'],
        ['href'=> route('teachers.index'), 'text'=> 'Teachers'],
        ['href'=> route('teachers.create'), 'text'=> 'Add staff', 'active'],
]])

@section('title',  __('Add staff'))

@section('page_heading',   __('Add staff'))

@section('content' )
    @livewire('create-teacher-form')
@endsection