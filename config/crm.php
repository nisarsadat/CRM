<?php

return [

    /*
    |--------------------------------------------------------------------------
    | System currency
    |--------------------------------------------------------------------------
    |
    | The ledger is USD. Amounts are stored as decimal strings and calculated
    | with fixed scale so reports do not drift.
    |
    */

    'currency' => 'USD',
    'currency_symbol' => '$',

    'locales' => ['en', 'fa', 'ps'],

    'rtl_locales' => ['fa', 'ps'],

    'upload' => [
        'photo_mimes' => ['jpg', 'jpeg', 'png', 'webp'],
        'photo_max_kb' => 2048,
        'document_mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx'],
        'document_max_kb' => 10240,
    ],

];
