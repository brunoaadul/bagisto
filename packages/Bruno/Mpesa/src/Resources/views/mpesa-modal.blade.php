<!-- M-Pesa Payment Modal -->
<div id="mpesa-payment-modal" class="mpesa-modal" style="display: none;">
    <div class="mpesa-modal-content">
        <span class="mpesa-modal-close">&times;</span>
        <div class="mpesa-modal-header">
            <h2>M-Pesa Payment</h2>
        </div>
        <div class="mpesa-modal-body">
            <form id="mpesa-payment-form" method="POST" action="{{ route('mpesa.process') }}">
                @csrf
                <div class="form-group">
                    <label for="mpesa_phone">Phone Number (e.g., 07XXXXXXXX)</label>
                    <input 
                        type="text" 
                        id="mpesa_phone" 
                        name="mpesa_phone" 
                        class="form-control" 
                        required 
                        placeholder="07XXXXXXXX"
                        value="{{ $cart->billing_address ? $cart->billing_address->phone : '' }}"
                    >
                    <div id="phone-error" class="error-message" style="display: none;">
                        Please enter a valid phone number
                    </div>
                </div>
                
                <div class="payment-details">
                    <div class="detail-row">
                        <span>Amount:</span>
                        <span>{{ core()->currency($cart->grand_total) }}</span>
                    </div>
                    <div class="detail-row">
                        <span>Order Reference:</span>
                        <span>#{{ $cart->id }}</span>
                    </div>
                </div>
                
                <div class="button-container">
                    <button type="button" id="mpesa-cancel-btn" class="btn-cancel">Cancel</button>
                    <button type="submit" id="mpesa-submit-btn" class="btn-submit">Pay Now</button>
                </div>
            </form>
            
            <div id="mpesa-processing" style="display: none;">
                <div class="processing-message">
                    <div class="spinner"></div>
                    <p>Processing your payment...</p>
                    <p class="small">Please check your phone for the M-Pesa prompt</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Modal Styles */
.mpesa-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
}

.mpesa-modal-content {
    background-color: #fff;
    border-radius: 8px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    position: relative;
}

.mpesa-modal-close {
    position: absolute;
    top: 15px;
    right: 20px;
    font-size: 24px;
    cursor: pointer;
    color: #666;
}

.mpesa-modal-header {
    padding: 20px;
    border-bottom: 1px solid #eee;
}

.mpesa-modal-header h2 {
    margin: 0;
    font-size: 20px;
    color: #333;
}

.mpesa-modal-body {
    padding: 20px;
}

/* Form Styles */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #333;
}

.form-control {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 4px;
    font-size: 16px;
}

.form-control:focus {
    border-color: #0041ff;
    outline: none;
    box-shadow: 0 0 0 2px rgba(0, 65, 255, 0.1);
}

.error-message {
    color: #e53e3e;
    font-size: 14px;
    margin-top: 5px;
}

/* Payment Details */
.payment-details {
    background-color: #f9fafb;
    border-radius: 4px;
    padding: 15px;
    margin-bottom: 20px;
}

.detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.detail-row:last-child {
    margin-bottom: 0;
}

/* Button Styles */
.button-container {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

.btn-cancel {
    padding: 10px 16px;
    background-color: #f3f4f6;
    color: #374151;
    border: none;
    border-radius: 4px;
    font-weight: 500;
    cursor: pointer;
}

.btn-submit {
    padding: 10px 16px;
    background-color: #0041ff;
    color: white;
    border: none;
    border-radius: 4px;
    font-weight: 500;
    cursor: pointer;
}

.btn-submit:hover {
    background-color: #0037d9;
}

/* Processing State */
.processing-message {
    text-align: center;
    padding: 20px 0;
}

.processing-message p {
    margin: 10px 0;
    font-size: 16px;
    color: #333;
}

.processing-message .small {
    font-size: 14px;
    color: #666;
}

.spinner {
    display: inline-block;
    width: 40px;
    height: 40px;
    border: 4px solid rgba(0, 65, 255, 0.1);
    border-radius: 50%;
    border-top-color: #0041ff;
    animation: spin 1s ease-in-out infinite;
    margin-bottom: 15px;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Get modal elements
    const modal = document.getElementById('mpesa-payment-modal');
    const closeBtn = document.querySelector('.mpesa-modal-close');
    const cancelBtn = document.getElementById('mpesa-cancel-btn');
    const form = document.getElementById('mpesa-payment-form');
    const phoneInput = document.getElementById('mpesa_phone');
    const phoneError = document.getElementById('phone-error');
    const submitBtn = document.getElementById('mpesa-submit-btn');
    const processingDiv = document.getElementById('mpesa-processing');
    
    // Close modal when clicking the X or Cancel button
    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    
    // Close modal when clicking outside the content
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            closeModal();
        }
    });
    
    // Handle form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate phone number
        const phone = phoneInput.value.trim();
        const phoneRegex = /^(0|254|\+254)[17][0-9]{8}$/;
        
        if (!phoneRegex.test(phone)) {
            phoneError.style.display = 'block';
            return;
        }
        
        phoneError.style.display = 'none';
        
        // Show processing state
        form.style.display = 'none';
        processingDiv.style.display = 'block';
        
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
                form.style.display = 'block';
                processingDiv.style.display = 'none';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
            form.style.display = 'block';
            processingDiv.style.display = 'none';
        });
    });
    
    // Function to close the modal
    function closeModal() {
        modal.style.display = 'none';
        form.style.display = 'block';
        processingDiv.style.display = 'none';
    }
    
    // Function to open the modal (will be called from outside)
    window.openMpesaModal = function() {
        modal.style.display = 'flex';
    };
});
</script>