@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
    $bodyText = $c['text'];
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['secondary'] }}; color: {{ $bodyText }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: {{ $isLandscape ? '2mm 3.2mm 7mm' : '2.4mm 3.2mm 9mm' }};">
        @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => '#ffffff', 'markSize' => '8pt'])
    </div>

    @if ($isLandscape)
        <div style="margin-top: -5mm; padding: 0 3.2mm 2mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 22mm; vertical-align: top; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '18mm', 'photoHeight' => '20mm', 'photoBorder' => '#ffffff', 'photoFill' => $c['accent'], 'photoRadius' => '1mm'])
            </div>
            <div style="display: table-cell; vertical-align: top; padding: 6mm 2mm 0 2.5mm; color: {{ $bodyText }};">
                <div style="font-size: 9pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                <div style="font-size: 6.5pt; color: {{ $c['accent'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
                <div style="margin-top: 0.8mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt', 'labelColour' => $c['accent'], 'detailColour' => $bodyText])
                </div>
            </div>
            <div style="display: table-cell; width: 16mm; vertical-align: bottom; text-align: right; padding-top: 6mm;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '14mm'])
            </div>
        </div>
    @else
        <div style="margin-top: -6mm; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '18mm', 'photoBorder' => '#ffffff', 'photoFill' => $c['accent'], 'photoRadius' => '1mm'])
        </div>
        <div style="padding: 1.2mm 3.5mm 3mm; text-align: center; color: {{ $bodyText }};">
            <div style="font-size: 8.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            <div style="margin-top: 0.2mm; font-size: 6.5pt; color: {{ $c['accent'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
            <div style="margin-top: 1mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt', 'labelColour' => $c['accent'], 'detailColour' => $bodyText])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif
</div>
