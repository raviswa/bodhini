@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative; box-sizing: border-box;">
    <div style="position: absolute; top: 0; left: 0; width: 16mm; height: 12mm; background: {{ $c['secondary'] }}; border-radius: 0 0 12mm 0;"></div>
    <div style="position: absolute; top: 0; right: 0; width: 12mm; height: 10mm; background: {{ $c['accent'] }}; border-radius: 0 0 0 10mm;"></div>
    <div style="position: absolute; bottom: 0; left: 0; width: 12mm; height: 10mm; background: {{ $c['primary'] }}; border-radius: 0 10mm 0 0;"></div>
    <div style="position: absolute; bottom: 0; right: 0; width: 14mm; height: 11mm; background: {{ $c['accent'] }}; border-radius: 11mm 0 0 0;"></div>

    @if ($isLandscape)
        <div style="padding: 1.6mm 3.4mm 1.4mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 16mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '13mm', 'photoHeight' => '13mm', 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm; padding-right: 1.5mm;">
                @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => $c['primary'], 'markSize' => '7pt', 'markLogoHeight' => '6mm'])
                <div style="margin-top: 0.5mm; font-size: 8pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['person_name'] }}</div>
                <div style="margin-top: 0.3mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5pt', 'showEmail' => true])
                </div>
            </div>
            <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @else
        <div style="padding: 4.2mm 4mm 0; text-align: center;">
            @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => $c['primary'], 'markSize' => '8pt'])
            <div style="margin-top: 1mm;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '15mm', 'photoHeight' => '15mm', 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            </div>
            <div style="margin-top: 0.8mm; font-size: 8.5pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['person_name'] }}</div>
            <div style="margin-top: 0.2mm; font-size: 6.5pt; color: {{ $c['accent'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
            <div style="margin-top: 0.8mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left; padding: 0 1mm 0 2mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.4pt'])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif
</div>
