@inject('mpesaPayment', 'Bruno\Mpesa\Payment\Mpesa')

{!! view_render_event('bagisto.shop.checkout.payment.mpesa.before') !!}

<div class="mpesa-payment-container">
    <div class="payment-method-header">
        <span class="payment-method-title">{{ __('M-Pesa Payment') }}</span>
    </div>

    <div class="payment-method-body">
        <form method="POST" action="{{ route('mpesa.process') }}" id="mpesa-payment-form">
            @csrf
            <div class="control-group">
                <label for="mpesa_phone">{{ __('Phone Number') }} <span>*</span></label>

                <input
                    type="text"
                    id="mpesa_phone"
                    name="mpesa_phone"
                    placeholder="07XXXXXXXX"
                    required
                    value="{{ cart()->getCart() && cart()->getCart()->billing_address ? cart()->getCart()->billing_address->phone : '' }}"
                />

                <span class="hidden" id="phone-error">
                    {{ __('Please enter a valid phone number') }}
                </span>
            </div>

            <div class="payment-details">
                <div class="flex">
                    <span>{{ __('Amount to Pay:') }}</span>
                    <span>{{ core()->currency(cart()->getCart()->grand_total) }}</span>
                </div>
                <div class="flex">
                    <span>{{ __('Order Reference:') }}</span>
                    <span>#{{ cart()->getCart()->id }}</span>
                </div>
            </div>

            <div class="text-right">
                <button type="submit" id="mpesa-submit-btn">
                    {{ __('Pay with M-Pesa') }}
                </button>
            </div>
        </form>
    </div>
</div>

{!! view_render_event('bagisto.shop.checkout.payment.mpesa.after') !!}

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('mpesa-payment-form');
    if (form) {
        const phoneInput = document.getElementById('mpesa_phone');
        const phoneError = document.getElementById('phone-error');
        const submitBtn = document.getElementById('mpesa-submit-btn');

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            // Validate phone number
            const phone = phoneInput.value.trim();
            const phoneRegex = /^(0|254|\+254)[17][0-9]{8}$/;

            if (!phoneRegex.test(phone)) {
                phoneError.classList.remove('hidden');
                return false;
            }

            phoneError.classList.add('hidden');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner inline-block w-4 h-4 border-2 border-white rounded-full border-t-transparent animate-spin mr-2"></span> {{ __("Processing...") }}';

            // Submit form via AJAX
            fetch('{{ route("mpesa.process") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: new URLSearchParams({
                    'mpesa_phone': phone,
                    '_token': '{{ csrf_token() }}'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = data.redirect_url;
                } else {
                    alert(data.message || 'Payment failed. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '{{ __("Pay with M-Pesa") }}';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '{{ __("Pay with M-Pesa") }}';
            });
        });
    }
});
</script>