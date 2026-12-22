@php
    $photoWidth = $photoWidth ?? '18mm';
    $photoHeight = $photoHeight ?? '22mm';
    $photoBorder = $photoBorder ?? ($c['primary'] ?? '#1F2937');
    $photoFill = $photoFill ?? ($c['secondary'] ?? '#E5E7EB');
    $photoRadius = $photoRadius ?? '0';
@endphp
@if (!empty($face['photo_data_uri']))
    <img src="{{ $face['photo_data_uri'] }}" alt="" style="width: {{ $photoWidth }}; height: {{ $photoHeight }}; object-fit: cover; border: 0.45mm solid {{ $photoBorder }}; background: {{ $photoFill }}; border-radius: {{ $photoRadius }};">
@else
    <div style="width: {{ $photoWidth }}; height: {{ $photoHeight }}; margin: 0 auto; background: {{ $photoFill }}; border: 0.3mm dashed {{ $photoBorder }}; border-radius: {{ $photoRadius }}; text-align: center; font-size: 5.5pt; overflow: hidden; white-space: nowrap; color: {{ $c['text'] }};">No photo</div>
@endif
