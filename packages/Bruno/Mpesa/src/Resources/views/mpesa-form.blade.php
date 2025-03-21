@inject('mpesaPayment', 'Bruno\Mpesa\Payment\Mpesa')

{!! view_render_event('bagisto.shop.checkout.payment.mpesa.before') !!}

<div class="paypal-button-container">
    <div class="mpesa-form">
        <div id="mpesa-payment">
            <mpesa-payment></mpesa-payment>
        </div>
    </div>
</div>

{!! view_render_event('bagisto.shop.checkout.payment.mpesa.after') !!}

@push('scripts')
<script type="text/x-template" id="mpesa-payment-template">
    <div class="payment-method-container">
        <div class="payment-method-header">
            <span class="payment-method-title">{{ __('M-Pesa Payment') }}</span>
        </div>

        <div class="payment-method-body">
            <form method="POST" action="{{ route('mpesa.process') }}" @submit.prevent="placeOrder">
                @csrf
                <div class="control-group" :class="[errors.has('mpesa_phone') && submitted ? 'has-error' : '']">
                    <label for="mpesa_phone" class="required">{{ __('Phone Number') }}</label>

                    <input 
                        type="text" 
                        class="control"
                        id="mpesa_phone" 
                        name="mpesa_phone"
                        v-validate="'required|regex:^0[17][0-9]{8}$'"
                        v-model="mpesa_phone"
                        data-vv-as="&quot;{{ __('Phone Number') }}&quot;"
                        placeholder="07XXXXXXXX"
                    />
                    
                    <span class="control-error" v-show="errors.has('mpesa_phone') && submitted">
                        @{{ errors.first('mpesa_phone') }}
                    </span>
                </div>

                <div class="payment-details">
                    <div class="row">
                        <span class="col-6">{{ __('Amount to Pay:') }}</span>
                        <span class="col-6 text-right">KES {{ cart()->getCart()->grand_total }}</span>
                    </div>
                    <div class="row">
                        <span class="col-6">{{ __('Order Reference:') }}</span>
                        <span class="col-6 text-right">#{{ cart()->getCart()->id }}</span>
                    </div>
                </div>

                <div class="button-group">
                    <button type="submit" class="btn btn-lg btn-primary" :disabled="isLoading">
                        <i class="icon spinner" v-show="isLoading"></i>
                        <span v-if="!isLoading">{{ __('Pay with M-Pesa') }}</span>
                        <span v-else>{{ __('Processing...') }}</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</script>

<script type="text/javascript">
    (() => {
        Vue.component('mpesa-payment', {
            template: '#mpesa-payment-template',
            
            inject: ['$validator'],

            data: function () {
                return {
                    mpesa_phone: '',
                    isLoading: false,
                    submitted: false
                }
            },

            mounted() {
                // Try to get phone from billing address
                const cart = @json(cart()->getCart());
                if (cart && cart.billing_address && cart.billing_address.phone) {
                    this.mpesa_phone = cart.billing_address.phone;
                }
            },

            methods: {
                placeOrder(e) {
                    this.submitted = true;
                    this.$validator.validateAll().then(result => {
                        if (result) {
                            this.isLoading = true;
                            
                            let formData = new FormData();
                            formData.append('mpesa_phone', this.mpesa_phone);
                            formData.append('_token', '{{ csrf_token() }}');

                            fetch("{{ route('mpesa.process') }}", {
                                method: 'POST',
                                body: formData,
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => response.json())
                            .then(data => {
                                if (data.success) {
                                    window.location.href = data.redirect_url;
                                } else {
                                    this.isLoading = false;
                                    window.showAlert('alert-error', data.message);
                                }
                            })
                            .catch(error => {
                                this.isLoading = false;
                                window.showAlert('alert-error', '{{ __('Something went wrong!') }}');
                            });
                        }
                    });
                }
            }
        });
    })()
</script>

<style>
.payment-method-container {
    padding: 20px;
    background: #fff;
    border-radius: 3px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.payment-method-header {
    margin-bottom: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid #e8e8e8;
}

.payment-method-title {
    font-size: 18px;
    font-weight: 600;
    color: #242424;
}

.payment-method-body {
    padding: 10px 0;
}

.control-group {
    margin-bottom: 20px;
}

.control-group label {
    display: block;
    font-size: 14px;
    color: #242424;
    font-weight: 500;
    margin-bottom: 8px;
}

.control-group label.required::after {
    content: "*";
    color: #fc6868;
    margin-left: 3px;
}

.control-group .control {
    width: 100%;
    height: 36px;
    padding: 8px 12px;
    border: 1px solid #ccc;
    border-radius: 3px;
    font-size: 14px;
    transition: border-color 0.15s ease-in-out;
}

.control-group .control:focus {
    border-color: #0041ff;
    outline: none;
}

.control-group.has-error .control {
    border-color: #fc6868;
}

.control-error {
    color: #fc6868;
    margin-top: 5px;
    font-size: 12px;
}

.payment-details {
    margin: 20px 0;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 3px;
}

.payment-details .row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 14px;
    color: #242424;
}

.payment-details .row:last-child {
    margin-bottom: 0;
}

.button-group {
    margin-top: 20px;
    text-align: right;
}

.btn {
    display: inline-block;
    padding: 8px 16px;
    font-size: 14px;
    font-weight: 600;
    line-height: 1.5;
    text-align: center;
    white-space: nowrap;
    vertical-align: middle;
    cursor: pointer;
    border: 1px solid transparent;
    border-radius: 3px;
    transition: all 0.15s ease-in-out;
}

.btn-lg {
    padding: 12px 24px;
    font-size: 16px;
}

.btn-primary {
    color: #fff;
    background-color: #0041ff;
    border-color: #0041ff;
}

.btn-primary:hover:not(:disabled) {
    background-color: #0037d9;
    border-color: #0037d9;
}

.btn:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

.icon.spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    margin-right: 8px;
    border: 2px solid #ffffff;
    border-radius: 50%;
    border-top-color: transparent;
    animation: spin 0.6s linear infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

