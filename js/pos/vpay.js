/**
 * VPAY Payment System - Complete Frontend Implementation
 * Handles cash, M-Pesa (managed & recorded), and future payment methods
 */

// Global state
let currentOrderNo = null;
let currentOrderTotal = 0;
let currentIntentReference = null;
let currentPaymentMode = 'managed'; // managed or recorded
let paymentProcessing = false;

// DOM Elements
let paymentType, cashSection, mpesaManagedSection, mpesaRecordedSection;
let cashReceivedInput, changeDueInput, mpesaPhoneInput, mpesaCodeInput;
let confirmPaymentBtn, completePaymentBtn, cancelBtn;
let paymentStatusSection, paymentStatusAlert, paymentStatusText, paymentError;
let paymentSpinner;

document.addEventListener("DOMContentLoaded", () => {
    initializeElements();
    setupEventListeners();
    setupModalEvents();
});

/**
 * Initialize DOM elements
 */
function initializeElements() {
    // Payment method elements
    paymentType = document.getElementById('paymentType');
    cashSection = document.getElementById('cashSection');
    mpesaManagedSection = document.getElementById('mpesaManagedSection');
    mpesaRecordedSection = document.getElementById('mpesaRecordedSection');
    
    // Input fields
    cashReceivedInput = document.getElementById('cashReceived');
    changeDueInput = document.getElementById('changeDue');
    mpesaPhoneInput = document.getElementById('mpesaPhone');
    mpesaCodeInput = document.getElementById('mpesaCode');
    
    // Buttons
    confirmPaymentBtn = document.getElementById('confirmPayment');
    completePaymentBtn = document.getElementById('completePayment');
    cancelBtn = document.getElementById('cancelBtn');
    
    // Status elements
    paymentStatusSection = document.getElementById('paymentStatusSection');
    paymentStatusAlert = document.getElementById('paymentStatusAlert');
    paymentStatusText = document.getElementById('paymentStatusText');
    paymentError = document.getElementById('paymentError');
    paymentSpinner = document.getElementById('paymentSpinner');
}

/**
 * Set up event listeners
 */
function setupEventListeners() {
    // Payment type change
    paymentType.addEventListener('change', handlePaymentTypeChange);
    
    // Cash received input
    cashReceivedInput?.addEventListener('input', calculateChange);
    
    // M-Pesa phone input formatting
    mpesaPhoneInput?.addEventListener('input', formatPhoneNumber);
    
    // Confirm payment button
    if (confirmPaymentBtn && !confirmPaymentBtn.hasListener) {
        confirmPaymentBtn.hasListener = true;
        confirmPaymentBtn.addEventListener('click', handlePaymentConfirmation);
    }
    
    // Complete payment button (for async flows)
    completePaymentBtn?.addEventListener('click', handlePaymentCompletion);
    
    // Cancel button
    cancelBtn?.addEventListener('click', resetPaymentModal);
}

/**
 * Set up modal events
 */
function setupModalEvents() {
    const paymentModal = document.getElementById('paymentModal');
    if (paymentModal) {
        paymentModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const orderNo = button.getAttribute('data-order-no');
            const orderTotal = button.getAttribute('data-order-total');
            
            currentOrderNo = orderNo;
            currentOrderTotal = parseFloat(orderTotal);
            
            // Update UI
            document.getElementById('paymentAmountDisplay').textContent = `KES ${currentOrderTotal.toFixed(2)}`;
            document.getElementById('orderReferenceDisplay').textContent = `Order: #${orderNo}`;
            
            // Reset modal state
            resetPaymentModal();
            
            // Get tenant payment mode
            fetchTenantPaymentMode();
        });
        
        paymentModal.addEventListener('hidden.bs.modal', function() {
            // Clean up
            currentOrderNo = null;
            currentOrderTotal = 0;
            currentIntentReference = null;
            paymentProcessing = false;
        });
    }
}

/**
 * Handle payment type change
 */
