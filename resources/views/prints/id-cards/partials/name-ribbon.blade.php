@php
    /** @var array $face */
    $c = $face['colours'];
    $isLandscape = ($face['orientation'] ?? 'portrait') === 'landscape';
    $ribbonColour = $ribbonColour ?? $c['primary'];
    $tailColour = $tailColour ?? $c['accent'];
    $cardBackground = $cardBackground ?? $c['background'];
    $ribbonWidth = $isLandscape ? '46mm' : '42mm';
@endphp
<div class="id-card-name-ribbon" style="margin-top: 1.2mm; text-align: {{ $isLandscape ? 'left' : 'center' }};">
    <table style="{{ $isLandscape ? '' : 'margin: 0 auto;' }} border-collapse: collapse; width: {{ $ribbonWidth }};">
        <tr>
            <td style="padding: 0; vertical-align: middle; width: 3.4mm;">
                <div style="position: relative; width: 3.4mm; height: 5.2mm; background: {{ $tailColour }};">
                    <div style="position: absolute; left: 0; top: 0; width: 0; height: 0; border-top: 2.6mm solid transparent; border-bottom: 2.6mm solid transparent; border-left: 1.7mm solid {{ $cardBackground }};"></div>
                </div>
            </td>
            <td style="background: {{ $ribbonColour }}; color: #ffffff; font-weight: bold; font-size: 8pt; line-height: 1.15; padding: 0.8mm 2.2mm; text-align: center;">
                {{ $face['person_name'] }}
            </td>
            <td style="padding: 0; vertical-align: middle; width: 3.4mm;">
                <div style="position: relative; width: 3.4mm; height: 5.2mm; background: {{ $tailColour }};">
                    <div style="position: absolute; right: 0; top: 0; width: 0; height: 0; border-top: 2.6mm solid transparent; border-bottom: 2.6mm solid transparent; border-right: 1.7mm solid {{ $cardBackground }};"></div>
                </div>
            </td>
        </tr>
    </table>
</div>
