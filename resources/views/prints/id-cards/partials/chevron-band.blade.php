@php
    /** @var array $face */
    $c = $face['colours'];
    $direction = $direction ?? 'down';
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $half = $isLandscape ? '42.6mm' : '26.9mm';
    $peak = $isLandscape ? '4.4mm' : '5.6mm';
@endphp
@if ($direction === 'up')
    <div class="id-card-motif-a-frame" style="height: 0; border-left: {{ $half }} solid {{ $c['background'] }}; border-right: {{ $half }} solid {{ $c['background'] }}; border-bottom: {{ $peak }} solid {{ $c['primary'] }};"></div>
    <div style="height: 1.6mm; background: {{ $c['secondary'] }};"></div>
    <div style="height: 1.1mm; background: {{ $c['primary'] }};"></div>
@else
    <div class="id-card-motif-vee" style="height: 0; border-left: {{ $half }} solid {{ $c['primary'] }}; border-right: {{ $half }} solid {{ $c['primary'] }}; border-top: {{ $peak }} solid {{ $c['background'] }};"></div>
    <div style="height: 1.6mm; background: {{ $c['secondary'] }};"></div>
    <div style="height: 1.1mm; background: {{ $c['primary'] }};"></div>
@endif
