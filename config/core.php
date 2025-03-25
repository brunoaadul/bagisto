<?php

return [
    [
        'key'    => 'sales.payment_methods.mpesa',
        'name'   => 'Mpesa',
        'info'   => 'Mpesa STK Push integration for Bagisto by Bruno.',
        'sort'   => 8,
        'fields' => [
            [
                'name'          => 'title',
                'title'         => 'Title',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => true,
            ], 
            [
                'name'          => 'description',
                'title'         => 'Description',
                'type'          => 'textarea',
                'channel_based' => false,
                'locale_based'  => true,
            ], 
            [
                'name'          => 'image',
                'title'         => 'Logo',
                'type'          => 'image',
                'channel_based' => false,
                'locale_based'  => false,
                'validation'    => 'mimes:bmp,jpeg,jpg,png,webp',
            ], 
            [
                'name'          => 'consumer_key',
                'title'         => 'Consumer Key',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ], 
            [
                'name'          => 'consumer_secret',
                'title'         => 'Consumer Secret',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ],[
                'name'          => 'passkey',
                'title'         => 'Passkey',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ], 
            [
                'name'          => 'initiator_name',
                'title'         => 'Initiator Name',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ],
            [
                'name'          => 'initiator_password',
                'title'         => 'Initiator Password',
                'type'          => 'password',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ],
            [
                'name'          => 'party_a',
                'title'         => 'Party A',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ],
            [
                'name'          => 'party_b',
                'title'         => 'Party B',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ],
            [
                'name'          => 'shortcode',
                'title'         => 'Business Short Code',
                'type'          => 'text',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => false,
            ],
            [
                'name'          => 'sandbox',
                'title'         => 'Environment',
                'type'          => 'select',
                'options'       => [
                    [
                        'title' => 'Sandbox',
                        'value' => true,
                    ], 
                    [
                        'title' => 'Live',
                        'value' => false,
                    ],
                ],
                'validation'    => 'required',
            ], 
            [
                'name'          => 'active',
                'title'         => 'Status',
                'type'          => 'boolean',
                'validation'    => 'required',
                'channel_based' => false,
                'locale_based'  => true,
            ],
        ]
    ]
];
