@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $motif = $face['motif'] ?? 'vee';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
    $photoSize = $isLandscape ? '13mm' : '14.5mm';
@endphp
<div class="id-card" style="
    width: {{ $cardWidth }};
    height: {{ $cardHeight }};
    background: {{ $c['background'] }};
    color: {{ $c['text'] }};
    box-sizing: border-box;
    overflow: hidden;
    font-family: 'Noto Sans', 'Noto Sans Tamil', sans-serif;
    font-size: 8pt;
    line-height: 1.15;
    position: relative;
">
    <div style="
        background: {{ $c['primary'] }};
        color: #ffffff;
        padding: {{ $isLandscape ? '1.3mm 2.8mm 1mm' : '1.5mm 3mm 1.2mm' }};
        text-align: center;
    ">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '5mm' : '5.4mm' }}; width: auto; max-width: 11mm;">
        @endif
        <div style="font-size: {{ $isLandscape ? '8pt' : '8.5pt' }}; font-weight: bold; line-height: 1.15;">{{ $face['school_name'] }}</div>
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            <div style="font-size: 6pt;">({{ $face['academic_year'] }})</div>
        @else
            <div style="font-size: 6pt;">{{ $face['subject_label'] }} ID</div>
        @endif
    </div>

    @include('prints.id-cards.partials.chevron-band', ['face' => $face, 'direction' => $motif === 'a-frame' ? 'up' : 'down'])

    @if ($isLandscape)
        <div style="padding: 0.8mm 3mm 0; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; vertical-align: middle; width: 17mm; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => $photoSize, 'photoHeight' => $photoSize, 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                <div style="font-size: 8pt; font-weight: bold; line-height: 1.15;">{{ $face['person_name'] }}</div>
                <div style="margin-top: 0.4mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.4pt'])
                </div>
            </div>
        </div>
    @else
        <div style="padding: 1.1mm 3.4mm 0; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => $photoSize, 'photoHeight' => $photoSize, 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            <div style="margin-top: 0.8mm; font-size: 8.5pt; font-weight: bold; line-height: 1.12;">{{ $face['person_name'] }}</div>
        </div>
        <div style="padding: 0.7mm 4.2mm 0;">
            @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.8pt'])
        </div>
    @endif
</div>