function handlePaymentTypeChange() {
    const type = paymentType.value;
    
    // Hide all sections
    cashSection.style.display = 'none';
    mpesaManagedSection.style.display = 'none';
    mpesaRecordedSection.style.display = 'none';
    
    // Show relevant section
    if (type === 'cash') {
        cashSection.style.display = 'block';
        cashReceivedInput.focus();
    } else if (type === 'mpesa') {
        if (currentPaymentMode === 'managed') {
            mpesaManagedSection.style.display = 'block';
            mpesaPhoneInput.focus();
        } else {
            mpesaRecordedSection.style.display = 'block';
            mpesaCodeInput.focus();
        }
    }
    
    // Reset status
    hidePaymentStatus();
}

/**
 * Calculate change for cash payments
 */
function calculateChange() {
    if (!cashReceivedInput) return;
    
    const received = parseFloat(cashReceivedInput.value || 0);
    const change = received - currentOrderTotal;
    changeDueInput.value = change >= 0 ? change.toFixed(2) : '0.00';
    
    // Visual feedback
    if (received < currentOrderTotal) {
        cashReceivedInput.classList.add('is-invalid');
    } else {
        cashReceivedInput.classList.remove('is-invalid');
    }
}

/**
 * Format phone number for M-Pesa
 */
function formatPhoneNumber(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    // Limit to 9 digits (without 254)
    if (value.length > 9) {
        value = value.substring(0, 9);
    }
    
    // Format as 7XX XXX XXX
    if (value.length > 3) {
        value = value.substring(0, 3) + ' ' + value.substring(3);
    }
    if (value.length > 7) {
        value = value.substring(0, 7) + ' ' + value.substring(7);
    }
    
    e.target.value = value;
}

/**
 * Handle payment confirmation
 */
async function handlePaymentConfirmation() {
    if (paymentProcessing) return;
    
    const type = paymentType.value;
    if (!type) {
        showError('Please select a payment method.');
        return;
    }
    
    // Validate based on payment type
    if (type === 'cash') {
        const received = parseFloat(cashReceivedInput.value || 0);
        if (isNaN(received) || received < currentOrderTotal) {
            showError('Amount received must be at least equal to total.');
            return;
        }
    } else if (type === 'mpesa') {
        if (currentPaymentMode === 'managed') {
            const phone = mpesaPhoneInput.value.replace(/\s/g, '');
            if (!phone || phone.length !== 9 || !phone.startsWith('7')) {
                showError('Please enter a valid M-Pesa registered phone number (7XX XXX XXX).');
                return;
            }
        } else {
            const mpesaCode = mpesaCodeInput.value.trim();
            if (!mpesaCode || mpesaCode.length !== 10) {
                showError('Please enter a valid 10-digit M-Pesa transaction code.');
                return;
            }
        }
    }
    
    paymentProcessing = true;
    showProcessing('Creating payment...');
    
    try {
        // Create payment intent
        const intentResult = await createPaymentIntent(type);
        
        if (!intentResult.success) {
            throw new Error(intentResult.error || 'Failed to create payment intent');
        }
        
        currentIntentReference = intentResult.intent_reference;
        
        // Process based on payment type
        if (type === 'cash') {
            await processCashPayment(intentResult.intent_reference);
        } else if (type === 'mpesa') {
            if (currentPaymentMode === 'managed') {
                await processManagedMpesa(intentResult.intent_reference);
            } else {
                await processRecordedMpesa(intentResult.intent_reference);
            }
        }
        
    } catch (error) {
        console.error('Payment error:', error);
        showError(error.message || 'Payment failed. Please try again.');
        paymentProcessing = false;
        hideProcessing();
    }
}

/**
 * Create payment intent
 */
