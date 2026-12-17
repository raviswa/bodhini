@extends('layouts.app', ['breadcrumbs' => [
    ['href' => route('dashboard'), 'text' => 'Dashboard'],
    ['href' => route('course-offerings.index'), 'text' => school_terms('course', 'Course').' being taught'],
    ['href' => route('course-offerings.create'), 'text' => 'Add '.strtolower(school_terms('course', 'subjects')), 'active'],
]])

@section('title', 'Add '.school_terms('course', 'subjects').' to this year')
@section('page_heading', 'Add '.school_terms('course', 'subjects').' to this year')

@section('content')
    @livewire('create-course-offering', ['academicYearId' => request()->integer('academic_year_id') ?: null, 'setup' => request()->boolean('setup')])
@endsection
