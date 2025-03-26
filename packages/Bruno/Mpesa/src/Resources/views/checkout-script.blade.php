@once
@push('scripts')
<script type="text/javascript">
    (() => {
        // Wait for DOM and Vue to be fully loaded
        document.addEventListener('DOMContentLoaded', function() {
            // Check if payment methods component is defined
            if (typeof app.components['v-payment-methods'] !== 'undefined') {
                // Keep a reference to the original component
                const originalComponent = app.components['v-payment-methods'];
                
                // Override the payment methods component
                app.component('v-payment-methods', {
                    template: originalComponent.template,
                    props: originalComponent.props,
                    emits: originalComponent.emits,
                    
                    data() {
                        return {
                            selectedMethod: null,
                            mpesaFormVisible: false
                        };
                    },
                    
                    methods: {
                        store(selectedMethod) {
                            this.selectedMethod = selectedMethod;
                            
                            // Check if Mpesa is selected
                            if (selectedMethod && selectedMethod.method === 'mpesa') {
                                // Show Mpesa form
                                this.mpesaFormVisible = true;
                                
                                // Prevent immediate processing to allow phone input
                                this.showMpesaForm();
                                return;
                            } else {
                                this.mpesaFormVisible = false;
                            }
                            
                            // For other payment methods, proceed normally
                            this.$emit('processing', 'review');
                            
                            this.$axios.post("{{ route('shop.checkout.onepage.payment_methods.store') }}", {
                                    payment: selectedMethod
                                })
                                .then(response => {
                                    this.$emit('processed', response.data.cart);
                                    
                                    // Used in mobile view. 
                                    if (window.innerWidth <= 768) {
                                        window.scrollTo({
                                            top: document.body.scrollHeight,
                                            behavior: 'smooth'
                                        });
                                    }
                                })
                                .catch(error => {
                                    this.$emit('processing', 'payment');
                                    
                                    if (error.response.data.redirect_url) {
                                        window.location.href = error.response.data.redirect_url;
                                    }
                                });
                        },
                        
                        showMpesaForm() {
                            // Display Mpesa form modal
                            this.$nextTick(() => {
                                const paymentMethodsContainer = document.querySelector('.payment-methods');
                                if (paymentMethodsContainer) {
                                    // Look for an existing Mpesa form container
                                    let mpesaContainer = document.querySelector('.mpesa-overlay');
                                    
                                    if (!mpesaContainer) {
                                        // Create Mpesa form container if it doesn't exist
                                        mpesaContainer = document.createElement('div');
                                        mpesaContainer.className = 'mpesa-overlay';
                                        
                                        // Load Mpesa form into the container
                                        mpesaContainer.innerHTML = `
                                            <div class="mpesa-modal">
                                                <div class="mpesa-modal-header">
                                                    <h3>M-Pesa Payment</h3>
                                                    <button class="close-mpesa-modal">&times;</button>
                                                </div>
                                                <div class="mpesa-modal-body">
                                                    <form method="POST" action="{{ route('mpesa.process') }}" id="mpesa-payment-form">
                                                        @csrf
                                                        <div class="control-group">
                                                            <label for="mpesa_phone" class="required">Phone Number</label>
                                                            <input
                                                                type="text"
                                                                class="control"
                                                                id="mpesa_phone"
                                                                name="mpesa_phone"
                                                                placeholder="07XXXXXXXX"
                                                                required
                                                            />
                                                            <span class="control-error" id="phone-error" style="display: none;">
                                                                Please enter a valid phone number
                                                            </span>
                                                        </div>
                                                        <div class="payment-details">
                                                            <div class="row">
                                                                <span class="col-6">Amount to Pay:</span>
                                                                <span class="col-6 text-right">{{ core()->currency(cart()->getCart()->grand_total) }}</span>
                                                            </div>
                                                            <div class="row">
                                                                <span class="col-6">Order Reference:</span>
                                                                <span class="col-6 text-right">#{{ cart()->getCart()->id }}</span>
                                                            </div>
                                                        </div>
                                                        <div class="button-group">
                                                            <button type="submit" class="btn btn-lg btn-primary" id="mpesa-submit-btn">
                                                                <span>Pay with M-Pesa</span>
                                                            </button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        `;
                                        
                                        // Append to body
                                        document.body.appendChild(mpesaContainer);
                                        
                                        // Add event listener to close button
                                        const closeButton = mpesaContainer.querySelector('.close-mpesa-modal');
                                        if (closeButton) {
                                            closeButton.addEventListener('click', () => {
                                                mpesaContainer.style.display = 'none';
                                            });
                                        }
                                        
                                        // Add event listener to form submission
                                        const form = mpesaContainer.querySelector('#mpesa-payment-form');
                                        const phoneInput = mpesaContainer.querySelector('#mpesa_phone');
                                        const phoneError = mpesaContainer.querySelector('#phone-error');
                                        const submitBtn = mpesaContainer.querySelector('#mpesa-submit-btn');
                                        
                                        // Try to get phone from billing address
                                        @if(cart()->getCart() && cart()->getCart()->billing_address && cart()->getCart()->billing_address->phone)
                                            phoneInput.value = '{{ cart()->getCart()->billing_address->phone }}';
                                        @endif
                                        
                                        form.addEventListener('submit', function(e) {
                                            e.preventDefault();
                                            
                                            // Validate phone number
                                            const phone = phoneInput.value.trim();
                                            const phoneRegex = /^(0|254|\+254)[17][0-9]{8}$/;
                                            
                                            if (!phoneRegex.test(phone)) {
                                                phoneError.style.display = 'block';
                                                return false;
                                            }
                                            
                                            phoneError.style.display = 'none';
                                            submitBtn.disabled = true;
                                            submitBtn.innerHTML = '<i class="icon spinner"></i> <span>Processing...</span>';
                                            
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
                                                    submitBtn.innerHTML = '<span>Pay with M-Pesa</span>';
                                                }
                                            })
                                            .catch(error => {
                                                console.error('Error:', error);
                                                alert('An error occurred. Please try again.');
                                                submitBtn.disabled = false;
                                                submitBtn.innerHTML = '<span>Pay with M-Pesa</span>';
                                            });
                                        });
                                    }
                                    
                                    // Show the container
                                    mpesaContainer.style.display = 'flex';
                                }
                            });
                        }
                    }
                });
            }
        });
    })();
