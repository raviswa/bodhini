@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: DejaVu Sans, sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: {{ $isLandscape ? '1.8mm 3mm' : '2.4mm 3mm 2mm' }}; text-align: center;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '6mm' : '7.5mm' }}; width: auto; max-width: 12mm; background: #ffffff;">
        @endif
        <div style="font-size: {{ $isLandscape ? '8pt' : '8.5pt' }}; font-weight: bold; margin-top: 0.5mm;">{{ $face['school_name'] }}</div>
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            <div style="font-size: 6pt;">{{ $face['academic_year'] }}</div>
        @endif
    </div>

    @if ($isLandscape)
        <div style="padding: 2mm 3.2mm 5mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 24mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '20mm', 'photoHeight' => '22mm', 'photoBorder' => $c['primary']])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: 1.1mm 1.6mm; text-align: center;">
                    <div style="font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                    <div style="font-size: 6pt;">{{ $face['subject_label'] }}</div>
                </div>
                <div style="margin-top: 1mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt'])
                </div>
            </div>
            <div style="display: table-cell; width: 15mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '13mm'])
            </div>
        </div>
    @else
        <div style="padding: 1.6mm 4mm 0; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '18mm', 'photoBorder' => $c['primary']])
        </div>
        <div style="margin: 1.2mm 4mm 0; background: {{ $c['primary'] }}; color: #ffffff; text-align: center; padding: 1mm 1.5mm;">
            <div style="font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            <div style="font-size: 6pt;">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
        </div>
        <div style="padding: 1.2mm 3.5mm 4mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; vertical-align: middle;">
                @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt'])
            </div>
            <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @endif

    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 3.4mm; background: {{ $c['primary'] }};"></div>
</div>
