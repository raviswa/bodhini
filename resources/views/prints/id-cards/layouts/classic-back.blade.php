@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $pattern = $face['pattern'] ?? 'corners';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card-back" style="
    width: {{ $cardWidth }};
    height: {{ $cardHeight }};
    background: {{ $c['background'] }};
    color: {{ $c['text'] }};
    box-sizing: border-box;
    overflow: hidden;
    font-family: DejaVu Sans, sans-serif;
    font-size: 8pt;
    line-height: 1.15;
    position: relative;
">
    @if ($pattern === 'corners')
        <div style="position: absolute; top: 0; left: 0; width: 0; height: 0; border-top: 7mm solid {{ $c['secondary'] }}; border-right: 7mm solid transparent;"></div>
        <div style="position: absolute; top: 0; right: 0; width: 0; height: 0; border-top: 7mm solid {{ $c['secondary'] }}; border-left: 7mm solid transparent;"></div>
        <div style="position: absolute; bottom: 0; left: 0; width: 0; height: 0; border-bottom: 7mm solid {{ $c['secondary'] }}; border-right: 7mm solid transparent;"></div>
        <div style="position: absolute; bottom: 0; right: 0; width: 0; height: 0; border-bottom: 7mm solid {{ $c['secondary'] }}; border-left: 7mm solid transparent;"></div>
    @endif

    <div style="padding: {{ $isLandscape ? '2mm 3.2mm 1.8mm' : '3.2mm 3.4mm 2.4mm' }};">
    <div style="text-align: center;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '5mm' : '7mm' }}; width: auto; max-width: 12mm;">
        @endif
        <div style="font-size: {{ $isLandscape ? '7.5pt' : '8pt' }}; font-weight: bold; color: {{ $c['primary'] }}; margin-top: 0.5mm;">{{ $face['school_name'] }}</div>
        @if (!$isLandscape && !empty($face['school_address']))
            <div style="font-size: 5.5pt; margin-top: 0.3mm; line-height: 1.25;">{{ $face['school_address'] }}</div>
        @endif
    </div>

    @if ($isLandscape)
        <div style="margin-top: 1mm; display: table; width: 100%;">
            <div style="display: table-cell; width: 48%; vertical-align: top; text-align: center; padding-right: 1.5mm;">
                <div style="font-size: 7pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                @if ($face['show_role_or_programme'] && $face['role_or_programme'])
                    <div style="font-size: 6pt; margin-top: 0.2mm;">{{ $face['role_or_programme'] }}</div>
                @endif
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $c['primary'] }}; margin-top: 1mm;">In case of an Emergency</div>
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
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $c['primary'] }};">If found please return to</div>
                <div style="font-size: 6.5pt; margin-top: 0.25mm;">{{ $face['school_name'] }}</div>
                @if (!empty($face['school_address']))
                    <div style="font-size: 5.5pt; margin-top: 0.2mm; line-height: 1.2;">{{ $face['school_address'] }}</div>
                @endif
                @if (!empty($face['back_phone']))
                    <div style="font-size: 6pt; margin-top: 0.2mm;">{{ $face['back_phone'] }}</div>
                @endif
                @if (!empty($face['back_text']))
                    <div style="font-size: 5.5pt; margin-top: 0.25mm;">{{ $face['back_text'] }}</div>
                @endif
                <div style="margin-top: 2.2mm;">
                    <div style="display: inline-block; min-width: 26mm; border-top: 0.3mm solid {{ $c['text'] }}; padding-top: 0.4mm; font-size: 5.5pt;">Authorize Signature</div>
                </div>
            </div>
        </div>
    @else
        <div style="margin-top: 2mm; text-align: center;">
            <div style="font-size: 7.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            @if ($face['show_role_or_programme'] && $face['role_or_programme'])
                <div style="font-size: 6pt; margin-top: 0.25mm;">{{ $face['role_or_programme'] }}</div>
            @endif
        </div>

        <div style="margin-top: 2.2mm; text-align: center;">
            <div style="font-size: 7pt; font-weight: bold; color: {{ $c['primary'] }};">In case of an Emergency</div>
            @if (!empty($face['emergency_contact_name']))
                <div style="font-size: 6.5pt; margin-top: 0.45mm;">{{ $face['emergency_contact_name'] }}</div>
            @endif
            @if (!empty($face['emergency_contact']))
                <div style="font-size: 6.5pt; margin-top: 0.25mm;">Contact - {{ $face['emergency_contact'] }}</div>
            @endif
            @if ($face['show_blood_group'] && $face['blood_group'])
                <div style="font-size: 6.5pt; margin-top: 0.25mm;">Blood Group - {{ $face['blood_group'] }}</div>
            @endif
        </div>

        <div style="margin-top: 2.2mm; text-align: center;">
            <div style="font-size: 6.5pt; font-weight: bold; color: {{ $c['primary'] }};">If found please return to</div>
            <div style="font-size: 6.5pt; margin-top: 0.35mm;">{{ $face['school_name'] }}</div>
            @if (!empty($face['school_address']))
                <div style="font-size: 5.5pt; margin-top: 0.25mm; line-height: 1.25;">{{ $face['school_address'] }}</div>
            @endif
            @if (!empty($face['back_phone']))
                <div style="font-size: 6pt; margin-top: 0.25mm;">{{ $face['back_phone'] }}</div>
            @endif
            @if (!empty($face['back_text']))
                <div style="font-size: 5.5pt; margin-top: 0.3mm;">{{ $face['back_text'] }}</div>
            @endif
        </div>

        <div style="margin-top: 3.2mm; text-align: center;">
            <div style="display: inline-block; min-width: 28mm; border-top: 0.3mm solid {{ $c['text'] }}; padding-top: 0.5mm; font-size: 5.5pt;">Authorize Signature</div>
        </div>
    @endif
    </div>

    @if ($pattern === 'stripe')
        <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.2mm; background: {{ $c['secondary'] }};"></div>
    @endif
</div>
