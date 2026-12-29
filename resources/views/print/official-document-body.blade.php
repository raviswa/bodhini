<div class="experience-certificate">
    <div class="ec-letterhead">
        @if ($document['schoolLogo'])
            <img class="ec-logo" src="{{ $document['schoolLogo'] }}" alt="">
        @endif
        <div class="ec-school">{{ $document['schoolName'] }}</div>
        @if ($document['schoolAddress'])
            <div class="ec-contact">Address: {{ $document['schoolAddress'] }}</div>
        @endif
        @if ($document['schoolContact'])
            <div class="ec-contact">{{ $document['schoolContact'] }}</div>
        @endif
    </div>

    <table class="ec-meta" role="presentation">
        <tr>
            <td>Ref. No.: {{ $document['reference'] }}</td>
            <td class="ec-right">Date: {{ $document['issuedOn'] }}</td>
        </tr>
    </table>

    @if ($document['addressee'])
        <div class="ec-addressee">To,<br><strong>{{ $document['addressee'] }}</strong></div>
    @endif

    @if ($document['salutation'])
        <div class="ec-heading">{{ $document['salutation'] }}</div>
    @endif
    <div class="ec-title">{{ $document['heading'] }}</div>

    @foreach ($document['blocks'] as $block)
        @if ($block['type'] === 'paragraph')
            <p>{!! nl2br(e($block['text'])) !!}</p>
        @elseif ($block['type'] === 'details')
            @if ($block['rows'] !== [])
                <table class="ec-grid ec-details">
                    @foreach ($block['rows'] as $label => $text)
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            <td>{!! nl2br(e($text)) !!}</td>
                        </tr>
                    @endforeach
                </table>
            @endif
        @else
            <table class="ec-grid">
                <tr>
                    @foreach ($block['columns'] as $column)
                        <th scope="col">{{ $column }}</th>
                    @endforeach
                </tr>
                @foreach ($block['rows'] as $row)
                    <tr>
                        @foreach ($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
                @if ($block['total'])
                    <tr class="ec-total">
                        @foreach ($block['total'] as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endif
            </table>
        @endif
    @endforeach

    <table class="ec-sign" role="presentation">
        <tr>
            <td>
                <div>For {{ $document['schoolName'] }}</div>
                <div class="ec-signatory">{{ $document['signatoryName'] }}</div>
                <div>{{ $document['signatoryDesignation'] }}</div>
            </td>
            <td class="ec-right">
                <div class="ec-seal">Official School Seal / Stamp</div>
            </td>
        </tr>
    </table>

    @if ($document['acceptance'])
        <div class="ec-acceptance">
            <div>{{ $document['acceptance'] }}</div>
            <div class="ec-acceptance-line">Signature: ______________________ &nbsp;&nbsp; Date: ______________</div>
        </div>
    @endif
</div>
