<?php

return [
    [
        'key' => 'sales',
        'name' => 'Sales',
        'sort' => 5,
        'info' => '',
        'fields' => [
            [
                'key' => 'sales.payment_methods',
                'name' => 'Payment Methods',
                'sort' => 5,
                'info' => '',
                'fields' => [
                    [
                        'key'    => 'sales.payment_methods.mpesa',
                        'name'   => 'Mpesa',
                        'sort'   => 8,
                        'info'   => '',
                        'fields' => [
                            [
                                'name'          => 'title',
                                'title'         => 'Title',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => true,
                            ], [
                                'name'          => 'description',
                                'title'         => 'Description',
                                'type'          => 'textarea',
                                'channel_based' => false,
                                'locale_based'  => true,
                            ], [
                                'name'          => 'InitiatorName',
                                'title'         => 'Initiator Name',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'PartyA',
                                'title'         => 'Party A',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'PartyB',
                                'title'         => 'Party B',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'PhoneNumber',
                                'title'         => 'Phone Number',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'BusinessShortCode',
                                'title'         => 'Business Shortcode',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'InitiatorPassword',
                                'title'         => 'Initiator Password',
                                'type'          => 'password',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'consumer_key',
                                'title'         => 'Consumer Key',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'consumer_secret',
                                'title'         => 'Consumer Secret',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'shortcode',
                                'title'         => 'Shortcode/Paybill',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'passkey',
                                'title'         => 'Passkey',
                                'type'          => 'text',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => false,
                            ], [
                                'name'          => 'image',
                                'title'         => 'Logo',
                                'type'          => 'image',
                                'channel_based' => false,
                                'locale_based'  => false,
                                'validation'    => 'mimes:bmp,jpeg,jpg,png,webp',
                            ], [
                                'name'    => 'sandbox',
                                'title'   => 'Environment',
                                'type'    => 'select',
                                'options' => [
                                    [
                                        'title' => 'Sandbox',
                                        'value' => true,
                                    ], [
                                        'title' => 'Live',
                                        'value' => false,
                                    ],
                                ],
                                'validation'    => 'required',
                            ], [
                                'name'          => 'active',
                                'title'         => 'Status',
                                'type'          => 'boolean',
                                'validation'    => 'required',
                                'channel_based' => false,
                                'locale_based'  => true
                            ],
                        ]
                    ]
                ]
            ]
        ]
    ]
];