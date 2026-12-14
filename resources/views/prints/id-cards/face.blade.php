@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'landscape') === 'landscape';
@endphp
<div class="id-card" style="
    width: {{ $isLandscape ? '85.6mm' : '54mm' }};
    height: {{ $isLandscape ? '54mm' : '85.6mm' }};
    background: {{ $c['background'] }};
    color: {{ $c['text'] }};
    border: 0.4mm solid {{ $c['primary'] }};
    box-sizing: border-box;
    overflow: hidden;
    font-family: DejaVu Sans, sans-serif;
    position: relative;
    page-break-after: always;
">
    <div style="
        background: {{ $c['primary'] }};
        color: #ffffff;
        padding: 2mm 2.5mm;
        display: table;
        width: 100%;
        box-sizing: border-box;
    ">
        <div style="display: table-cell; vertical-align: middle; width: 10mm;">
            @if ($face['school_logo_data_uri'])
                <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: 8mm; width: auto; max-width: 10mm;">
            @endif
        </div>
        <div style="display: table-cell; vertical-align: middle; padding-left: 1.5mm;">
            <div style="font-size: 8pt; font-weight: bold; line-height: 1.15;">{{ $face['school_name'] }}</div>
            <div style="font-size: 6pt; opacity: 0.9;">{{ $face['subject_label'] }} ID</div>
        </div>
    </div>

    <div style="padding: 2mm 2.5mm; display: table; width: 100%; box-sizing: border-box;">
        <div style="display: table-cell; vertical-align: top; width: {{ $isLandscape ? '22mm' : '100%' }};">
            @if ($face['photo_data_uri'])
                <img src="{{ $face['photo_data_uri'] }}" alt="" style="
                    width: {{ $isLandscape ? '20mm' : '28mm' }};
                    height: {{ $isLandscape ? '24mm' : '34mm' }};
                    object-fit: cover;
                    border: 0.3mm solid {{ $c['secondary'] }};
                    background: {{ $c['secondary'] }};
                ">
            @else
                <div style="
                    width: {{ $isLandscape ? '20mm' : '28mm' }};
                    height: {{ $isLandscape ? '24mm' : '34mm' }};
                    background: {{ $c['secondary'] }};
                    border: 0.3mm dashed {{ $c['primary'] }};
                    text-align: center;
                    font-size: 6pt;
                    padding-top: {{ $isLandscape ? '9mm' : '14mm' }};
                    box-sizing: border-box;
                ">No photo</div>
            @endif
        </div>
        <div style="display: table-cell; vertical-align: top; padding-left: {{ $isLandscape ? '2mm' : '0' }}; padding-top: {{ $isLandscape ? '0' : '2mm' }};">
            <div style="font-size: 10pt; font-weight: bold; line-height: 1.2;">{{ $face['person_name'] }}</div>
            @if ($face['show_role_or_programme'] && $face['role_or_programme'])
                <div style="font-size: 7pt; margin-top: 1mm; color: {{ $c['primary'] }};">{{ $face['role_or_programme'] }}</div>
            @endif
            @if ($face['show_admission_number'] && $face['admission_or_staff_number'])
                <div style="font-size: 6.5pt; margin-top: 1mm;">No. {{ $face['admission_or_staff_number'] }}</div>
            @endif
            @if ($face['show_blood_group'] && $face['blood_group'])
                <div style="font-size: 6.5pt; margin-top: 0.5mm;">Blood {{ $face['blood_group'] }}</div>
            @endif
            <div style="font-size: 6pt; margin-top: 1.5mm; letter-spacing: 0.3px;">{{ $face['card_number'] }}</div>
        </div>
        @if ($isLandscape)
            <div style="display: table-cell; vertical-align: middle; text-align: right; width: 24mm;">
                @if ($face['qr_data_uri'])
                    <img src="{{ $face['qr_data_uri'] }}" alt="QR" style="width: 22mm; height: 22mm;">
                @else
                    <div style="
                        width: 22mm; height: 22mm;
                        border: 0.3mm dashed {{ $c['primary'] }};
                        font-size: 5.5pt; text-align: center; padding-top: 7mm; box-sizing: border-box;
                    ">QR at issue</div>
                @endif
            </div>
        @endif
    </div>

    @unless ($isLandscape)
        <div style="position: absolute; bottom: 2mm; right: 2mm;">
            @if ($face['qr_data_uri'])
                <img src="{{ $face['qr_data_uri'] }}" alt="QR" style="width: 20mm; height: 20mm;">
            @else
                <div style="
                    width: 20mm; height: 20mm;
                    border: 0.3mm dashed {{ $c['primary'] }};
                    font-size: 5.5pt; text-align: center; padding-top: 6mm; box-sizing: border-box;
                ">QR at issue</div>
            @endif
        </div>
    @endunless

    <div style="
        position: absolute; bottom: 0; left: 0; right: 0;
        height: 1.8mm; background: {{ $c['accent'] }};
    "></div>
</div>
