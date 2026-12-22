@php
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="width: {{ $cardWidth }}; height: {{ $cardHeight }}; background: {{ $c['background'] }}; color: {{ $c['text'] }}; overflow: hidden; font-family: DejaVu Sans, sans-serif; position: relative;">
    <div style="background: {{ $c['primary'] }}; color: #ffffff; padding: 2mm 3mm 1.2mm; text-align: center;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 6.5mm; width: auto; max-width: 11mm; background: #ffffff;">
        @endif
        <div style="font-size: 7.5pt; font-weight: bold; margin-top: 0.4mm;">{{ $face['school_name'] }}</div>
    </div>
    <div style="height: 0; border-left: {{ $isLandscape ? '42.6mm' : '26.9mm' }} solid {{ $c['primary'] }}; border-right: {{ $isLandscape ? '42.6mm' : '26.9mm' }} solid {{ $c['primary'] }}; border-bottom: 3.2mm solid {{ $c['secondary'] }};"></div>
    <div style="height: 1.6mm; background: {{ $c['secondary'] }};"></div>

    @if ($isLandscape)
        <div style="padding: 1.8mm 3.2mm 4mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; width: 22mm; vertical-align: middle; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '18mm', 'photoHeight' => '18mm', 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2.2mm;">
                <div style="font-size: 8.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
                <div style="margin-top: 0.7mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt'])
                </div>
            </div>
            <div style="display: table-cell; width: 15mm; vertical-align: middle; text-align: right;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '13mm'])
            </div>
        </div>
    @else
        <div style="padding: 2.2mm 3.5mm 4mm; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => '16mm', 'photoHeight' => '16mm', 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            <div style="margin-top: 1.6mm; font-size: 8.5pt; font-weight: bold;">{{ $face['person_name'] }}</div>
            <div style="margin-top: 1mm; text-align: left; padding: 0 2mm;">
                @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '6pt'])
            </div>
            <div style="margin-top: 1.2mm;">
                @include('prints.id-cards.partials.qr', ['face' => $face, 'c' => $c, 'qrSize' => '12mm'])
            </div>
        </div>
    @endif

    <div style="position: absolute; left: 0; right: 0; bottom: 0; height: 2.6mm; background: {{ $c['primary'] }};"></div>
</div>
