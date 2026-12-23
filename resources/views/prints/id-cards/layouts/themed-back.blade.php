@php
    /** @var array $face */
    $c = $face['colours'];
    $layout = $face['layout'] ?? '';
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
    $darkBack = in_array($layout, ['blobs', 'split', 'slash', 'panel'], true);
    $backBackground = match ($layout) {
        'split' => $c['secondary'],
        'panel' => $c['background'],
        'blobs', 'slash' => $c['primary'],
        default => $c['background'],
    };
    $backText = $darkBack ? '#ffffff' : $c['text'];
    $heading = match ($layout) {
        'split' => $c['accent'],
        default => $darkBack ? $c['secondary'] : $c['primary'],
    };
    $footer = $c['accent'];
@endphp
<div class="id-card-back" style="
    width: {{ $cardWidth }};
    height: {{ $cardHeight }};
    background: {{ $backBackground }};
    color: {{ $backText }};
    overflow: hidden;
    font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif;
    font-size: 8pt;
    line-height: 1.15;
    position: relative;
">
    <div style="height: {{ $isLandscape ? '2.4mm' : '3.2mm' }}; background: {{ $c['secondary'] }};"></div>
    @if ($isLandscape)
        <div style="padding: 1.2mm 3mm 0; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 24mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '16mm'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                @if (!empty($face['school_logo_data_uri']))
                    <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 4.5mm; width: auto; max-width: 10mm;">
                @endif
                <div style="font-size: 8pt; font-weight: bold; color: {{ $heading }};">{{ $face['school_name'] }}</div>
                @if (!empty($face['school_address']))
                    <div style="font-size: 6pt; margin-top: 0.25mm; line-height: 1.2;">{{ $face['school_address'] }}</div>
                @endif
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $heading }}; margin-top: 0.8mm;">Emergency contact</div>
                @if (!empty($face['emergency_contact']))
                    <div style="font-size: 10pt; font-weight: bold;">{{ $face['emergency_contact'] }}</div>
                @endif
                <div style="font-size: 6pt; margin-top: 0.6mm;">If found, please return to the school office.</div>
                <div style="margin-top: 1.2mm; border-top: 0.3mm solid {{ $backText }}; padding-top: 0.3mm; font-size: 6pt; width: 28mm;">Authorised signatory</div>
            </div>
        </div>
    @else
        <div style="padding: 1.6mm 3.2mm 0; text-align: center;">
            @if (!empty($face['school_logo_data_uri']))
                <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 5.4mm; width: auto; max-width: 11mm;">
            @endif
            <div style="font-size: 8pt; font-weight: bold; color: {{ $heading }}; margin-top: 0.3mm;">{{ $face['school_name'] }}</div>
            @if (!empty($face['school_address']))
                <div style="font-size: 5.8pt; margin-top: 0.2mm; line-height: 1.15;">{{ $face['school_address'] }}</div>
            @endif
            <div style="margin-top: 0.8mm;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '18mm'])
            </div>
            <div style="margin-top: 1.2mm;">
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $heading }};">Emergency contact</div>
                @if (!empty($face['emergency_contact']))
                    <div style="font-size: 10pt; font-weight: bold; margin-top: 0.25mm;">{{ $face['emergency_contact'] }}</div>
                @endif
            </div>
            <div style="margin-top: 1.2mm; font-size: 6.5pt;">If found, please return to the school office.</div>
            <div style="margin-top: 1.8mm;">
                <div style="display: inline-block; min-width: 28mm; border-top: 0.3mm solid {{ $backText }}; padding-top: 0.4mm; font-size: 6pt;">Authorised signatory</div>
            </div>
        </div>
    @endif
    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: {{ $isLandscape ? '2.6mm' : '3.2mm' }}; background: {{ $footer }};"></div>
</div>
