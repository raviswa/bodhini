@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="position: absolute; top: 0; left: 0; width: 16mm; height: 12mm; background: {{ $c['primary'] }}; border-radius: 0 0 12mm 0;"></div>
    <div style="position: absolute; top: 0; left: 10mm; width: 10mm; height: 8mm; background: {{ $c['secondary'] }}; border-radius: 0 0 8mm 0;"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 5mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 3mm; background: {{ $c['secondary'] }};"></div>

    @if ($isLandscape)
        <div style="padding: 3.2mm 3.5mm 0;">
            <div style="font-size: 8pt; font-weight: bold; color: {{ $c['accent'] }}; text-align: center;">{{ $face['school_name'] }}</div>
            <div style="margin-top: 1.2mm; display: table; width: 100%;">
                <div style="display: table-cell; width: 20mm; vertical-align: middle; text-align: center;">
                    @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '18mm', 'photoBorder' => $c['primary'], 'photoRadius' => '1.5mm'])
                </div>
                <div style="display: table-cell; vertical-align: middle; padding-left: 2mm; padding-right: 1.5mm;">
                    <div style="font-size: 8.5pt; font-weight: bold; color: {{ $c['accent'] }};">{{ $face['person_name'] }}</div>
                    <div style="font-size: 6pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['subject_label'] }}</div>
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt', 'labelColour' => $c['accent']])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '13mm'])
                </div>
            </div>
        </div>
    @else
        <div style="padding: 4.5mm 4mm 0; text-align: center;">
            @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => $c['accent'], 'markSize' => '8pt', 'markLogoHeight' => '6.5mm'])
            <div style="margin-top: 1mm;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '15mm', 'photoHeight' => '16mm', 'photoBorder' => $c['primary'], 'photoRadius' => '1.5mm'])
            </div>
            <div style="margin-top: 0.8mm; font-size: 8.5pt; font-weight: bold; color: {{ $c['accent'] }};">{{ $face['person_name'] }}</div>
            <div style="margin-top: 0.2mm; font-size: 6.5pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['subject_label'] }}</div>
            <div style="margin-top: 0.7mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left; padding-left: 2mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.2pt', 'labelColour' => $c['accent']])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif
</div>
