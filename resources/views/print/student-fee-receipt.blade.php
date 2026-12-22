<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: {{ $layout['accent_color'] ?? '#0F766E' }}; margin: 0; padding: 24px; }
        .sheet { border: 1px solid #e5e7eb; padding: 24px; color: #111; }
        .header { display: table; width: 100%; margin-bottom: 20px; border-bottom: 3px solid {{ $layout['accent_color'] ?? '#0F766E' }}; padding-bottom: 12px; }
        .header-logo { display: table-cell; width: 88px; vertical-align: middle; }
        .header-logo img { max-height: 72px; max-width: 72px; }
        .header-text { display: table-cell; vertical-align: middle; padding-left: 12px; }
        h1 { font-size: 20px; margin: 0 0 4px; color: #111; }
        .subtitle { font-size: 11px; color: #555; margin: 0; }
        .campus { font-size: 11px; color: #333; margin: 4px 0 0; }
        table.meta { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.meta td { padding: 7px 0; vertical-align: top; border-bottom: 1px solid #f3f4f6; }
        table.meta td:first-child { width: 38%; color: #555; }
        .amount { font-size: 16px; font-weight: bold; color: #111; }
        .footer { margin-top: 28px; font-size: 10px; color: #666; }
        .signature { margin-top: 36px; font-size: 11px; color: #333; }
        .signature-line { border-top: 1px solid #9ca3af; width: 200px; margin-top: 48px; padding-top: 4px; }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="header">
            @if ($schoolLogoDataUri)
                <div class="header-logo">
                    <img src="{{ $schoolLogoDataUri }}" alt="">
                </div>
            @endif
            <div class="header-text">
                <h1>{{ $layout['document_title'] }}</h1>
                @if (!empty($layout['header_subtitle']))
                    <p class="subtitle">{{ $layout['header_subtitle'] }}</p>
                @endif
                <p class="campus"><strong>{{ $school->name }}</strong></p>
                @if ($campusAddress)
                    <p class="subtitle">{{ $campusAddress }}</p>
                @endif
            </div>
        </div>

        <table class="meta">
            <tr>
                <td>Receipt no.</td>
                <td>{{ $receipt->receipt_number }}</td>
            </tr>
            <tr>
                <td>Learner</td>
                <td>{{ $learnerName }}</td>
            </tr>
            <tr>
                <td>Date</td>
                <td>{{ $receipt->issued_at?->timezone(config('app.timezone'))->format('d M Y') }}</td>
            </tr>
            <tr>
                <td>Payment method</td>
                <td>{{ $receipt->payment_method ?? '—' }}</td>
            </tr>
            @if ($layout['show_payment_reference'] && $receipt->payment_reference)
                <tr>
                    <td>Reference</td>
                    <td>{{ $receipt->payment_reference }}</td>
                </tr>
            @endif
            @if ($layout['show_gst_breakdown'] && $gstin)
                <tr>
                    <td>GSTIN</td>
                    <td>{{ $gstin }}</td>
                </tr>
            @endif
            @if ($layout['show_gst_breakdown'] && $receipt->gst_paise)
                <tr>
                    <td>GST included</td>
                    <td>₹{{ number_format($receipt->gst_paise / 100, 2) }}</td>
                </tr>
            @endif
            <tr>
                <td class="amount">Amount received</td>
                <td class="amount">₹{{ number_format($receipt->amount_paise / 100, 2) }}</td>
            </tr>
        </table>

        @if (!empty($layout['signature_label']))
            <div class="signature">
                <div class="signature-line">{{ $layout['signature_label'] }}</div>
            </div>
        @endif

        @if (!empty($layout['footer_text']))
            <div class="footer">{{ $layout['footer_text'] }}</div>
        @endif
    </div>
</body>
</html>