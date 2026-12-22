@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: {{ $isLandscape ? '2mm 3.2mm 3.4mm' : '2.6mm 3.2mm 4mm' }};">
        <div style="display: table; width: 100%;">
            <div style="display: table-cell; vertical-align: middle;">
                <div style="font-size: 8pt; font-weight: bold;">{{ $face['school_name'] }}</div>
                @if (!empty($face['school_address']))
                    <div style="font-size: 5.5pt; margin-top: 0.3mm;">{{ $face['school_address'] }}</div>
                @endif
            </div>
            <div style="display: table-cell; width: 16mm; text-align: right; vertical-align: middle;">
                <div style="display: inline-block; background: {{ $c['secondary'] }}; color: #ffffff; font-size: 5.5pt; font-weight: bold; padding: 0.6mm 1.4mm;">Identity card</div>
            </div>
        </div>
    </div>
    <div style="height: 2.4mm; background: {{ $c['secondary'] }}; border-radius: 0 0 8mm 8mm;"></div>

    @if ($isLandscape)
        <div style="padding: 2mm 3.2mm 2mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 22mm; vertical-align: top; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '18mm', 'photoHeight' => '18mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
                <div style="margin-top: 1.2mm; border-top: 0.25mm solid {{ $c['text'] }}; padding-top: 0.3mm; font-size: 5.5pt;">Principal</div>
            </div>
            <div style="display: table-cell; vertical-align: top; padding-left: 2.2mm;">
                <div style="font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt'])
                @if (!empty($face['person_address']))
                    <div style="font-size: 5.5pt; margin-top: 0.3mm;">{{ $face['person_address'] }}</div>
                @endif
            </div>
            <div style="display: table-cell; width: 15mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '13mm'])
            </div>
        </div>
    @else
        <div style="padding: 1.8mm 3.5mm 2mm; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '16mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
            <div style="margin-top: 1mm; font-size: 8.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            <div style="margin-top: 1mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt'])
                    @if (!empty($face['person_address']))
                        <div style="font-size: 5.5pt; margin-top: 0.3mm;">{{ $face['person_address'] }}</div>
                    @endif
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif
</div>
