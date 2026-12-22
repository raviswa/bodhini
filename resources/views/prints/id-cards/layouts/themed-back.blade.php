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
    $heading = $darkBack ? $c['secondary'] : $c['primary'];
    $footer = $c['accent'];
@endphp
<div class="id-card-back" style="
    width: {{ $cardWidth }};
    height: {{ $cardHeight }};
    background: {{ $backBackground }};
    color: {{ $backText }};
    overflow: hidden;
    font-family: DejaVu Sans, sans-serif;
    font-size: 8pt;
    line-height: 1.15;
    position: relative;
">
    <div style="height: {{ $isLandscape ? '3.2mm' : '4mm' }}; background: {{ $c['secondary'] }};"></div>
    <div style="padding: {{ $isLandscape ? '2mm 3.2mm 1.6mm' : '3mm 3.4mm 2mm' }};">
        <div style="text-align: center;">
            @if (!empty($face['school_logo_data_uri']))
                <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '5mm' : '7mm' }}; width: auto; max-width: 12mm; background: #ffffff;">
            @endif
            <div style="font-size: {{ $isLandscape ? '7.5pt' : '8pt' }}; font-weight: bold; color: {{ $heading }}; margin-top: 0.5mm;">{{ $face['school_name'] }}</div>
            @if (!empty($face['school_address']))
                <div style="font-size: 5.5pt; margin-top: 0.3mm; line-height: 1.25;">{{ $face['school_address'] }}</div>
            @endif
        </div>

        @if ($isLandscape)
            <div style="margin-top: 1mm; display: table; width: 100%;">
                <div style="display: table-cell; width: 48%; vertical-align: top; text-align: center; padding-right: 1.5mm;">
                    <div style="font-size: 7pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                    <div style="font-size: 6.5pt; font-weight: bold; color: {{ $heading }}; margin-top: 1mm;">In case of an Emergency</div>
                    @if (!empty($face['emergency_contact_name']))
                        <div style="font-size: 6pt; margin-top: 0.25mm;">{{ $face['emergency_contact_name'] }}</div>
                    @endif
                    @if (!empty($face['emergency_contact']))
                        <div style="font-size: 6pt; margin-top: 0.2mm;">Contact - {{ $face['emergency_contact'] }}</div>
                    @endif
                    @if ($face['show_blood_group'] && $face['blood_group'])
                        <div style="font-size: 6pt; margin-top: 0.2mm;">Blood Group - {{ $face['blood_group'] }}</div>
                    @endif
                </div>
                <div style="display: table-cell; width: 52%; vertical-align: top; text-align: center; padding-left: 1.5mm;">
                    <div style="font-size: 6.5pt; font-weight: bold; color: {{ $heading }};">If found please return to</div>
                    <div style="font-size: 6.5pt; margin-top: 0.25mm;">{{ $face['school_name'] }}</div>
                    @if (!empty($face['back_phone']))
                        <div style="font-size: 6pt; margin-top: 0.2mm;">{{ $face['back_phone'] }}</div>
                    @endif
                    @if (!empty($face['back_text']))
                        <div style="font-size: 5.5pt; margin-top: 0.25mm;">{{ $face['back_text'] }}</div>
                    @endif
                    <div style="margin-top: 2mm;">
                        <div style="display: inline-block; min-width: 26mm; border-top: 0.3mm solid {{ $backText }}; padding-top: 0.4mm; font-size: 5.5pt;">Authorize Signature</div>
                    </div>
                </div>
            </div>
        @else
            <div style="margin-top: 2mm; text-align: center;">
                <div style="font-size: 7.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            </div>
            <div style="margin-top: 2mm; text-align: center;">
                <div style="font-size: 7pt; font-weight: bold; color: {{ $heading }};">In case of an Emergency</div>
                @if (!empty($face['emergency_contact']))
                    <div style="font-size: 6.5pt; margin-top: 0.3mm;">Contact - {{ $face['emergency_contact'] }}</div>
                @endif
                @if ($face['show_blood_group'] && $face['blood_group'])
                    <div style="font-size: 6.5pt; margin-top: 0.25mm;">Blood Group - {{ $face['blood_group'] }}</div>
                @endif
            </div>
            <div style="margin-top: 2mm; text-align: center;">
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $heading }};">If found please return to</div>
                <div style="font-size: 6.5pt; margin-top: 0.3mm;">{{ $face['school_name'] }}</div>
                @if (!empty($face['back_phone']))
                    <div style="font-size: 6pt; margin-top: 0.25mm;">{{ $face['back_phone'] }}</div>
                @endif
                @if (!empty($face['back_text']))
                    <div style="font-size: 5.5pt; margin-top: 0.3mm;">{{ $face['back_text'] }}</div>
                @endif
            </div>
            <div style="margin-top: 3mm; text-align: center;">
                <div style="display: inline-block; min-width: 28mm; border-top: 0.3mm solid {{ $backText }}; padding-top: 0.5mm; font-size: 5.5pt;">Authorize Signature</div>
            </div>
        @endif
    </div>
    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: {{ $isLandscape ? '3mm' : '3.6mm' }}; background: {{ $footer }};"></div>
</div>
