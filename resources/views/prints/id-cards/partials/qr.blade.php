@php
    $qrSize = $qrSize ?? '22mm';
@endphp
@if (!empty($face['qr_data_uri']))
    <div style="display: inline-block; background: #ffffff; padding: 0.8mm;">
        <img src="{{ $face['qr_data_uri'] }}" alt="Scan to verify" style="width: {{ $qrSize }}; height: {{ $qrSize }};">
    </div>
    <div style="font-size: 6pt; margin-top: 0.4mm;">Scan to verify</div>
@endif
