<?php

return [
    'public_voucher_codes' => array_values(array_filter(array_map('trim', explode(',', (string) env('MAISON_PUBLIC_VOUCHER_CODES', ''))))),
];
