<?php
// packages/Webkul/MpesaPayment/src/Config/system.php

return [
    'payment' => [
        'methods' => [
            'mpesa' => [
                'title'       => 'Mpesa Payment',
                'description' => 'Pay using Mpesa on your mobile device. You will receive an STK Push prompt.',
                'class'       => \Webkul\MpesaPayment\Payment\MpesaPaymentMethod::class,
                'sort'        => 3,
                'active'      => true,
            ],
        ],
    ],
];
