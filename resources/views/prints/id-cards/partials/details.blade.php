@php
    $detailSize = $detailSize ?? '6.5pt';
    $labelColour = $labelColour ?? $c['primary'];
    $detailColour = $detailColour ?? $c['text'];
    $showEmail = $showEmail ?? false;
@endphp
<div style="color: {{ $detailColour }}; font-size: {{ $detailSize }}; line-height: 1.25;">
    @if ($face['show_role_or_programme'] && $face['role_or_programme'])
        <div><span style="color: {{ $labelColour }};">Class</span> {{ $face['role_or_programme'] }}</div>
    @endif
    @if (!empty($face['show_guardian_details']))
        @if (!empty($face['mother_name']))
            <div><span style="color: {{ $labelColour }};">M. Name</span> {{ $face['mother_name'] }}</div>
        @endif
        @if (!empty($face['father_name']))
            <div><span style="color: {{ $labelColour }};">F. Name</span> {{ $face['father_name'] }}</div>
        @endif
        @if (!empty($face['guardian_phone']))
            <div><span style="color: {{ $labelColour }};">Phone No.</span> {{ $face['guardian_phone'] }}</div>
        @endif
    @endif
    @if (!empty($face['date_of_birth']))
        <div><span style="color: {{ $labelColour }};">D.O.B.</span> {{ $face['date_of_birth'] }}</div>
    @endif
    @if ($face['show_admission_number'] && $face['admission_or_staff_number'])
        <div><span style="color: {{ $labelColour }};">ID</span> {{ $face['admission_or_staff_number'] }}</div>
    @endif
    @if (!empty($showEmail) && !empty($face['person_email']))
        <div style="word-wrap: break-word;"><span style="color: {{ $labelColour }};">Email</span> {{ $face['person_email'] }}</div>
    @endif
    <div>{{ $face['card_number'] }}</div>
</div>
