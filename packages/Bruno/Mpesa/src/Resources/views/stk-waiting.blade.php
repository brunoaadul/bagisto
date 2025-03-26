<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>M-Pesa Payment Processing</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: #f5f5f5;
        }

        .container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            text-align: center;
            max-width: 400px;
            width: 90%;
        }

        .logo {
            width: 100px;
            margin-bottom: 1rem;
        }

        h1 {
            color: #333;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .steps {
            text-align: left;
            margin: 1.5rem 0;
        }

        .step {
            margin: 0.5rem 0;
            padding: 0.5rem;
            border-radius: 5px;
            background: #f9f9f9;
            display: flex;
            align-items: center;
        }

        .step.active {
            background: #e8f5e9;
        }

        .step-number {
            width: 24px;
            height: 24px;
            background: #4CAF50;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 10px;
            font-size: 0.9rem;
        }

        .spinner {
            width: 40px;
            height: 40px;
            margin: 1rem auto;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #4CAF50;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .warning {
            color: #856404;
            background-color: #fff3cd;
            border: 1px solid #ffeeba;
            padding: 0.75rem;
            border-radius: 5px;
            margin-top: 1rem;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <img src="{{ asset('vendor/mpesa/images/mpesa-logo.png') }}" alt="M-Pesa Logo" class="logo" onerror="this.src='https://www.safaricom.co.ke/images/Mpesa-Logo.png'">
        <h1>M-Pesa Payment in Progress</h1>

        <div class="steps">
            <div class="step active">
                <span class="step-number">1</span>
                <span>STK Push sent to your phone</span>
            </div>
            <div class="step" id="step2">
                <span class="step-number">2</span>
                <span>Enter your M-Pesa PIN</span>
            </div>
            <div class="step" id="step3">
                <span class="step-number">3</span>
                <span>Processing payment</span>
            </div>
        </div>

        <div class="spinner"></div>

        <div class="warning">
            Please do not close this window. You will be redirected automatically once the payment is complete.
        </div>
    </div>

    <script>
        let attempts = 0;
        const maxAttempts = 60; // 5 minutes (checking every 5 seconds)

        function checkPaymentStatus() {
            if (attempts >= maxAttempts) {
                alert('Payment verification timeout. Please contact support if amount was deducted.');
                window.location.href = '{{ route("shop.checkout.cart.index") }}';
                return;
            }

            fetch('{{ route("mpesa.status", ["orderId" => $orderId]) }}')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.redirect) {
                        document.getElementById('step2').classList.add('active');
                        document.getElementById('step3').classList.add('active');
                        window.location.href = data.redirect;
                    } else {
                        attempts++;
                        setTimeout(checkPaymentStatus, 5000);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    attempts++;
                    setTimeout(checkPaymentStatus, 5000);
                });
        }

        // Start checking payment status
        setTimeout(checkPaymentStatus, 5000);
    </script>
</body>
</html>