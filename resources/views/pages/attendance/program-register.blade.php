@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['text' => $title, 'active'],
]])

@section('title', $title)
@section('page_heading', $title)

@section('content')
    <livewire:program-attendance-register :family="$family" :key="'program-attendance-'.$family" />
@endsection
