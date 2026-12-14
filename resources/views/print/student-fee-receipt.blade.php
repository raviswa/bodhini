<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $receipt->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 8px; }
        .muted { color: #555; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        td { padding: 6px 0; vertical-align: top; }
        .amount { font-size: 16px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Fee receipt</h1>
    <p class="muted">{{ $school->name ?? 'Campus' }}</p>

    <table>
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
        @if ($receipt->payment_reference)
            <tr>
                <td>Reference</td>
                <td>{{ $receipt->payment_reference }}</td>
            </tr>
        @endif
        <tr>
            <td class="amount">Amount received</td>
            <td class="amount">₹{{ number_format($receipt->amount_paise / 100, 2) }}</td>
        </tr>
    </table>
</body>
</html>