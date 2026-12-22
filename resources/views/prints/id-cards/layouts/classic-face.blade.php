@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
    $pattern = $face['pattern'] ?? 'corners';
    $cardWidth = $isLandscape ? '85.2mm' : '53.8mm';
    $cardHeight = $isLandscape ? '53.6mm' : '85.2mm';
@endphp
<div class="id-card" style="
    width: {{ $cardWidth }};
    height: {{ $cardHeight }};
    background: {{ $c['background'] }};
    color: {{ $c['text'] }};
    box-sizing: border-box;
    overflow: hidden;
    font-family: DejaVu Sans, sans-serif;
    font-size: 8pt;
    line-height: 1.15;
    position: relative;
">
    @if ($pattern === 'corners')
        <div style="position: absolute; top: 0; left: 0; width: 0; height: 0; border-top: 7mm solid {{ $c['secondary'] }}; border-right: 7mm solid transparent;"></div>
        <div style="position: absolute; top: 0; right: 0; width: 0; height: 0; border-top: 7mm solid {{ $c['secondary'] }}; border-left: 7mm solid transparent;"></div>
        <div style="position: absolute; bottom: 0; left: 0; width: 0; height: 0; border-bottom: 7mm solid {{ $c['secondary'] }}; border-right: 7mm solid transparent;"></div>
        <div style="position: absolute; bottom: 0; right: 0; width: 0; height: 0; border-bottom: 7mm solid {{ $c['secondary'] }}; border-left: 7mm solid transparent;"></div>
    @endif

    <div style="
        background: {{ $c['primary'] }};
        color: #ffffff;
        padding: {{ $isLandscape ? '1.5mm 2.8mm' : '1.6mm 3mm 1.4mm' }};
        display: table;
        width: 100%;
        box-sizing: border-box;
    ">
        <div style="display: table-cell; vertical-align: middle; width: 10mm;">
            @if (!empty($face['school_logo_data_uri']))
                <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $isLandscape ? '7.5mm' : '8mm' }}; width: auto; max-width: 10mm; background: #ffffff;">
            @endif
        </div>
        <div style="display: table-cell; vertical-align: middle; padding-left: 1.5mm;">
            <div style="font-size: {{ $isLandscape ? '8.5pt' : '9pt' }}; font-weight: bold; line-height: 1.15;">{{ $face['school_name'] }}</div>
            @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
                <div style="font-size: 6.5pt;">({{ $face['academic_year'] }})</div>
            @else
                <div style="font-size: 6.5pt;">{{ $face['subject_label'] }} ID</div>
            @endif
        </div>
    </div>

    @if ($isLandscape)
        <div style="padding: 1.8mm 3mm 1.6mm; display: table; width: 100%; box-sizing: border-box;">
            <div style="display: table-cell; vertical-align: middle; width: 19mm;">
                @if ($face['photo_data_uri'])
                    <img src="{{ $face['photo_data_uri'] }}" alt="" style="width: 17.5mm; height: 22mm; object-fit: cover; border: 0.3mm solid {{ $c['primary'] }}; background: {{ $c['secondary'] }};">
                @else
                    <div style="width: 17.5mm; height: 22mm; background: {{ $c['secondary'] }}; border: 0.3mm dashed {{ $c['primary'] }}; text-align: center; font-size: 6pt; padding-top: 8mm; box-sizing: border-box;">No photo</div>
                @endif
            </div>
            <div style="display: table-cell; vertical-align: middle; padding-left: 2mm; padding-right: 1.5mm;">
                <div style="font-size: 8.5pt; font-weight: bold; line-height: 1.15;">{{ $face['person_name'] }}</div>
                @if ($face['show_role_or_programme'] && $face['role_or_programme'])
                    <div style="font-size: 6.5pt; margin-top: 0.6mm;"><span style="color: {{ $c['primary'] }};">Class</span> {{ $face['role_or_programme'] }}</div>
                @endif
                @if (!empty($face['show_guardian_details']))
                    @if (!empty($face['mother_name']))
                        <div style="font-size: 6pt; margin-top: 0.35mm;"><span style="color: {{ $c['primary'] }};">M. Name</span> {{ $face['mother_name'] }}</div>
                    @endif
                    @if (!empty($face['father_name']))
                        <div style="font-size: 6pt; margin-top: 0.25mm;"><span style="color: {{ $c['primary'] }};">F. Name</span> {{ $face['father_name'] }}</div>
                    @endif
                    @if (!empty($face['guardian_phone']))
                        <div style="font-size: 6pt; margin-top: 0.25mm;"><span style="color: {{ $c['primary'] }};">Phone No.</span> {{ $face['guardian_phone'] }}</div>
                    @endif
                @endif
                @if ($face['show_admission_number'] && $face['admission_or_staff_number'])
                    <div style="font-size: 5.5pt; margin-top: 0.4mm;">No. {{ $face['admission_or_staff_number'] }}</div>
                @endif
                <div style="font-size: 5.5pt; margin-top: 0.3mm;">{{ $face['card_number'] }}</div>
            </div>
            <div style="display: table-cell; vertical-align: middle; text-align: right; width: 18mm;">
                @if ($face['qr_data_uri'])
                    <img src="{{ $face['qr_data_uri'] }}" alt="QR" style="width: 17mm; height: 17mm;">
                @else
                    <div style="width: 17mm; height: 17mm; border: 0.3mm dashed {{ $c['primary'] }}; font-size: 5pt; text-align: center; padding-top: 5.5mm; box-sizing: border-box;">QR at issue</div>
                @endif
            </div>
        </div>
    @else
        <div style="padding: 1.6mm 3.5mm 0; text-align: center;">
            @if ($face['photo_data_uri'])
                <img src="{{ $face['photo_data_uri'] }}" alt="" style="width: 18mm; height: 22mm; object-fit: cover; border: 0.35mm solid {{ $c['primary'] }}; background: {{ $c['secondary'] }};">
            @else
                <div style="width: 18mm; height: 22mm; margin: 0 auto; background: {{ $c['secondary'] }}; border: 0.3mm dashed {{ $c['primary'] }}; text-align: center; font-size: 6pt; padding-top: 8mm; box-sizing: border-box;">No photo</div>
            @endif

            <div style="margin-top: 1.1mm; font-size: 8.5pt; font-weight: bold; line-height: 1.12;">{{ $face['person_name'] }}</div>
        </div>

        <div style="padding: 1mm 4.2mm 0;">
            @if ($face['show_role_or_programme'] && $face['role_or_programme'])
                <div style="font-size: 6.5pt;"><span style="color: {{ $c['primary'] }};">Class</span> {{ $face['role_or_programme'] }}</div>
            @endif
            @if (!empty($face['show_guardian_details']))
                @if (!empty($face['mother_name']))
                    <div style="font-size: 6.5pt; margin-top: 0.35mm;"><span style="color: {{ $c['primary'] }};">M. Name</span> {{ $face['mother_name'] }}</div>
                @endif
                @if (!empty($face['father_name']))
                    <div style="font-size: 6.5pt; margin-top: 0.3mm;"><span style="color: {{ $c['primary'] }};">F. Name</span> {{ $face['father_name'] }}</div>
                @endif
                @if (!empty($face['guardian_phone']))
                    <div style="font-size: 6.5pt; margin-top: 0.3mm;"><span style="color: {{ $c['primary'] }};">Phone No.</span> {{ $face['guardian_phone'] }}</div>
                @endif
            @endif
            @if ($face['show_admission_number'] && $face['admission_or_staff_number'])
                <div style="font-size: 5.5pt; margin-top: 0.35mm;">No. {{ $face['admission_or_staff_number'] }}</div>
            @endif
            <div style="font-size: 5.5pt; margin-top: 0.25mm;">{{ $face['card_number'] }}</div>
        </div>

        <div style="margin-top: 1.6mm; text-align: center;">
            @if ($face['qr_data_uri'])
                <img src="{{ $face['qr_data_uri'] }}" alt="QR" style="width: 15mm; height: 15mm;">
            @else
                <div style="width: 15mm; height: 15mm; margin: 0 auto; border: 0.3mm dashed {{ $c['primary'] }}; font-size: 5pt; text-align: center; padding-top: 4.5mm; box-sizing: border-box;">QR at issue</div>
            @endif
        </div>
    @endif

    @if ($pattern === 'stripe')
        <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 2.2mm; background: {{ $c['secondary'] }};"></div>
    @endif
</div>
