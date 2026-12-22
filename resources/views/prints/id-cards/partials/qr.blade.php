@php
    $qrSize = $qrSize ?? '15mm';
@endphp
@if (!empty($face['qr_data_uri']))
    <img src="{{ $face['qr_data_uri'] }}" alt="QR" style="width: {{ $qrSize }}; height: {{ $qrSize }};">
@else
    <div style="width: {{ $qrSize }}; height: {{ $qrSize }}; margin: 0 auto; border: 0.3mm dashed {{ $c['primary'] }}; font-size: 4.5pt; text-align: center; overflow: hidden;">QR</div>
@endif
