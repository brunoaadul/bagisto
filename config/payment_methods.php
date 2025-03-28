<?php

return [
    'mpesa'  => [
        'code'        => 'mpesa',
        'title'       => 'Mpesa',
        'description' => 'Pay via Mpesa STK Push',
        'class'       => 'App\Payment\Mpesa',
        'active'      => true,
        'sort'        => 8,
    ],
];