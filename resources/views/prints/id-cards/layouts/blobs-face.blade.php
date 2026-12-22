@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="position: absolute; top: 0; left: 0; width: 16mm; height: 12mm; background: {{ $c['secondary'] }}; border-radius: 0 0 12mm 0;"></div>
    <div style="position: absolute; top: 0; right: 0; width: 12mm; height: 10mm; background: {{ $c['accent'] }}; border-radius: 0 0 0 10mm;"></div>
    <div style="position: absolute; bottom: 0; left: 0; width: 12mm; height: 10mm; background: {{ $c['primary'] }}; border-radius: 0 10mm 0 0;"></div>
    <div style="position: absolute; bottom: 0; right: 0; width: 14mm; height: 11mm; background: {{ $c['accent'] }}; border-radius: 11mm 0 0 0;"></div>

    @if ($isLandscape)
        <div style="padding: 3mm 4mm 2.5mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 22mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '18mm', 'photoHeight' => '18mm', 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
                <div style="margin-top: 1.2mm;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2.5mm;">
                @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => $c['primary'], 'markSize' => '8pt'])
                <div style="margin-top: 1.2mm; font-size: 9pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['person_name'] }}</div>
                <div style="font-size: 6.5pt; color: {{ $c['accent'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
                <div style="margin-top: 0.8mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt', 'showEmail' => true])
                </div>
            </div>
        </div>
    @else
        <div style="padding: 6mm 4mm 3mm; text-align: center;">
            @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => $c['primary'], 'markSize' => '8pt'])
            <div style="margin-top: 1.4mm;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '16mm', 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            </div>
            <div style="margin-top: 1.1mm; font-size: 8.5pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['person_name'] }}</div>
            <div style="margin-top: 0.3mm; font-size: 6.5pt; color: {{ $c['accent'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
            <div style="margin-top: 1mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left; padding: 0 1mm 0 2mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt'])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif
</div>
