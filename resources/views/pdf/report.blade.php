@php
    $dir = in_array(app()->getLocale(), ['fa', 'ps'], true) ? 'rtl' : 'ltr';
    $pdfLocale = app()->getLocale();
    include resource_path('views/pdf/typeface.php');
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfRegular }}') format('truetype'); font-weight: 400; }
        @font-face { font-family: '{{ $pdfFamily }}'; src: url('{{ $pdfBold }}') format('truetype'); font-weight: 700; }
        html, body { background: #fff; color: #18181b; color-scheme: light; font-family: '{{ $pdfFamily }}', DejaVu Sans, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 4px; text-align: start; }
        h1 { font-size: 16px; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    <table>
        <thead>
            <tr>
                @foreach($report['columns'] as $column)
                    <th>{{ __('reports.columns.'.$column['key']) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($report['rows']['data'] as $row)
                <tr>
                    @foreach($report['columns'] as $column)
                        @php $value = $row[$column['key']] ?? ''; @endphp
                        <td>
                            @if(($column['format'] ?? '') === 'money')
                                {{ \App\Support\Money::format($value) }}
                            @elseif(($column['format'] ?? '') === 'status')
                                {{ __('status.'.$value) }}
                            @elseif(($column['format'] ?? '') === 'customer_type')
                                {{ __('customers.'.$value) }}
                            @else
                                {{ is_scalar($value) ? $value : '' }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
