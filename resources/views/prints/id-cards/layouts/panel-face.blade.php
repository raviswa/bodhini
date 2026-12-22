@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
    $panel = '#ffffff';
    $panelText = '#1F2937';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="padding: {{ $isLandscape ? '2mm 3mm 1mm' : '2.4mm 3mm 1mm' }}; text-align: center;">
        <div style="font-size: {{ $isLandscape ? '8.5pt' : '9pt' }}; font-weight: bold; color: {{ $c['text'] }};">{{ $face['school_name'] }}</div>
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            <div style="font-size: 6.5pt; color: {{ $c['secondary'] }}; font-weight: bold;">{{ $face['academic_year'] }}</div>
        @endif
    </div>

    @if ($isLandscape)
        <div style="padding: 0 3mm 2mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 22mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '18mm', 'photoHeight' => '18mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                <div style="background: {{ $panel }}; color: {{ $panelText }}; padding: 1.3mm 1.6mm; text-align: center; border-radius: 1.2mm;">
                    <div style="font-size: 8pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['person_name'] }}</div>
                </div>
                <div style="margin-top: 1.2mm; display: table; width: 100%;">
                    <div style="display: table-cell; width: 62%; background: {{ $panel }}; color: {{ $panelText }}; padding: 1.3mm; border-radius: 1.2mm; vertical-align: top;">
                        @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'labelColour' => $c['primary'], 'detailColour' => $panelText, 'detailSize' => '5.5pt'])
                    </div>
                    <div style="display: table-cell; width: 4%;"></div>
                    <div style="display: table-cell; width: 34%; background: {{ $panel }}; text-align: center; vertical-align: middle; padding: 1mm; border-radius: 1.2mm;">
                        @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '13mm'])
                    </div>
                </div>
            </div>
        </div>
    @else
        <div style="text-align: center; margin-top: 1mm;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '20mm', 'photoHeight' => '20mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
        </div>
        <div style="margin: 1.4mm 3.2mm 0; background: {{ $panel }}; color: {{ $panelText }}; padding: 1.5mm 2mm; text-align: center; border-radius: 1.4mm;">
            <div style="font-size: 8pt; font-weight: bold; color: {{ $c['secondary'] }};">{{ $face['subject_label'] }}</div>
            <div style="font-size: 8.5pt; font-weight: bold; color: {{ $c['primary'] }};">{{ $face['person_name'] }}</div>
        </div>
        <div style="margin: 1.4mm 3.2mm 0; display: table; width: 47.4mm;">
            <div style="display: table-cell; width: 58%; background: {{ $panel }}; color: {{ $panelText }}; padding: 1.4mm; border-radius: 1.4mm; vertical-align: top;">
                @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'labelColour' => $c['primary'], 'detailColour' => $panelText, 'detailSize' => '5.5pt'])
            </div>
            <div style="display: table-cell; width: 4%;"></div>
            <div style="display: table-cell; width: 38%; background: {{ $panel }}; text-align: center; vertical-align: middle; padding: 1mm; border-radius: 1.4mm;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '14mm'])
            </div>
        </div>
    @endif
</div>
