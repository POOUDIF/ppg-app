<?php

return [
    /*
    |--------------------------------------------------------------------------
    | HOPES API Configuration
    |--------------------------------------------------------------------------
    */

    'base_url'       => env('HOPES_API_URL', 'https://cvstrnUAT.shf.co.id'),
    'encryption_key' => env('HOPES_ENCRYPTION_KEY', 'ABC'),
    'screen_id'      => env('HOPES_SCREEN_ID', 'OPIS'),
    'timeout'        => env('HOPES_API_TIMEOUT', 30),
    'retry_times'    => env('HOPES_RETRY_TIMES', 3),
    'retry_delay'    => env('HOPES_RETRY_DELAY', 5),

    /*
    |--------------------------------------------------------------------------
    | HOPES-Eligible Position IDs
    |--------------------------------------------------------------------------
    | Position IDs allowed to use the HOPES form and sync feature.
    | Add new positions here via the HOPES_POSITIONS env variable (comma-separated).
    */
    'positions' => array_map('intval', explode(',', env('HOPES_POSITIONS', '45'))),
];
