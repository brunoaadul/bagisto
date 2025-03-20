<?php

return [
    'mpesa'  => [
        'code'        => 'mpesa',
        'title'       => 'Mpesa',
        'description' => 'Pay via Mpesa STK Push',
        'class'       => 'Bruno\Mpesa\Payment\Mpesa',
        'active'      => true,
        'sort'        => 8,
    ],
];