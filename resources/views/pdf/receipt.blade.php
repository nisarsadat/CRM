@php
    $locale = app()->getLocale();
    $dir = in_array($locale, ['fa', 'ps'], true) ? 'rtl' : 'ltr';
    $pdfLocale = $locale;
    include resource_path('views/pdf/typeface.php');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ $payment->receipt_number }}</title>
    <style>
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfRegular }}') format('truetype'); font-weight: 400; }
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfBold }}') format('truetype'); font-weight: 700; }
        html, body { margin: 0; background: #fff; color: #18181b; color-scheme: light; font-family: '{{ $pdfFamily }}', DejaVu Sans, sans-serif; font-size: 13px; }
        .page { padding: 32px; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 6px 0; vertical-align: top; }
        .muted { color: #64748b; }
        img.logo { max-height: 52px; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar" style="padding:12px 32px;"><button onclick="window.print()">{{ __('actions.print') }}</button></div>
    <div class="page">
        @if($company['logo'])<img class="logo" src="{{ $company['logo'] }}" alt="">@endif
        <h1>{{ $company['name'] }}</h1>
        <p class="muted">{{ $company['address'] }}<br>{{ $company['phone'] }} · {{ $company['email'] }}</p>
        <h2>{{ __('pdf.receipt') }} {{ $payment->receipt_number }}</h2>
        <table>
            <tr><td>{{ __('fields.date') }}</td><td>{{ $payment->payment_date->toDateString() }}</td></tr>
            <tr><td>{{ __('fields.customer') }}</td><td>{{ $payment->customer->displayName() }}</td></tr>
            <tr><td>{{ __('fields.invoice') }}</td><td>{{ $payment->invoice->invoice_number }}</td></tr>
            <tr><td>{{ __('fields.method') }}</td><td>{{ $payment->method->name }}</td></tr>
            <tr><td>{{ __('fields.reference') }}</td><td>{{ $payment->reference_number }}</td></tr>
            <tr><td>{{ __('fields.amount') }}</td><td><strong>{{ $money($payment->amount) }}</strong></td></tr>
            <tr><td>{{ __('fields.status') }}</td><td>{{ __('status.'.$payment->status) }}</td></tr>
            <tr><td>{{ __('payments.received_by') }}</td><td>{{ $payment->receiver?->name }}</td></tr>
        </table>
        @if($payment->notes)<p>{{ $payment->notes }}</p>@endif
        <p class="muted">{{ __('pdf.thanks') }}</p>
    </div>
</body>
</html>
