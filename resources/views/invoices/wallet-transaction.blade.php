<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('wallet.invoice.title') }} {{ $transaction->uuid }}</title>
    <style>
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #1f1f1f; }
        .page { position: relative; height: 140mm; padding: 8mm 8mm 0 8mm; box-sizing: border-box; }
        .logo { height: 6mm; }
        h1 { font-size: 13px; font-weight: normal; margin: 4mm 0 1mm; }
        .muted { color: #6b6b6b; }
        table { width: 100%; border-collapse: collapse; margin-top: 2.5mm; }
        th, td { padding: 1.4mm 0.8mm; border-bottom: 0.2mm solid #e5e5e5; text-align: left; vertical-align: top; }
        th { font-weight: normal; color: #6b6b6b; width: 36%; }
        .right { text-align: right; }
        .total th, .total td { font-size: 10px; font-weight: normal; color: #1f1f1f; }
        .footer { position: absolute; left: 8mm; right: 8mm; bottom: 8mm; }
        .footer-text { width: 62%; font-size: 7px; color: #6b6b6b; vertical-align: bottom; }
        .qr { width: 22mm; height: 22mm; }
        .qr-cell { width: 38%; text-align: right; vertical-align: bottom; }
    </style>
</head>
<body>
    <div class="page">
        <img class="logo" src="{{ $logoPath }}" alt="Service Ride">
        <h1>{{ __('wallet.invoice.title') }}</h1>
        <div class="muted">{{ __('wallet.invoice.number') }}: {{ $transaction->uuid }}</div>

        <table>
            <tr><th>{{ __('wallet.invoice.date') }}</th><td>{{ $createdAt }}</td></tr>
            <tr><th>{{ __('wallet.invoice.customer') }}</th><td>{{ $customerName }}</td></tr>
            <tr><th>{{ __('wallet.invoice.email') }}</th><td>{{ $customerEmail }}</td></tr>
            <tr><th>{{ __('wallet.invoice.type') }}</th><td>{{ __('wallet.invoice.types.'.$type) }}</td></tr>
            @if ($transaction->description)
                <tr><th>{{ __('wallet.invoice.description') }}</th><td>{{ $transaction->description }}</td></tr>
            @endif

            @if ($type === 'topup' && $paymentMethod)
                <tr><th>{{ __('wallet.invoice.payment_method') }}</th><td>{{ $paymentMethod['name'] ?? '-' }}</td></tr>
                <tr><th>{{ __('wallet.invoice.payment_category') }}</th><td>{{ $paymentMethod['category'] ?? '-' }}</td></tr>
                <tr><th>{{ __('wallet.invoice.account_name') }}</th><td>{{ $paymentMethod['account_name'] ?? '-' }}</td></tr>
                <tr><th>{{ __('wallet.invoice.account_number') }}</th><td>{{ $paymentMethod['account_number'] ?? '-' }}</td></tr>
            @endif

            @if ($type === 'withdrawal' && $destination)
                <tr><th>{{ __('wallet.invoice.bank') }}</th><td>{{ $destination['bank'] ?? '-' }}</td></tr>
                <tr><th>{{ __('wallet.invoice.account_name') }}</th><td>{{ $destination['account_name'] }}</td></tr>
                <tr><th>{{ __('wallet.invoice.account_number') }}</th><td>{{ $destination['account_number'] }}</td></tr>
            @endif

            @if ($type === 'expense' && $order)
                <tr><th>{{ __('wallet.invoice.order') }}</th><td>#{{ $order->id }}</td></tr>
            @endif
        </table>

        <table>
            <tr><th>{{ __('wallet.invoice.amount') }}</th><td class="right">Rp {{ number_format($transaction->amount, 0, ',', '.') }}</td></tr>
            <tr><th>{{ __('wallet.invoice.fee') }}</th><td class="right">Rp {{ number_format($transaction->fee, 0, ',', '.') }}</td></tr>
            <tr class="total"><th>{{ __('wallet.invoice.total') }}</th><td class="right">Rp {{ number_format($transaction->amount + $transaction->fee, 0, ',', '.') }}</td></tr>
        </table>

        <div class="footer">
            <table>
                <tr>
                    <td class="footer-text">{{ __('wallet.invoice.footer') }}</td>
                    <td class="qr-cell"><img class="qr" src="data:image/svg+xml;base64,{{ $qrBase64 }}" alt="QR"></td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
