<div class="paypal-button-container">
    <div class="mpesa-form">
        <div class="form-group">
            <label for="mpesa_phone">Phone Number (Format: 07XXXXXXXX)</label>
            <input 
                type="text" 
                class="form-control" 
                id="mpesa_phone" 
                name="phone_number"
                value="{{ old('phone_number', $billingAddress->phone ?? '') }}"
                placeholder="Enter M-Pesa Phone Number"
                required
            >
        </div>
        
        <div class="payment-details">
            <p>Amount to Pay: KES {{ number_format($cart->grand_total, 2) }}</p>
            <p>Order Reference: {{ $cart->id }}</p>
        </div>

        <div class="button-container">
            <button type="button" class="btn btn-primary" onclick="initiatePayment()">
                Pay with M-Pesa
            </button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function initiatePayment() {
    var phoneNumber = document.getElementById('mpesa_phone').value;
    
    // Basic phone number validation
    if (!phoneNumber.match(/^0[17][0-9]{8}$/)) {
        alert('Please enter a valid Safaricom phone number');
        return;
    }

    // Show loading state
    document.querySelector('.button-container button').disabled = true;
    document.querySelector('.button-container button').innerHTML = 'Processing...';

    // Redirect to STK push initiation
    window.location.href = "{{ route('mpesa.process') }}?phone=" + phoneNumber;
}
</script>

<style>
.mpesa-form {
    max-width: 400px;
    margin: 20px auto;
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    background: #fff;
}

.form-group {
    margin-bottom: 15px;
}

.form-group label {
    display: block;
    margin-bottom: 5px;
    font-weight: bold;
}

.form-control {
    width: 100%;
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 4px;
}

.payment-details {
    margin: 15px 0;
    padding: 10px;
    background: #f9f9f9;
    border-radius: 4px;
}

.button-container {
    text-align: center;
}

.btn-primary {
    background: #4CAF50;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.btn-primary:disabled {
    background: #cccccc;
}
</style>
@endpush 