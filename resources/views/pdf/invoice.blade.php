@php
    $locale = in_array($invoice->locale, ['en', 'fa', 'ps'], true) ? $invoice->locale : app()->getLocale();
    app()->setLocale($locale);
    $dir = in_array($locale, ['fa', 'ps'], true) ? 'rtl' : 'ltr';
    $pdfLocale = $locale;
    include resource_path('views/pdf/typeface.php');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_number }}</title>
    <style>
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfRegular }}') format('truetype'); font-weight: 400; }
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfBold }}') format('truetype'); font-weight: 700; }
        * { box-sizing: border-box; }
        html, body { margin: 0; background: #fff; color: #18181b; color-scheme: light; font-family: '{{ $pdfFamily }}', DejaVu Sans, sans-serif; font-size: 12px; }
        .page { padding: 28px 32px; }
        h1 { margin: 0; font-size: 22px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 6px 4px; text-align: start; vertical-align: top; }
        .muted { color: #64748b; }
        .line { border-top: 1px solid #e2e8f0; }
        .totals td { padding: 3px 0; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 10px; background: #e2e8f0; }
        .sign { margin-top: 28px; width: 220px; }
        img.logo { max-height: 56px; }
        img.signature { max-height: 48px; }
        @media print { .toolbar { display: none; } }
    </style>
</head>
<body>
    <div class="toolbar" style="padding:12px 32px;">
        <button onclick="window.print()">{{ __('actions.print') }}</button>
    </div>
    <div class="page">
        <table>
            <tr>
                <td>
                    @if($company['logo'])<img class="logo" src="{{ $company['logo'] }}" alt="">@endif
                    <h1>{{ $company['name'] }}</h1>
                    <div class="muted">{{ $company['address'] }}</div>
                    <div class="muted">{{ $company['phone'] }} · {{ $company['email'] }}</div>
                </td>
                <td style="text-align:end;">
                    <div class="muted">{{ __('pdf.invoice') }}</div>
                    <strong>{{ $invoice->invoice_number }}</strong>
                    <div class="badge">{{ __('status.'.$invoice->calculatedStatus()) }}</div>
                    <div>{{ __('fields.invoice_date') }}: {{ $invoice->invoice_date->toDateString() }}</div>
                    <div>{{ __('fields.due_date') }}: {{ $invoice->due_date->toDateString() }}</div>
                </td>
            </tr>
        </table>
        <p><strong>{{ __('pdf.bill_to') }}</strong><br>
            {{ $invoice->bill_to_company ?: $invoice->bill_to_name }}<br>
            @if($invoice->bill_to_company){{ $invoice->bill_to_name }}<br>@endif
            {{ $invoice->bill_to_phone }} · {{ $invoice->bill_to_email }}<br>
            {{ $invoice->bill_to_address }}
        </p>
        <table>
            <thead>
                <tr class="line">
                    <th>{{ __('fields.description') }}</th>
                    <th>{{ __('fields.quantity') }}</th>
                    <th>{{ __('fields.unit_price') }}</th>
                    <th>{{ __('fields.discount') }}</th>
                    <th>{{ __('fields.total') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr class="line">
                        <td>
                            {{ $item->displayDescription($locale) }}
                            @if($item->period_start)
                                <div class="muted">{{ $item->period_start->toDateString() }} – {{ $item->period_end?->toDateString() }}</div>
                            @endif
                        </td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $money($item->unit_price) }}</td>
                        <td>{{ $money($item->line_discount) }}</td>
                        <td>{{ $money($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <table class="totals" style="margin-top:12px; width:260px; margin-inline-start:auto;">
            <tr><td>{{ __('fields.subtotal') }}</td><td>{{ $money($invoice->subtotal) }}</td></tr>
            <tr><td>{{ __('fields.discount') }}</td><td>{{ $money($invoice->discount) }}</td></tr>
            <tr><td>{{ __('invoices.credits') }}</td><td>{{ $money($invoice->adjustment_total) }}</td></tr>
            <tr><td><strong>{{ __('fields.total') }}</strong></td><td><strong>{{ $money($invoice->total) }}</strong></td></tr>
            <tr><td>{{ __('fields.paid') }}</td><td>{{ $money($invoice->paid_amount) }}</td></tr>
            <tr><td>{{ __('fields.balance') }}</td><td>{{ $money($invoice->balance) }}</td></tr>
        </table>
        @if($invoice->terms)
            <p class="muted"><strong>{{ __('fields.terms') }}</strong><br>{{ $invoice->terms }}</p>
        @endif
        <div class="sign">
            @if($company['signature'])<img class="signature" src="{{ $company['signature'] }}" alt="">@endif
            <div class="line">{{ $company['signatory'] }}</div>
            <div class="muted">{{ __('pdf.authorized') }}</div>
        </div>
    </div>
</body>
</html>