</script>

<style>
.mpesa-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.mpesa-modal {
    background: white;
    border-radius: 5px;
    width: 90%;
    max-width: 500px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
}

.mpesa-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 15px 20px;
    border-bottom: 1px solid #eee;
}

.mpesa-modal-header h3 {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
}

.close-mpesa-modal {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.mpesa-modal-body {
    padding: 20px;
}

.mpesa-overlay.active {
    display: flex;
}

/* Form Styles */
.control-group {
    margin-bottom: 20px;
}

.control-group label {
    display: block;
    font-size: 14px;
    color: #333;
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
    height: 38px;
    padding: 8px 12px;
    border: 1px solid #ccc;
    border-radius: 4px;
    font-size: 14px;
    transition: all 0.2s ease;
}

.control-group .control:focus {
    border-color: #4d90fe;
    box-shadow: 0 0 0 2px rgba(77, 144, 254, 0.15);
    outline: none;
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
    border-radius: 4px;
    border-left: 3px solid #4d90fe;
}

.payment-details .row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 14px;
    color: #333;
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
    border-radius: 4px;
    transition: all 0.15s ease-in-out;
}

.btn-lg {
    padding: 10px 20px;
    font-size: 16px;
}

.btn-primary {
    color: #fff;
    background-color: #4d90fe;
    border-color: #4d90fe;
}

.btn-primary:hover:not(:disabled) {
    background-color: #3a7cf8;
    border-color: #3a7cf8;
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
@endpush
@endonce