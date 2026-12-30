{{-- The signature and seal of a certificate or letter, or blank spaces for them. The caller passes $signed. --}}
<table class="ec-sign" role="presentation">
    <tr>
        <td>
            <div>For {{ $signed['schoolName'] }}</div>
            @if (!empty($signed['signatureImage']))
                <div class="ec-signature"><img src="{{ $signed['signatureImage'] }}" width="{{ $signed['signatureWidth'] }}" height="{{ $signed['signatureHeight'] }}" style="width: {{ $signed['signatureWidth'] }}px; height: {{ $signed['signatureHeight'] }}px;" alt="Signature of {{ $signed['signatoryName'] }}"></div>
                <div class="ec-signatory ec-signed">{{ $signed['signatoryName'] }}</div>
            @else
                <div class="ec-signatory">{{ $signed['signatoryName'] }}</div>
            @endif
            <div>{{ $signed['signatoryDesignation'] }}</div>
        </td>
        <td class="ec-right">
            @if (!empty($signed['sealImage']))
                <img class="ec-seal-image" src="{{ $signed['sealImage'] }}" width="{{ $signed['sealWidth'] }}" height="{{ $signed['sealHeight'] }}" style="width: {{ $signed['sealWidth'] }}px; height: {{ $signed['sealHeight'] }}px;" alt="Official school seal">
            @else
                <div class="ec-seal">Official School Seal / Stamp</div>
            @endif
        </td>
    </tr>
</table>