async function createPaymentIntent(paymentMethod) {
    showProcessing('Creating payment intent...');
    
    try {
        const response = await fetch('api/vpay/create-intent.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                order_no: currentOrderNo,
                amount: currentOrderTotal,
                payment_method: paymentMethod
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Failed to create payment intent');
        }
        
        return data;
        
    } catch (error) {
        console.error('Create intent error:', error);
        throw error;
    }
}

/**
 * Process cash payment
 */
async function processCashPayment(intentReference) {
    showProcessing('Processing cash payment...');
    
    try {
        const cashReceived = parseFloat(cashReceivedInput.value);
        
        const response = await fetch('api/vpay/process-cash.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                intent_reference: intentReference,
                cash_received: cashReceived
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Cash payment failed');
        }
        
        // Show success and receipt
        showSuccess('Cash payment successful!');
        setTimeout(() => {
            showReceiptModal(data.receipt_url);
            resetPaymentModal();
        }, 1500);
        
    } catch (error) {
        console.error('Cash payment error:', error);
        throw error;
    }
}

/**
 * Process managed M-Pesa payment (STK Push)
 */
async function processManagedMpesa(intentReference) {
    showProcessing('Initiating M-Pesa STK Push...');
    
    try {
        const phone = mpesaPhoneInput.value.replace(/\s/g, '');
        
        const response = await fetch('api/vpay/initiate-mpesa.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                intent_reference: intentReference,
                phone_number: phone
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Failed to initiate M-Pesa payment');
        }
        
        // Update UI for polling
        showProcessing('Waiting for customer to complete payment on their phone...');
        
        // Start polling for payment status
        startPaymentPolling(intentReference, data.checkout_request_id);
        
    } catch (error) {
        console.error('M-Pesa initiation error:', error);
        throw error;
    }
}

/**
 * Process recorded M-Pesa payment (enterprise mode)
 */
async function processRecordedMpesa(intentReference) {
    showProcessing('Recording external payment...');
    
    try {
        const mpesaCode = mpesaCodeInput.value.trim();
        
        const response = await fetch('api/vpay/record-external.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                intent_reference: intentReference,
                mpesa_code: mpesaCode
            })
        });
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || 'Failed to record external payment');
        }
        
        // Show success and receipt
        showSuccess('Payment recorded successfully!');
        setTimeout(() => {
            showReceiptModal(data.receipt_url);
            resetPaymentModal();
        }, 1500);
        
    } catch (error) {
        console.error('Recorded payment error:', error);
        throw error;
    }
}

/**
 * Start polling for payment status
 */
function startPaymentPolling(intentReference, checkoutRequestId) {
    let attempts = 0;
    const maxAttempts = 60; // 2 minutes at 2-second intervals
    const pollInterval = 2000; // 2 seconds
    
    const poll = async () => {
        if (attempts >= maxAttempts) {
            showError('Payment timeout. Please check if the customer completed the payment.');
            paymentProcessing = false;
            return;
        }
        
        attempts++;
        
        try {
            const response = await fetch(`api/vpay/check-status.php?intent_ref=${intentReference}`);
            const data = await response.json();
            
            console.log(`Poll attempt ${attempts}:`, data);
            
            if (data.status === 'completed') {
                // Payment successful
                showSuccess('M-Pesa payment completed!');
                setTimeout(() => {
                    showReceiptModal(data.receipt_url);
                    resetPaymentModal();
                }, 1500);
                
                // Also trigger manual verification if needed
                verifyDarajaTransaction(checkoutRequestId);
                
            } else if (data.status === 'failed') {
                showError(data.error || 'Payment failed. Please try again.');
                paymentProcessing = false;
                
            } else if (data.status === 'processing') {
                // Still processing, continue polling
                showProcessing(`Waiting for payment... (${attempts}/${maxAttempts})`);
                setTimeout(poll, pollInterval);
                
            } else {
                // Unknown status, continue polling
                setTimeout(poll, pollInterval);
            }
            
        } catch (error) {
            console.error('Polling error:', error);
            // Continue polling on network errors
            setTimeout(poll, pollInterval);
        }
    };
    
    // Start polling
    poll();
}

