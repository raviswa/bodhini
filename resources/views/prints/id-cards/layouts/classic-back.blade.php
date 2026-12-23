@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $motif = $face['motif'] ?? 'campus';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
    $hasFooterMotif = in_array($motif, ['ribbon', 'twin-ribbon', 'a-frame', 'vee', 'sunburst'], true);
    $footerPad = '0';
    $qrSize = $hasFooterMotif ? ($isLandscape ? '15mm' : '16mm') : ($isLandscape ? '18mm' : '20mm');
@endphp
<div class="id-card-back" style="
    width: {{ $cardWidth }};
    height: {{ $cardHeight }};
    background: {{ $c['background'] }};
    color: {{ $c['text'] }};
    box-sizing: border-box;
    overflow: hidden;
    font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif;
    font-size: 8pt;
    line-height: 1.15;
    position: relative;
    padding-bottom: {{ $footerPad }};
">
    @include('prints.id-cards.partials.classic-motif', ['face' => $face, 'side' => 'back'])

    @if ($isLandscape)
        <div style="padding: {{ $hasFooterMotif ? '1.6mm 3.2mm 1mm' : '2.2mm 3.2mm 1.8mm' }}; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 28mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => $qrSize])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm; text-align: left;">
                @if (!empty($face['school_logo_data_uri']))
                    <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 5mm; width: auto; max-width: 10mm;">
                @endif
                <div style="font-size: 8pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['school_name'] }}</div>
                @if (!empty($face['school_address']))
                    <div style="font-size: 6pt; margin-top: 0.3mm; line-height: 1.2;">{{ $face['school_address'] }}</div>
                @endif
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $c['primary'] }}; margin-top: 1mm;">Emergency contact</div>
                @if (!empty($face['emergency_contact']))
                    <div style="font-size: 10pt; font-weight: bold; margin-top: 0.2mm;">{{ $face['emergency_contact'] }}</div>
                @endif
                <div style="font-size: 6pt; margin-top: 0.8mm;">If found, please return to the school office.</div>
                <div style="margin-top: 1.4mm; border-top: 0.3mm solid {{ $c['text'] }}; padding-top: 0.4mm; font-size: 6pt; width: 28mm;">Authorised signatory</div>
            </div>
        </div>
    @else
        <div style="padding: {{ $hasFooterMotif ? '2mm 3.4mm 1.2mm' : '3mm 3.4mm 2.2mm' }}; text-align: center;">
            @if (!empty($face['school_logo_data_uri']))
                <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 6mm; width: auto; max-width: 11mm;">
            @endif
            <div style="font-size: 8.5pt; font-weight: bold; color: {{ $c['primary'] }}; margin-top: 0.5mm;">{{ $face['school_name'] }}</div>
            @if (!empty($face['school_address']))
                <div style="font-size: 6pt; margin-top: 0.3mm; line-height: 1.2;">{{ $face['school_address'] }}</div>
            @endif
            <div style="margin-top: {{ $hasFooterMotif ? '1mm' : '1.4mm' }};">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => $qrSize])
            </div>
            <div style="margin-top: {{ $hasFooterMotif ? '1mm' : '1.4mm' }};">
                <div style="font-size: 6.5pt; font-weight: bold; color: {{ $c['primary'] }};">Emergency contact</div>
                @if (!empty($face['emergency_contact']))
                    <div style="font-size: 10pt; font-weight: bold; margin-top: 0.3mm;">{{ $face['emergency_contact'] }}</div>
                @endif
            </div>
            <div style="margin-top: {{ $hasFooterMotif ? '1mm' : '1.4mm' }}; font-size: 6.5pt;">If found, please return to the school office.</div>
            <div style="margin-top: {{ $hasFooterMotif ? '1.2mm' : '2mm' }};">
                <div style="display: inline-block; min-width: 28mm; border-top: 0.3mm solid {{ $c['text'] }}; padding-top: 0.4mm; font-size: 6pt;">Authorised signatory</div>
            </div>
        </div>
    @endif

</div>
