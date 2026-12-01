@php
    $pdfLocale = $pdfLocale ?? app()->getLocale();
    $faces = [
        'en' => ['Inter', 'Inter-Regular.ttf', 'Inter-SemiBold.ttf'],
        'fa' => ['Vazirmatn', 'Vazirmatn-Regular.ttf', 'Vazirmatn-SemiBold.ttf'],
        'ps' => ['Noto Sans Arabic', 'NotoSansArabic-Regular.ttf', 'NotoSansArabic-SemiBold.ttf'],
    ];
    [$pdfFamily, $regularName, $boldName] = $faces[$pdfLocale] ?? $faces['fa'];
    $regularPath = public_path('fonts/'.$regularName);
    $boldPath = public_path('fonts/'.$boldName);
    if (! is_file($regularPath)) {
        $pdfFamily = 'Noto Naskh';
        $regularPath = public_path('fonts/NotoNaskhArabic-Regular.ttf');
        $boldPath = public_path('fonts/NotoNaskhArabic-Bold.ttf');
    }
    if (! is_file($boldPath)) {
        $boldPath = $regularPath;
    }
    $pdfRegular = str_replace('\\', '/', $regularPath);
    $pdfBold = str_replace('\\', '/', $boldPath);
@endphp