/**
 * Verify Daraja transaction (fallback)
 */
async function verifyDarajaTransaction(checkoutRequestId) {
    try {
        const response = await fetch('api/vpay/verify-transaction.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                checkout_request_id: checkoutRequestId
            })
        });
        
        const data = await response.json();
        console.log('Verification result:', data);
        
    } catch (error) {
        console.error('Verification error:', error);
    }
}

/**
 * Handle payment completion (for async flows)
 */
async function handlePaymentCompletion() {
    try {
        showProcessing('Completing payment...');
        
        const response = await fetch('api/vpay/complete-payment.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                intent_reference: currentIntentReference
            })
        });
        
        const data = await response.json();
        
        if (data.success) {
            showSuccess('Payment completed!');
            setTimeout(() => {
                showReceiptModal(data.receipt_url);
                resetPaymentModal();
            }, 1500);
        } else {
            showError(data.error || 'Failed to complete payment');
        }
        
    } catch (error) {
        console.error('Completion error:', error);
        showError('Failed to complete payment');
    }
}

/**
 * Fetch tenant payment mode
 */
async function fetchTenantPaymentMode() {
    try {
        const response = await fetch('api/vpay/get-tenant-mode.php');
        const data = await response.json();
        
        if (data.mode) {
            currentPaymentMode = data.mode;
            updatePaymentModeUI(data.mode);
        }
        
    } catch (error) {
        console.error('Failed to fetch tenant mode:', error);
        // Default to managed mode
        currentPaymentMode = 'managed';
    }
}

/**
 * Update UI based on payment mode
 */
function updatePaymentModeUI(mode) {
    // Update payment type options if needed
    const mpesaOption = paymentType.querySelector('option[value="mpesa"]');
    
    if (mpesaOption) {
        if (mode === 'managed') {
            mpesaOption.textContent = 'M-Pesa (VPAY Managed)';
        } else {
            mpesaOption.textContent = 'M-Pesa (Enterprise Recorded)';
        }
    }
    
    // Update modal subtitle if exists
    const modeIndicator = document.getElementById('modeIndicator');
    if (!modeIndicator) {
        // Create indicator if it doesn't exist
        const amountDisplay = document.querySelector('.text-center.mb-4');
        if (amountDisplay) {
            const indicator = document.createElement('small');
            indicator.id = 'modeIndicator';
            indicator.className = 'badge bg-info mt-1';
            indicator.textContent = mode === 'managed' ? 'VPAY Managed' : 'Enterprise Recorded';
            amountDisplay.appendChild(indicator);
        }
    } else {
        modeIndicator.textContent = mode === 'managed' ? 'VPAY Managed' : 'Enterprise Recorded';
        modeIndicator.className = `badge ${mode === 'managed' ? 'bg-info' : 'bg-warning'} mt-1`;
    }
}

/**
 * Show receipt modal
 */
function showReceiptModal(receiptUrl) {
    const iframe = document.getElementById('receiptFrame');
    iframe.src = receiptUrl;
    
    const receiptModal = new bootstrap.Modal(document.getElementById('receiptModal'));
    receiptModal.show();
    
    // Auto-print when loaded
    iframe.onload = () => {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (e) {
            console.warn('Print failed:', e);
        }
    };
    
    // Handle modal close
    const modalEl = document.getElementById('receiptModal');
    modalEl.addEventListener('hidden.bs.modal', () => {
        // Close payment modal and refresh
        const paymentModalEl = document.getElementById('paymentModal');
        if (paymentModalEl) {
            const paymentModal = bootstrap.Modal.getInstance(paymentModalEl);
            if (paymentModal) {
                paymentModal.hide();
            }
        }
        
        // Refresh page to update UI
        setTimeout(() => {
            window.location.reload();
        }, 500);
        
    }, { once: true });
}

/**
 * Show processing state
 */
