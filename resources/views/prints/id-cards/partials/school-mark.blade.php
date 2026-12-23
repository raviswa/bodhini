@php
    $markColour = $markColour ?? '#ffffff';
    $markSize = $markSize ?? '8pt';
    $markLogoHeight = $markLogoHeight ?? '8mm';
@endphp
<div style="display: table; width: 100%;">
    <div style="display: table-cell; vertical-align: middle; width: 10mm;">
        @if (!empty($face['school_logo_data_uri']))
            <img src="{{ $face['school_logo_data_uri'] }}" alt="" style="height: {{ $markLogoHeight }}; width: auto; max-width: 10mm;">
        @endif
    </div>
    <div style="display: table-cell; vertical-align: middle; padding-left: 1.5mm; color: {{ $markColour }};">
        <div style="font-size: {{ $markSize }}; font-weight: bold; line-height: 1.15;">{{ $face['school_name'] }}</div>
        @if (!empty($face['show_academic_year']) && !empty($face['academic_year']))
            <div style="font-size: 6pt;">({{ $face['academic_year'] }})</div>
        @else
            <div style="font-size: 6pt;">{{ $face['subject_label'] }} ID</div>
        @endif
    </div>
</div>
