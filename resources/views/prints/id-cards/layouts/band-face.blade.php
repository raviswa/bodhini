@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: {{ $isLandscape ? '1.2mm 3mm 1mm' : '1.8mm 3mm 1.4mm' }}; text-align: center;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '5mm' : '6.5mm' }}; width: auto; max-width: 12mm;">
        @endif
        <div style="font-size: {{ $isLandscape ? '7.5pt' : '8pt' }}; font-weight: bold; margin-top: 0.3mm;">{{ $face['school_name'] }}</div>
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            <div style="font-size: 6pt;">{{ $face['academic_year'] }}</div>
        @endif
    </div>

    @if ($isLandscape)
        <div style="padding: 1mm 3.2mm 0; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 17mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '14mm', 'photoHeight' => '15mm', 'photoBorder' => $c['primary']])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: 0.6mm 1.4mm; text-align: center;">
                    <div style="font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                    <div style="font-size: 6pt;">{{ $face['subject_label'] }}</div>
                </div>
                <div style="margin-top: 0.4mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5pt'])
                </div>
            </div>
            <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @else
        <div style="padding: 1.1mm 4mm 0; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '14mm', 'photoHeight' => '15mm', 'photoBorder' => $c['primary']])
        </div>
        <div style="margin: 0.8mm 4mm 0; background: {{ $c['primary'] }}; color: #ffffff; text-align: center; padding: 0.8mm 1.4mm;">
            <div style="font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            <div style="font-size: 6pt;">{{ $face['role_or_programme'] ?: $face['subject_label'] }}</div>
        </div>
        <div style="padding: 0.8mm 3.5mm 0; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; vertical-align: middle;">
                @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.4pt'])
            </div>
            <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @endif

    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 3.4mm; background: {{ $c['primary'] }};"></div>
</div>