function showProcessing(message) {
    paymentStatusSection.style.display = 'block';
    paymentStatusAlert.className = 'alert alert-info';
    paymentStatusText.textContent = message;
    paymentSpinner.style.display = 'inline-block';
    paymentError.style.display = 'none';
    
    // Disable inputs
    paymentType.disabled = true;
    cashReceivedInput.disabled = true;
    mpesaPhoneInput.disabled = true;
    mpesaCodeInput.disabled = true;
    confirmPaymentBtn.disabled = true;
}

/**
 * Hide processing state
 */
function hideProcessing() {
    paymentSpinner.style.display = 'none';
    
    // Re-enable inputs
    paymentType.disabled = false;
    cashReceivedInput.disabled = false;
    mpesaPhoneInput.disabled = false;
    mpesaCodeInput.disabled = false;
    confirmPaymentBtn.disabled = false;
}

/**
 * Show success state
 */
function showSuccess(message) {
    paymentStatusAlert.className = 'alert alert-success';
    paymentStatusText.textContent = message;
    paymentSpinner.style.display = 'none';
    paymentError.style.display = 'none';
    
    // Show complete button
    confirmPaymentBtn.style.display = 'none';
    completePaymentBtn.style.display = 'inline-block';
}

/**
 * Show error state
 */
function showError(message) {
    paymentStatusSection.style.display = 'block';
    paymentStatusAlert.className = 'alert alert-danger';
    paymentStatusText.textContent = 'Payment Failed';
    paymentSpinner.style.display = 'none';
    
    // Show detailed error
    paymentError.style.display = 'block';
    paymentError.textContent = message;
    
    // Re-enable inputs
    hideProcessing();
    paymentProcessing = false;
}

/**
 * Hide payment status
 */
function hidePaymentStatus() {
    paymentStatusSection.style.display = 'none';
    confirmPaymentBtn.style.display = 'inline-block';
    completePaymentBtn.style.display = 'none';
    
    // Reset buttons
    confirmPaymentBtn.disabled = false;
    completePaymentBtn.disabled = false;
}

/**
 * Reset payment modal to initial state
 */
function resetPaymentModal() {
    // Reset inputs
    paymentType.value = '';
    cashReceivedInput.value = '';
    changeDueInput.value = '0.00';
    mpesaPhoneInput.value = '';
    mpesaCodeInput.value = '';
    
    // Reset validation
    cashReceivedInput.classList.remove('is-invalid');
    mpesaPhoneInput.classList.remove('is-invalid');
    mpesaCodeInput.classList.remove('is-invalid');
    
    // Hide all sections
    cashSection.style.display = 'none';
    mpesaManagedSection.style.display = 'none';
    mpesaRecordedSection.style.display = 'none';
    
    // Reset status
    hidePaymentStatus();
    paymentProcessing = false;
    
    // Reset buttons
    confirmPaymentBtn.innerHTML = '<i class="bi bi-check-circle"></i> Confirm Payment';
    confirmPaymentBtn.disabled = false;
}

/**
 * Utility: Generate unique reference
 */
function generateReference(prefix = 'INT') {
    return `${prefix}_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
}

/**
 * Utility: Format currency
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-KE', {
        style: 'currency',
        currency: 'KES',
        minimumFractionDigits: 2
    }).format(amount);
}

/**
 * Utility: Debounce function
 */
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

/**
 * Utility: Validate phone number
 */
function isValidPhoneNumber(phone) {
    const cleaned = phone.replace(/\D/g, '');
    return cleaned.length === 9 && /^7/.test(cleaned);
}

/**
 * Utility: Validate M-Pesa code
 */
function isValidMpesaCode(code) {
    return /^[A-Z0-9]{10}$/.test(code);
}

// Export for testing (if using modules)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        initializeElements,
        handlePaymentConfirmation,
        calculateChange,
        formatPhoneNumber,
        isValidPhoneNumber,
        isValidMpesaCode,
        formatCurrency
    };
}