# Mpesa Payment Package for Bagisto

This package adds Mpesa payment integration to your Bagisto e-commerce store.

## Features

- Mpesa STK Push payments
- Transaction management
- Admin dashboard for viewing transactions
- Account balance checking
- Transaction reversal
- Configurable settings through admin panel

## Installation

1. Add the package to your composer.json:

```json
{
    "require": {
        "bruno/mpesa": "*"
    }
}
```

2. Add the package to your `config/app.php` providers array:

```php
Bruno\Mpesa\Providers\MpesaServiceProvider::class
```

3. Run migrations:

```bash
php artisan migrate
```

4. Publish the configuration:

```bash
php artisan vendor:publish --provider="Bruno\Mpesa\Providers\MpesaServiceProvider"
```

## Configuration

1. Go to Admin Panel > Configuration > Sales > Payment Methods
2. Enable Mpesa payment method
3. Configure your Mpesa credentials:
   - Consumer Key
   - Consumer Secret
   - Business Shortcode
   - Passkey
   - Sandbox Mode (for testing)

## Usage

### Checkout Process

1. During checkout, customers can select Mpesa as their payment method
2. They will receive an STK push notification on their phone
3. After completing the payment, the order status will be updated automatically

### Admin Features

1. View all Mpesa transactions
2. Check account balance
3. Process transaction reversals
4. Configure Mpesa settings

## Support

For support, please contact [your-email@example.com](mailto:your-email@example.com)

## License

This package is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT). 