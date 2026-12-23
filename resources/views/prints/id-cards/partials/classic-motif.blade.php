@php
    /** @var array $face */
    $c = $face['colours'];
    $motif = $face['motif'] ?? 'campus';
    $pattern = $face['pattern'] ?? 'corners';
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $side = $side ?? 'front';
@endphp

@if ($motif === 'campus')
    @if ($pattern === 'corners')
        <div class="id-card-motif-campus" style="position: absolute; top: 0; left: 0; width: 0; height: 0; border-top: 7mm solid {{ $c['secondary'] }}; border-right: 7mm solid transparent;"></div>
        <div style="position: absolute; top: 0; right: 0; width: 0; height: 0; border-top: 7mm solid {{ $c['secondary'] }}; border-left: 7mm solid transparent;"></div>
        <div style="position: absolute; bottom: 0; left: 0; width: 0; height: 0; border-bottom: 7mm solid {{ $c['secondary'] }}; border-right: 7mm solid transparent;"></div>
        <div style="position: absolute; bottom: 0; right: 0; width: 0; height: 0; border-bottom: 7mm solid {{ $c['secondary'] }}; border-left: 7mm solid transparent;"></div>
    @endif
    @if ($pattern === 'stripe')
        <div class="id-card-motif-campus" style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.2mm; background: {{ $c['secondary'] }};"></div>
    @endif
@elseif ($motif === 'ribbon')
    @if ($side === 'front')
        <div style="position: absolute; top: 0; left: 0; right: 0; height: {{ $isLandscape ? '11mm' : '14mm' }}; background: {{ $c['primary'] }}; border-radius: 0 0 46% 46%;"></div>
        <div style="position: absolute; top: 0; right: 0; width: {{ $isLandscape ? '24mm' : '20mm' }}; height: {{ $isLandscape ? '12mm' : '15mm' }}; background: {{ $c['secondary'] }}; border-radius: 0 0 0 100%;"></div>
    @endif
    <div class="id-card-motif-ribbon" style="position: absolute; left: 0; bottom: 0; width: 64%; height: {{ $isLandscape ? '6.2mm' : '7.5mm' }}; background: {{ $c['secondary'] }}; border-radius: 0 90% 0 0;"></div>
    <div style="position: absolute; right: 0; bottom: 0; width: 62%; height: {{ $isLandscape ? '5.6mm' : '6.8mm' }}; background: {{ $c['primary'] }}; border-radius: 90% 0 0 0;"></div>
@elseif ($motif === 'a-frame' && $side === 'back')
    <div class="id-card-motif-a-frame" style="position: absolute; left: 0; right: 0; bottom: 0; height: 0; border-left: {{ $isLandscape ? '42.6mm' : '26.9mm' }} solid {{ $c['background'] }}; border-right: {{ $isLandscape ? '42.6mm' : '26.9mm' }} solid {{ $c['background'] }}; border-bottom: {{ $isLandscape ? '8mm' : '11mm' }} solid {{ $c['primary'] }};"></div>
    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 2.4mm; background: {{ $c['secondary'] }};"></div>
@elseif ($motif === 'vee' && $side === 'back')
    <div class="id-card-motif-vee" style="position: absolute; left: 0; right: 0; bottom: {{ $isLandscape ? '7.5mm' : '10mm' }}; height: 0; border-left: {{ $isLandscape ? '42.6mm' : '26.9mm' }} solid {{ $c['primary'] }}; border-right: {{ $isLandscape ? '42.6mm' : '26.9mm' }} solid {{ $c['primary'] }}; border-top: {{ $isLandscape ? '7.5mm' : '10mm' }} solid {{ $c['background'] }};"></div>
    <div style="position: absolute; left: 0; right: 0; bottom: {{ $isLandscape ? '6mm' : '8.2mm' }}; height: 1.6mm; background: {{ $c['secondary'] }};"></div>
    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: {{ $isLandscape ? '6mm' : '8.2mm' }}; background: {{ $c['primary'] }};"></div>
@elseif ($motif === 'twin-ribbon')
    @if ($side === 'front')
        <div style="position: absolute; top: 0; left: 0; right: 0; height: {{ $isLandscape ? '10.5mm' : '13mm' }}; background: {{ $c['primary'] }};"></div>
        <div style="position: absolute; top: {{ $isLandscape ? '10.5mm' : '13mm' }}; left: 0; right: 0; height: 1.8mm; background: {{ $c['secondary'] }};"></div>
        <div style="position: absolute; top: {{ $isLandscape ? '12.3mm' : '14.8mm' }}; left: 0; right: 0; height: 1.4mm; background: {{ $c['accent'] }};"></div>
    @endif
    <div class="id-card-motif-twin-ribbon" style="position: absolute; left: 0; bottom: 0; right: 0; height: {{ $isLandscape ? '5.2mm' : '6.4mm' }}; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; left: 7%; bottom: {{ $isLandscape ? '3.2mm' : '3.8mm' }}; width: 86%; height: 2mm; background: {{ $c['secondary'] }};"></div>
@elseif ($motif === 'diamond')
    @if ($side === 'front')
        <div class="id-card-motif-diamond" style="position: absolute; top: {{ $isLandscape ? '13mm' : '15mm' }}; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['secondary'] }};"></div>
        <div style="position: absolute; top: {{ $isLandscape ? '15.4mm' : '17.4mm' }}; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['secondary'] }};"></div>
        <div style="position: absolute; top: {{ $isLandscape ? '13mm' : '15mm' }}; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['accent'] }};"></div>
        <div style="position: absolute; top: {{ $isLandscape ? '15.4mm' : '17.4mm' }}; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['accent'] }};"></div>
        <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 1.5mm; background: {{ $c['primary'] }};"></div>
    @endif
    <div @if ($side === 'back') class="id-card-motif-diamond" @endif style="position: absolute; bottom: 5.2mm; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['accent'] }};"></div>
    <div style="position: absolute; bottom: 2.8mm; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['accent'] }};"></div>
    <div style="position: absolute; bottom: 5.2mm; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; bottom: 2.8mm; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.2mm; background: {{ $c['primary'] }};"></div>
@elseif ($motif === 'sunburst')
    <div class="id-card-motif-sunburst" style="position: absolute; bottom: 3mm; left: 50%; margin-left: -9mm; width: 18mm; height: 9mm; background: {{ $c['secondary'] }}; border-radius: 9mm 9mm 0 0;"></div>
    <div style="position: absolute; bottom: 3mm; left: 50%; margin-left: -5mm; width: 10mm; height: 5mm; background: {{ $c['accent'] }}; border-radius: 5mm 5mm 0 0;"></div>
    <div style="position: absolute; bottom: 8mm; left: 3mm; width: 0; height: 0; border-bottom: 6mm solid {{ $c['secondary'] }}; border-right: 3.6mm solid transparent;"></div>
    <div style="position: absolute; bottom: 8mm; right: 3mm; width: 0; height: 0; border-bottom: 6mm solid {{ $c['secondary'] }}; border-left: 3.6mm solid transparent;"></div>
    @if ($side === 'front')
        <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 1.6mm; background: {{ $c['primary'] }};"></div>
    @endif
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 3mm; background: {{ $c['primary'] }};"></div>
@endif
