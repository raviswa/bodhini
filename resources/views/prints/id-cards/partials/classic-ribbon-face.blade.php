@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $motif = $face['motif'] ?? 'ribbon';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
    $isTwin = $motif === 'twin-ribbon';
    $footerPad = '0';
    $photoSize = $isLandscape ? '14mm' : '15mm';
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
    padding-bottom: {{ $footerPad }};
">
    @include('prints.id-cards.partials.classic-motif', ['face' => $face, 'side' => 'front'])

    <div style="position: relative; z-index: 1; padding: {{ $isLandscape ? '1.4mm 3mm 1mm' : '1.8mm 3.2mm 1.6mm' }}; text-align: center; color: #ffffff;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '5mm' : '5.6mm' }}; width: auto; max-width: 11mm;">
        @endif
        <div style="font-size: {{ $isLandscape ? '8pt' : '8.5pt' }}; font-weight: bold; line-height: 1.15;">{{ $face['school_name'] }}</div>
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            <div style="font-size: 6pt;">({{ $face['academic_year'] }})</div>
        @else
            <div style="font-size: 6pt;">{{ $face['subject_label'] }} ID</div>
        @endif
    </div>

    @if ($isLandscape)
        <div style="position: relative; z-index: 1; padding: {{ $isTwin ? '2.6mm' : '1.8mm' }} 3mm 0.8mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; vertical-align: middle; width: 18mm; text-align: center;">
                @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => $photoSize, 'photoHeight' => $photoSize, 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm;">
                @include('prints.id-cards.partials.name-ribbon', ['face' => $face])
                <div style="margin-top: 0.6mm;">
                    @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.6pt'])
                </div>
            </div>
        </div>
    @else
        <div style="position: relative; z-index: 1; padding: {{ $isTwin ? '2.8mm' : '1.4mm' }} 3.4mm 0; text-align: center;">
            @include('prints.id-cards.partials.photo', ['face' => $face, 'c' => $c, 'photoWidth' => $photoSize, 'photoHeight' => $photoSize, 'photoBorder' => $c['primary'], 'photoRadius' => '50%'])
            @include('prints.id-cards.partials.name-ribbon', ['face' => $face])
        </div>
        <div style="position: relative; z-index: 1; margin: 1mm 3.6mm 0; padding: 0.9mm 2mm 0.8mm; background: {{ $c['secondary'] }}; border-radius: 2mm;">
            @include('prints.id-cards.partials.details', ['face' => $face, 'c' => $c, 'detailSize' => '5.8pt'])
        </div>
    @endif
</div>
