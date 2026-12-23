@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: {{ $isLandscape ? '1.6mm 3mm 2.2mm' : '2mm 3mm 2.4mm' }}; text-align: center;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 6.5mm; width: auto; max-width: 11mm;">
        @endif
        <div style="font-size: 7.5pt; font-weight: bold;">{{ $face['school_name'] }}</div>
    </div>
    <div style="position: absolute; top: {{ $isLandscape ? '6mm' : '8mm' }}; right: 0; width: 16mm; height: 7mm; background: {{ $c['secondary'] }}; border-radius: 8mm 0 0 0;"></div>

    @if ($isLandscape)
        <div style="padding: 1mm 3.2mm 0; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 18mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '15mm', 'photoHeight' => '15mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                <div style="background: {{ $c['primary'] }}; color: #ffffff; text-align: center; padding: 0.7mm; font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                <div style="margin-top: 0.5mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5pt'])
                    @if (!empty($face['person_address']))
                        <div style="font-size: 5pt; margin-top: 0.2mm;">{{ $face['person_address'] }}</div>
                    @endif
                </div>
            </div>
            <div style="display: table-cell; width: 14mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @else
        <div style="margin-top: 0.8mm; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '14mm', 'photoHeight' => '14mm', 'photoBorder' => $c['secondary'], 'photoRadius' => '50%'])
        </div>
        <div style="margin: 0.8mm 4mm 0; background: {{ $c['primary'] }}; color: #ffffff; text-align: center; padding: 0.7mm; font-size: 8pt; font-weight: bold;">{{ $face['person_name'] }}</div>
        <div style="padding: 0.7mm 4.5mm 0;">
            @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.2pt'])
            @if (!empty($face['person_address']))
                <div style="font-size: 5pt; margin-top: 0.2mm;">{{ $face['person_address'] }}</div>
            @endif
            <div style="margin-top: 0.4mm; text-align: center;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '10mm'])
            </div>
        </div>
    @endif

    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 4.4mm; background: {{ $c['primary'] }};"></div>
    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 3.2mm; background: {{ $c['secondary'] }}; color: {{ $c['primary'] }}; text-align: center; font-size: 6.5pt; font-weight: bold; padding-top: 0.6mm;">
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            {{ $face['academic_year'] }}
        @endif
    </div>
</div>
