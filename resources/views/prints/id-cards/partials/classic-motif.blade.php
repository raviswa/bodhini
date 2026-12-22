@php
    /** @var array $face */
    $c = $face['colours'];
    $motif = $face['motif'] ?? 'campus';
    $pattern = $face['pattern'] ?? 'corners';
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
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
    <div class="id-card-motif-ribbon" style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 3.6mm; background: {{ $c['secondary'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; width: 0; height: 0; border-top: 1.8mm solid {{ $c['accent'] }}; border-bottom: 1.8mm solid {{ $c['accent'] }}; border-left: 2.6mm solid transparent;"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; right: 0; width: 0; height: 0; border-top: 1.8mm solid {{ $c['accent'] }}; border-bottom: 1.8mm solid {{ $c['accent'] }}; border-right: 2.6mm solid transparent;"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.8mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; bottom: 2.8mm; left: 0; right: 0; height: 1.3mm; background: {{ $c['secondary'] }};"></div>
@elseif ($motif === 'a-frame')
    <div class="id-card-motif-a-frame" style="position: absolute; bottom: 3.2mm; left: 50%; margin-left: {{ $isLandscape ? '-16mm' : '-13mm' }}; width: 0; height: 0; border-left: {{ $isLandscape ? '16mm' : '13mm' }} solid transparent; border-right: {{ $isLandscape ? '16mm' : '13mm' }} solid transparent; border-bottom: {{ $isLandscape ? '12mm' : '16mm' }} solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; bottom: 3.2mm; left: 50%; margin-left: {{ $isLandscape ? '-8mm' : '-6.5mm' }}; width: 0; height: 0; border-left: {{ $isLandscape ? '8mm' : '6.5mm' }} solid transparent; border-right: {{ $isLandscape ? '8mm' : '6.5mm' }} solid transparent; border-bottom: {{ $isLandscape ? '6mm' : '8mm' }} solid {{ $c['background'] }};"></div>
    <div style="position: absolute; bottom: {{ $isLandscape ? '8.4mm' : '10.2mm' }}; left: 50%; margin-left: {{ $isLandscape ? '-7mm' : '-6mm' }}; width: {{ $isLandscape ? '14mm' : '12mm' }}; height: 1.3mm; background: {{ $c['accent'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 1.6mm; background: {{ $c['primary'] }};"></div>
@elseif ($motif === 'vee')
    <div class="id-card-motif-vee" style="position: absolute; bottom: 3.2mm; left: 50%; margin-left: {{ $isLandscape ? '-16mm' : '-13mm' }}; width: 0; height: 0; border-left: {{ $isLandscape ? '16mm' : '13mm' }} solid transparent; border-right: {{ $isLandscape ? '16mm' : '13mm' }} solid transparent; border-top: {{ $isLandscape ? '12mm' : '16mm' }} solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; bottom: {{ $isLandscape ? '8.4mm' : '10.4mm' }}; left: 50%; margin-left: {{ $isLandscape ? '-8mm' : '-6.5mm' }}; width: 0; height: 0; border-left: {{ $isLandscape ? '8mm' : '6.5mm' }} solid transparent; border-right: {{ $isLandscape ? '8mm' : '6.5mm' }} solid transparent; border-top: {{ $isLandscape ? '6mm' : '8mm' }} solid {{ $c['background'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 1.6mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.4mm; background: {{ $c['accent'] }};"></div>
@elseif ($motif === 'twin-ribbon')
    <div class="id-card-motif-twin-ribbon" style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 2.3mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '13.7mm' : '15.2mm' }}; left: 0; right: 0; height: 2.3mm; background: {{ $c['secondary'] }};"></div>
    <div style="position: absolute; top: 0; left: 0; width: 3.4mm; height: 100%; background: {{ $c['accent'] }};"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.6mm; background: {{ $c['primary'] }};"></div>
@elseif ($motif === 'diamond')
    <div class="id-card-motif-diamond" style="position: absolute; top: {{ $isLandscape ? '13mm' : '15mm' }}; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '15.4mm' : '17.4mm' }}; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '13mm' : '15mm' }}; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['accent'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '15.4mm' : '17.4mm' }}; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['accent'] }};"></div>
    <div style="position: absolute; bottom: 5.2mm; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['accent'] }};"></div>
    <div style="position: absolute; bottom: 2.8mm; left: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['accent'] }};"></div>
    <div style="position: absolute; bottom: 5.2mm; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-bottom: 2.4mm solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; bottom: 2.8mm; right: 2mm; width: 0; height: 0; border-left: 2.4mm solid transparent; border-right: 2.4mm solid transparent; border-top: 2.4mm solid {{ $c['secondary'] }};"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 1.5mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.2mm; background: {{ $c['primary'] }};"></div>
@elseif ($motif === 'sunburst')
    <div class="id-card-motif-sunburst" style="position: absolute; bottom: 3mm; left: 50%; margin-left: -9mm; width: 18mm; height: 9mm; background: {{ $c['secondary'] }}; border-radius: 9mm 9mm 0 0;"></div>
    <div style="position: absolute; bottom: 3mm; left: 50%; margin-left: -5mm; width: 10mm; height: 5mm; background: {{ $c['accent'] }}; border-radius: 5mm 5mm 0 0;"></div>
    <div style="position: absolute; bottom: 8mm; left: 3mm; width: 0; height: 0; border-bottom: 6mm solid {{ $c['secondary'] }}; border-right: 3.6mm solid transparent;"></div>
    <div style="position: absolute; bottom: 8mm; right: 3mm; width: 0; height: 0; border-bottom: 6mm solid {{ $c['secondary'] }}; border-left: 3.6mm solid transparent;"></div>
    <div style="position: absolute; top: {{ $isLandscape ? '11mm' : '12.5mm' }}; left: 0; right: 0; height: 1.6mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 3mm; background: {{ $c['primary'] }};"></div>
@endif
