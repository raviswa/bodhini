@extends('layouts.app', ['breadcrumbs' => $breadcrumbs])

@section('title', $template->label())
@section('page_heading', $template->label().' for '.$person->name)

@section('content')
    @livewire('official-document-form', ['person' => $person, 'template' => $template->value])
@endsection
