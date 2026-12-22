@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['primary'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="background: #ffffff; padding: {{ $isLandscape ? '1.4mm 3mm 1.2mm' : '2mm 3mm 1.6mm' }};">
        @include('prints.id-cards.partials.school-mark', ['face' => $face, 'c' => $c, 'markColour' => $c['primary'], 'markSize' => '8pt'])
    </div>
    <div style="height: 2.2mm; background: {{ $c['secondary'] }};"></div>
    <div style="height: 1.4mm; background: {{ $c['accent'] }};"></div>

    @if ($isLandscape)
        <div style="padding: 1.6mm 3.2mm 6mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 18mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '15mm', 'photoHeight' => '15mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                <div style="font-size: 8.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                <div style="font-size: 6pt; color: {{ $c['secondary'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
                <div style="margin-top: 0.5mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt', 'labelColour' => $c['accent'], 'detailColour' => $c['text']])
                </div>
            </div>
            <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @else
        <div style="padding: 2.4mm 4mm 7mm; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '16mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
            <div style="margin-top: 1.2mm; font-size: 8.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            <div style="margin-top: 0.3mm; font-size: 6.5pt; color: {{ $c['secondary'] }};">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
            <div style="margin-top: 1mm; display: table; width: 100%;">
                <div style="display: table-cell; vertical-align: middle; text-align: left;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.5pt', 'labelColour' => $c['accent'], 'detailColour' => $c['text']])
                </div>
                <div style="display: table-cell; width: 14mm; vertical-align: middle;">
                    @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
                </div>
            </div>
        </div>
    @endif

    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 5.4mm; background: {{ $c['secondary'] }}; color: #ffffff; text-align: center; font-size: 8pt; font-weight: bold; padding-top: 1.3mm;">{{ strtoupper($face['subject_label']) }}</div>
</div>
