# M-Pesa Payment Integration for Bagisto

This package provides seamless M-Pesa payment integration for the Bagisto e-commerce platform, allowing customers to pay using M-Pesa's STK Push functionality.

## Features

- M-Pesa STK Push integration
- Automatic payment verification
- Admin configuration panel
- Responsive payment form
- Transaction status tracking
- Support for both sandbox and production environments

## Installation

1. Clone this repository into your Bagisto's `packages/Bruno/Mpesa` directory:

```bash
git clone https://github.com/yourusername/bagisto-mpesa.git packages/Bruno/Mpesa
```

2. Add the following to your `composer.json` file:

```json
"require": {
    "bruno/mpesa": "*"
},
"repositories": [
    {
        "type": "path",
        "url": "packages/Bruno/Mpesa"
    }
]
```

3. Install the package:

```bash
composer require bruno/mpesa
```

4. Publish the package assets, configurations, and migrations:

```bash
php artisan vendor:publish --provider="Bruno\Mpesa\Providers\MpesaServiceProvider"
```

5. Run the migrations:

```bash
php artisan migrate
```

6. Add the following environment variables to your `.env` file (optional, can also be configured in admin panel):

```
MPESA_CONSUMER_KEY=your_consumer_key
MPESA_CONSUMER_SECRET=your_consumer_secret
MPESA_BUSINESS_SHORTCODE=your_shortcode
MPESA_PASSKEY=your_passkey
```

## Configuration

1. Log in to your Bagisto admin panel
2. Navigate to **Sales > Payment Methods**
3. Find and click on **M-Pesa** to configure
4. Fill in the required fields:
   - **Title**: The title shown to customers (e.g., "Pay with M-Pesa")
   - **Description**: A brief description of the payment method
   - **Business Shortcode**: Your M-Pesa paybill or till number
   - **Consumer Key**: Your Daraja API consumer key
   - **Consumer Secret**: Your Daraja API consumer secret
   - **Passkey**: Your M-Pesa passkey
   - **Environment**: Choose between Sandbox (testing) or Live
   - **Status**: Enable or disable the payment method

5. Save the configuration

## How It Works

1. During checkout, customers select M-Pesa as their payment method
2. They enter their M-Pesa phone number
3. An STK push notification is sent to their phone
4. Customer enters their M-Pesa PIN on their phone
5. Payment is processed and verified automatically
6. Customer is redirected to the order confirmation page

## Troubleshooting

If you encounter any issues:

1. Check that your M-Pesa API credentials are correct
2. Ensure your server can make outbound HTTPS requests
3. Verify that your callback URL is accessible from the internet
4. Check the Laravel logs for detailed error messages

## License

This package is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Credits

Developed by Bruno for the Bagisto e-commerce platform. 