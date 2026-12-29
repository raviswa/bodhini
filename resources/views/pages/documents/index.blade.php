@extends('layouts.app', ['breadcrumbs' => $breadcrumbs])

@section('title', 'Certificates and letters')
@section('page_heading', 'Certificates and letters for '.$person->name)

@section('content')
    <ul class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($items as $item)
            <li class="flex flex-col gap-3 rounded-md border p-4">
                <h2 class="text-base font-semibold">{{ $item['template']->label() }}</h2>
                <p class="flex-1 text-sm text-muted-foreground">{{ $item['template']->description() }}</p>
                @if ($item['refusal'])
                    <p class="text-sm text-destructive">{{ $item['refusal'] }}</p>
                @else
                    <div>
                        <april:button-link href="{{ $item['url'] }}" variant="outline" aria-label="Prepare {{ $item['template']->label() }}">Prepare</april:button-link>
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endsection
