@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: 1.5mm 2.8mm;">
        @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markSize' => '7.5pt'])
    </div>
    <div style="height: 1.6mm; background: {{ $c['secondary'] }};"></div>

    @if ($isLandscape)
        <div style="padding: 1.2mm 2.8mm 3.2mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 18mm; vertical-align: top; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '15mm', 'photoHeight' => '16mm', 'photoBorder' => $c['secondary']])
                <div style="margin-top: 0.8mm; border-top: 0.25mm solid {{ $c['text'] }}; padding-top: 0.3mm; font-size: 5.5pt;">Signature</div>
            </div>
            <div style="display: table-cell; vertical-align: top; padding: 0 2mm;">
                <div style="font-size: 8pt; font-weight: bold; color: {{ $c['accent'] }};">{{ $face['person_name'] }}</div>
                <div style="font-size: 6pt; color: {{ $c['primary'] }}; margin-bottom: 0.3mm;">Identity card</div>
                @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.4pt', 'labelColour' => $c['primary']])
            </div>
            <div style="display: table-cell; width: 15mm; vertical-align: top; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '13mm'])
            </div>
        </div>
    @else
        <div style="padding: 1.4mm 3.5mm 0; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '18mm', 'photoBorder' => $c['secondary']])
            <div style="margin-top: 1mm; font-size: 8.5pt; font-weight: bold; color: {{ $c['accent'] }};">{{ $face['person_name'] }}</div>
            <div style="margin-top: 1mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt', 'labelColour' => $c['primary']])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif

    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 2.8mm; background: {{ $c['accent'] }};"></div>
</div>
