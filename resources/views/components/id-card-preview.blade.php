@props([
    'face',
    'side' => 'front',
    'size' => 'tile',
])

@php
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $widthMm = $isLandscape ? 85.2 : 53.8;
    $heightMm = $isLandscape ? 53.6 : 85.2;
    $scale = match ($size) {
        'hero' => $isLandscape ? 0.92 : 0.78,
        'pattern' => $isLandscape ? 0.48 : 0.42,
        default => $isLandscape ? 0.46 : 0.40,
    };
@endphp

<div
    {{ $attributes->class('overflow-hidden rounded-sm border border-black/10 bg-white shadow-sm') }}
    style="width: calc({{ $widthMm }}mm * {{ $scale }}); height: calc({{ $heightMm }}mm * {{ $scale }});"
    aria-hidden="true"
>
    <div
        class="pointer-events-none"
        style="width: {{ $widthMm }}mm; height: {{ $heightMm }}mm; transform: scale({{ $scale }}); transform-origin: top left;"
    >
        @if ($side === 'back')
            @include('prints.id-cards.back', ['face' => $face])
        @else
            @include('prints.id-cards.face', ['face' => $face])
        @endif
    </div>
</div>
