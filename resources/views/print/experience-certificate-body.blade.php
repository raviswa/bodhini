<div class="experience-certificate">
    <div class="ec-letterhead">
        @if ($certificate['schoolLogo'])
            <img class="ec-logo" src="{{ $certificate['schoolLogo'] }}" alt="">
        @endif
        <div class="ec-school">{{ $certificate['schoolName'] }}</div>
        @if ($certificate['schoolAddress'])
            <div class="ec-contact">Address: {{ $certificate['schoolAddress'] }}</div>
        @endif
        @if ($certificate['schoolContact'])
            <div class="ec-contact">{{ $certificate['schoolContact'] }}</div>
        @endif
    </div>

    <table class="ec-meta" role="presentation">
        <tr>
            <td>Ref. No.: {{ $certificate['reference'] }}</td>
            <td class="ec-right">Date: {{ $certificate['issuedOn'] }}</td>
        </tr>
    </table>

    <div class="ec-heading">TO WHOMSOEVER IT MAY CONCERN</div>
    <div class="ec-title">EXPERIENCE CERTIFICATE</div>

    <p>This is to certify that <strong>{{ $certificate['employee'] }}</strong> was employed with {{ $certificate['schoolPlace'] }}, as <strong>{{ $certificate['designation'] }}</strong> from <strong>{{ $certificate['fromDate'] }}</strong> to <strong>{{ $certificate['toDate'] }}</strong>.</p>

    <p>During their tenure with us, they were responsible for {{ $certificate['responsibilities'] }}.</p>

    <p>We found {{ $certificate['employee'] }} to be sincere, dedicated, patient, and professional in their duties. Their conduct and rapport with children, parents, and colleagues were exemplary throughout their association with our institute.</p>

    <p>We wish them all the very best in their future endeavors.</p>

    <table class="ec-sign" role="presentation">
        <tr>
            <td>
                <div>For {{ $certificate['schoolName'] }}</div>
                <div class="ec-signatory">{{ $certificate['signatoryName'] }}</div>
                <div>{{ $certificate['signatoryDesignation'] }}</div>
            </td>
            <td class="ec-right">
                <div class="ec-seal">Official School Seal / Stamp</div>
            </td>
        </tr>
    </table>
</div>
