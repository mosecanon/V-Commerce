let order = {}; // order items

// ===========================
// SIMPLE TOAST FUNCTION
// ===========================
function showToast(message, type = "info") {
	const existing = document.getElementById("toast-msg");
	if (existing) existing.remove();

	const toast = document.createElement("div");
	toast.id = "toast-msg";
	toast.textContent = message;

	let bgColor = "#333";
	if (type === "success") bgColor = "#28a745";
	else if (type === "error") bgColor = "#dc3545";
	else if (type === "warning") bgColor = "#ffc107";

	Object.assign(toast.style, {
		position: "fixed",
		bottom: "20px",
		right: "20px",
		background: bgColor,
		color: "#fff",
		padding: "10px 18px",
		borderRadius: "8px",
		fontSize: "14px",
		boxShadow: "0 4px 10px rgba(0,0,0,0.2)",
		zIndex: 9999,
		transition: "opacity 0.4s ease",
		opacity: "0.95",
	});

	document.body.appendChild(toast);
	setTimeout(() => toast.style.opacity = "0", 2200);
	setTimeout(() => toast.remove(), 2600);
}

document.addEventListener("DOMContentLoaded", () => {
	const searchInput = document.querySelector('.search-pos input');
	const tabs = document.querySelectorAll('.tabs li a');
	const productsContainer = document.querySelector('.tab_content.active .row');
	const subTotalElem = document.getElementById('subTotal');
	const totalPayableElem = document.getElementById('totalPayable');
	const taxElem = document.getElementById('taxAmount');
	const clearOrderBtn = document.getElementById('clearOrder');

	let currentCategory = 'all';
	let productCache = {};
	let taxRate = 0;

	fetchProducts(currentCategory);

	// ===========================
	// CATEGORY FILTERING
	// ===========================
	tabs.forEach(tab => {
		tab.addEventListener('click', () => {
			currentCategory = tab.dataset.id;
			tabs.forEach(t => t.closest('li').classList.remove('active'));
			tab.closest('li').classList.add('active');
			fetchProducts(currentCategory, searchInput.value.trim());
		});
	});

	// ===========================
	// PRODUCT SEARCH
	// ===========================
	let barcodeBuffer = '';
	let barcodeTimeout;

	searchInput.addEventListener('input', () => {
		fetchProducts(currentCategory, searchInput.value.trim());
	});

	document.addEventListener('keydown', (e) => {
		if (e.key === 'Enter' && barcodeBuffer.length > 3) {
			fetchProducts('all', barcodeBuffer);
			barcodeBuffer = '';
		} else if (e.key.length === 1) {
			barcodeBuffer += e.key;
			clearTimeout(barcodeTimeout);
			barcodeTimeout = setTimeout(() => barcodeBuffer = '', 300);
		}
	});

	function fetchProducts(category = 'all', search = '') {
		const cacheKey = `${category}_${search.toLowerCase()}`;
		if (productCache[cacheKey]) {
			renderProducts(productCache[cacheKey]);
			return;
		}

		fetch(`api/product_stocks/fetch.php?category_id=${category}&search=${encodeURIComponent(search)}`)
			.then(res => res.json())
			.then(data => {
				if (data.status === 'success') {
					productCache[cacheKey] = data.data;
					renderProducts(data.data);
				} else {
					productsContainer.innerHTML = `<p class="text-danger">Error loading products</p>`;
				}
			})
			.catch(() => {
				productsContainer.innerHTML = `<p class="text-danger">Connection error</p>`;
			});
	}

	function renderProducts(products) {
		if (products.length === 0) {
			productsContainer.innerHTML = `<p class="fw-bold text-muted">No products found</p>`;
			return;
		}

		productsContainer.innerHTML = products.map(p => {
			const outOfStock = parseInt(p.current_stock) <= 0;
			const stockBadge = outOfStock
				? `<span class="badge bg-danger position-absolute top-0 end-0 m-2">Out of Stock</span>`
				: '';

			return `
				<div class="col-sm-6 col-md-6 col-lg-6 col-xl-4 col-xxl-3">
					<div class="product-info card mb-0 position-relative ${outOfStock ? 'opacity-75' : ''}" 
						data-id="${p.id}" data-name="${p.name}" data-price="${p.price}" data-stock="${p.current_stock}">
						${stockBadge}
						${p.images && p.images.trim() !== ""
							? `<a href="javascript:void(0);" class="pro-img d-block">
								<img src="${p.images.split(',')[0]}" alt="${p.name}" class="img-fluid rounded-top">
							   </a>`
							: `<div class="pro-img d-flex align-items-center justify-content-center bg-light rounded-top" 
								style="height: 150px;">
								<i class="fa fa-box-open text-muted fs-1"></i>
							   </div>`}
						<div class="p-3">
							<h6 class="cat-name mb-1 text-muted small">
								<a href="#" class="text-decoration-none">${p.category_name || 'Uncategorized'}</a>
							</h6>
							<h6 class="product-name mb-2">
								<a href="#" class="text-dark fw-semibold text-decoration-none">${p.name}</a>
							</h6>
							<div class="d-flex align-items-center justify-content-between">
								<p class="text-gray-9 mb-0 fw-semibold">${window.VCOMMERCE_SYMBOL || 'KES'} ${parseFloat(p.price).toFixed(2)}</p>
							</div>
						</div>
					</div>
				</div>`;
		}).join('');

		// Preload the warning sound
        const warningSound = new Audio('assets/sounds/warning.mp3'); // 👈 path to your warning sound
        warningSound.volume = 0.8; // optional

        document.querySelectorAll('.product-info').forEach(card => {
            card.addEventListener('click', () => {
                const id = card.dataset.id;
                const name = card.dataset.name;
                const price = parseFloat(card.dataset.price);
                const stock = parseInt(card.dataset.stock);

                if (stock <= 0) {
                    showToast(`${name} is out of stock!`, 'error');
                    warningSound.currentTime = 0; // restart sound if already playing
                    warningSound.play().catch(() => {}); // avoid console errors
                    return;
                }

                if (price <= 0) {
                    showToast(`${name} price is zero, please update!`, 'error');
                    warningSound.currentTime = 0;
                    warningSound.play().catch(() => {});
                    return;
                }

                addToOrder(id, name, price, stock);
            });
        });

	}

	function addToOrder(id, name, price, stock) {
		if (!order[id]) {
			order[id] = { name, price, qty: 1, stock: stock };
		} else {
			if (order[id].qty < stock) {
				order[id].qty++;
			} else {
				showToast(`Only ${stock} units available for ${name}.`, "warning");
			}
		}
		renderOrder();
		validateOrderStock();
	}

	function removeFromOrder(id) {
		delete order[id];
		renderOrder();
	}

	function renderOrder() {
		const tbody = document.getElementById('orderItems');
		const emptyRow = document.getElementById('emptyOrderRow');
		if (!tbody) return;

		tbody.innerHTML = '';
		const items = Object.entries(order);

		if (items.length === 0) {
			if (emptyRow) emptyRow.style.display = '';
			updateTotals(0);
			return;
		} else {
			if (emptyRow) emptyRow.style.display = 'none';
		}

		let subTotal = 0;

		items.forEach(([id, item]) => {
			const total = item.qty * item.price;
			subTotal += total;
			tbody.innerHTML += `
				<tr>
					<td>${item.name}</td>
					<td class="text-center">
						<div class="qty-item d-inline-flex align-items-center">
							<a href="#" class="dec" data-id="${id}"><i class="ti ti-minus"></i></a>
							<input type="number" min="1" max="${item.stock || 999}"
								class="form-control text-center mx-1 qty-input"
								value="${item.qty}" data-id="${id}">
							<a href="#" class="inc" data-id="${id}"><i class="ti ti-plus"></i></a>
						</div>
					</td>
					<td class="text-end">${window.VCOMMERCE_SYMBOL || 'KES'} ${total.toFixed(2)}</td>
					<td class="text-end">${window.VCOMMERCE_SYMBOL || 'KES'} ${(item.qty * item.price).toFixed(2)}
						<a href="#" class="text-danger ms-2 remove-item" data-id="${id}" title="Remove Item">
							<i class="ti ti-trash"></i>
						</a>
					</td>
					
				</tr>`;
		});

		updateTotals(subTotal);
	}

	function updateTotals(subTotal) {
		const tax = subTotal * taxRate;
		const total = subTotal + tax;
		const sym = window.VCOMMERCE_SYMBOL || window.VCOMMERCE_CURRENCY || 'KES';
		const format = (num) => num.toLocaleString(undefined, {
			minimumFractionDigits: 2,
			maximumFractionDigits: 2
		});
		subTotalElem.textContent = `${sym} ${format(subTotal)}`;
		taxElem.textContent = `${sym} ${format(tax)}`;
		totalPayableElem.textContent = `${sym} ${format(total)}`;
	}

	function validateOrderStock() {
		const completeBtn = document.getElementById('completeSaleNew');
		if (!completeBtn) return;

		let stockOk = true;
		Object.values(order).forEach(item => {
			if (item.qty > item.stock) stockOk = false;
		});

		completeBtn.disabled = !stockOk || Object.keys(order).length === 0;
		completeBtn.style.opacity = completeBtn.disabled ? "0.6" : "1";
		completeBtn.style.cursor = completeBtn.disabled ? "not-allowed" : "pointer";
	}

	if (!window._posListenerAdded) {
		document.addEventListener("click", handleClicks);
		window._posListenerAdded = true;
	}

	function handleClicks(e) {
		if (e.target.closest('.inc')) {
			e.preventDefault();
			const id = e.target.closest('.inc').dataset.id;
			adjustQuantity(id, order[id].qty + 1);
		}
		if (e.target.closest('.dec')) {
			e.preventDefault();
			const id = e.target.closest('.dec').dataset.id;
			adjustQuantity(id, order[id].qty - 1);
		}
		if (e.target.closest('.remove-item')) {
			e.preventDefault();
			const id = e.target.closest('.remove-item').dataset.id;
			removeFromOrder(id);
			validateOrderStock();
		}
	}

	clearOrderBtn.addEventListener('click', () => {
		if (confirm("Clear entire order list?")) {
			order = {};
			renderOrder();
		}
	});

	// ===========================
	// COMPLETE SALE HANDLER
	// ===========================
	let saleListenerAttached = false;

	document.addEventListener('DOMContentLoaded', () => {
		const completeBtn = document.getElementById('completeSaleNew');

		// 🧠 Attach only once, no matter how many times DOM reloads
		if (completeBtn && !saleListenerAttached) {
			console.log('[INIT] Binding completeSale listener...');
			completeBtn.addEventListener('click', completeSale);
			saleListenerAttached = true;
		} else {
			console.log('[SKIP] completeSale listener already attached.');
		}
	});

	function completeSale(e) {
		e.preventDefault();
		if (!order || Object.keys(order).length === 0) {
			alert('No items in the order.');
			return;
		}

		let subTotal = 0;
		Object.values(order).forEach(item => subTotal += item.qty * item.price);
		const tax = subTotal * taxRate;
		const total = subTotal + tax;

		const orderData = {
			subtotal: subTotal,
			tax,
			total,
			items: Object.entries(order).map(([id, i]) => ({
				product_id: id,
				quantity: i.qty,
				price: i.price,
				total: i.qty * i.price
			}))
		};

		console.log("🟢 Sending orderData:", orderData);
		

		fetch('api/orders/create.php', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify(orderData)
		})
			.then(res => res.json())
			.then(data => {
				console.log("Response:", data);
				if (data.status === 'success') {
					currentOrderNo = data.order_no;
					currentOrderTotal = data.total;

					const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
					document.getElementById('paymentAmountDisplay').innerText =
						`${window.VCOMMERCE_SYMBOL || 'KES'} ${currentOrderTotal.toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
					modal.show();
				} else {
					alert('⚠️ Error: ' + data.message);
				}
			})
			.catch(err => {
				console.error('Sale Error:', err);
				alert('❌ Failed to complete sale. Check your connection.');
			});
			
	}
});

let currentOrderNo = null;
let currentOrderTotal = 0;
let currentPaymentIntent = null;

document.addEventListener("DOMContentLoaded", () => {
    initializePaymentModal();
});

function initializePaymentModal() {
    const paymentMethod = document.getElementById('paymentMethod');
    const cashSection = document.getElementById('cashSection');
    const mpesaStkSection = document.getElementById('mpesaStkSection');
    const mpesaManualSection = document.getElementById('mpesaManualSection');
    const cashReceived = document.getElementById('cashReceived');
    const changeDue = document.getElementById('changeDue');
    const processPaymentBtn = document.getElementById('processPayment');
    
    // Show/hide sections based on payment method
    paymentMethod.addEventListener('change', function() {
        const method = this.value;
        
        // Hide all sections
        [cashSection, mpesaStkSection, mpesaManualSection].forEach(section => {
            section.style.display = 'none';
        });
        
        // Show selected section
        if (method === 'cash') {
            cashSection.style.display = 'block';
            cashReceived.focus();
        } else if (method === 'mpesa_stk') {
            mpesaStkSection.style.display = 'block';
            document.getElementById('mpesaPhone').focus();
        } else if (method === 'mpesa_manual') {
            mpesaManualSection.style.display = 'block';
            document.getElementById('mpesaCode').focus();
        }
        
        // Clear status
        document.getElementById('paymentStatus').style.display = 'none';
    });
    
    // Calculate change for cash
    cashReceived?.addEventListener('input', function() {
        const received = parseFloat(this.value) || 0;
        const change = received - currentOrderTotal;
        changeDue.value = change >= 0 ? change.toFixed(2) : '0.00';
    });
    
    // Process payment button
    processPaymentBtn?.addEventListener('click', async function() {
        const method = paymentMethod.value;
        
        if (!method) {
            showPaymentStatus('Please select a payment method', 'danger');
            return;
        }
        
        // Disable button and show loading
        this.disabled = true;
        const originalText = this.innerHTML;
        this.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
        
        try {
            if (method === 'cash') {
                await processCashPayment();
            } else if (method === 'mpesa_stk') {
                await processMpesaStkPayment();
            } else if (method === 'mpesa_manual') {
                await processMpesaManualPayment();
            }
        } catch (error) {
            console.error('Payment error:', error);
            showPaymentStatus('Payment failed: ' + error.message, 'danger');
        } finally {
            // Restore button
            this.disabled = false;
            this.innerHTML = originalText;
        }
    });
}

// Open payment modal
function openPaymentModal(orderNo, total) {
    currentOrderNo = orderNo;
    currentOrderTotal = total;
    
    // Update display
    document.getElementById('paymentAmountDisplay').textContent = `${window.VCOMMERCE_SYMBOL || 'KES'} ${total.toFixed(2)}`;
    document.getElementById('orderReferenceDisplay').textContent = `Order: #${orderNo}`;
    
    // Reset form
    document.getElementById('paymentMethod').value = '';
    document.getElementById('cashSection').style.display = 'none';
    document.getElementById('mpesaStkSection').style.display = 'none';
    document.getElementById('mpesaManualSection').style.display = 'none';
    document.getElementById('cashReceived').value = '';
    document.getElementById('changeDue').value = '0.00';
    document.getElementById('mpesaPhone').value = '';
    document.getElementById('mpesaCode').value = '';
    document.getElementById('customerName').value = '';
    document.getElementById('paymentStatus').style.display = 'none';
    
    // Show modal
    const modal = new bootstrap.Modal(document.getElementById('paymentModal'));
    modal.show();
}

// Process cash payment
async function processCashPayment() {
    const cashReceived = parseFloat(document.getElementById('cashReceived').value);
    
    if (!cashReceived || cashReceived < currentOrderTotal) {
        throw new Error('Amount received must be at least equal to order total');
    }
    
    showPaymentStatus('Processing cash payment...', 'info');
    
    const response = await fetch('api/payments/process-cash.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            order_no: currentOrderNo,
            amount: currentOrderTotal,
            cash_received: cashReceived,
            change_due: cashReceived - currentOrderTotal
        })
    });
    
    const data = await response.json();
    
    if (data.success) {
        showPaymentStatus('Cash payment successful!', 'success');
        setTimeout(() => {
            showReceipt(data.receipt_url);
            closePaymentModal();
        }, 1500);
    } else {
        throw new Error(data.error || 'Cash payment failed');
    }
}

// Process M-Pesa STK Push
let isProcessingPayment = false; // Add this flag at the top

async function processMpesaStkPayment() {
    // Prevent multiple simultaneous calls
    if (isProcessingPayment) {
        //console.log('Payment already in progress...');
        return;
    }
    
    try {
        isProcessingPayment = true;
        const phone = document.getElementById('mpesaPhone').value.replace(/\s/g, '');
        
        if (!phone || phone.length !== 9 || !/^7/.test(phone)) {
            throw new Error('Please enter a valid M-Pesa phone number (7XX XXX XXX)');
        }
        
        showPaymentStatus('Initiating STK Push...', 'info');
        
        // Create payment intent first
        const intentResponse = await fetch('api/payments/create-intent.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                order_no: currentOrderNo,
                amount: currentOrderTotal,
                payment_method: 'mpesa_stk'
            })
        });
        
        const intentData = await intentResponse.json();
        
        if (!intentData.success) {
            throw new Error(intentData.error || 'Failed to create payment intent');
        }
        
        currentPaymentIntent = intentData.intent_reference;
        
        // Initiate STK Push
        const stkResponse = await fetch('api/payments/initiate-stk.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                intent_reference: currentPaymentIntent,
                phone_number: phone,
                amount: currentOrderTotal
            })
        });
        
        const stkData = await stkResponse.json();
       
        if (stkData.success) {
            showPaymentStatus('STK Push sent! Waiting for customer to pay...', 'info');
            
            // Start polling for payment status
            pollPaymentStatus(currentPaymentIntent, stkData.checkout_request_id);
        } else {
            throw new Error(stkData.error || 'Failed to send STK Push');
        }
    } catch (error) {
        showPaymentStatus(error.message, 'error');
        //console.error('Payment error:', error);
    } finally {
        // Always reset the flag
        isProcessingPayment = false;
    }
}

// Process M-Pesa manual entry
async function processMpesaManualPayment() {
    const mpesaCode = document.getElementById('mpesaCode').value.trim().toUpperCase();
    const customerName = document.getElementById('customerName').value.trim();
    
    if (!mpesaCode || mpesaCode.length !== 10) {
        throw new Error('Please enter a valid 10-digit M-Pesa transaction code');
    }
    
    if (!customerName) {
        throw new Error('Please enter customer name for verification');
    }
    
    showPaymentStatus('Verifying M-Pesa transaction...', 'info');
    
    const response = await fetch('api/payments/verify-manual.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            order_no: currentOrderNo,
            amount: currentOrderTotal,
            mpesa_code: mpesaCode,
            customer_name: customerName
        })
    });
    
    const data = await response.json();
    
    if (data.success) {
        showPaymentStatus('Payment verified successfully!', 'success');
        setTimeout(() => {
            showReceipt(data.receipt_url);
            closePaymentModal();
        }, 1500);
    } else {
        throw new Error(data.error || 'Transaction verification failed');
    }
}

// Poll for payment status
async function pollPaymentStatus(intentReference, checkoutRequestId, attempts = 0) {
    const maxAttempts = 60; // 2 minutes at 2-second intervals
    
    if (attempts >= maxAttempts) {
        showPaymentStatus('Payment timeout. Please ask customer to check their phone.', 'warning');
		isProcessingPayment = false;
        return;
    }
    console.log(intentReference);
    const response = await fetch(`api/payments/check-status.php?intent_ref=${intentReference}`);
    const data = await response.json();
    
    if (data.status === 'completed') {
        showPaymentStatus('Payment received!', 'success');
        setTimeout(() => {
            showReceipt(data.receipt_url);
            closePaymentModal();
        }, 1500);
    } else if (data.status === 'failed') {
        showPaymentStatus('Payment failed: ' + (data.error || 'Unknown error'), 'danger');
    } else {
        // Still pending, poll again
        showPaymentStatus(`Waiting for payment... (${attempts + 1}/${maxAttempts})`, 'info');
        setTimeout(() => {
            pollPaymentStatus(intentReference, checkoutRequestId, attempts + 1);
        }, 2000);
    }
}

// Show payment status
function showPaymentStatus(message, type = 'info') {
    const statusEl = document.getElementById('paymentStatus');
    statusEl.textContent = message;
    statusEl.className = `alert alert-${type}`;
    statusEl.style.display = 'block';
}

// Show receipt
function showReceipt(receiptUrl) {
    const receiptModalEl = document.getElementById('receiptModal');
    const iframe = document.getElementById('receiptFrame');
    
    iframe.src = receiptUrl;
    const receiptModal = new bootstrap.Modal(receiptModalEl);
    
    // Add event listener for modal close
    receiptModalEl.addEventListener('hidden.bs.modal', function () {
        // Small delay to ensure print dialog doesn't interfere
        setTimeout(() => {
            location.reload();
        }, 500);
    });
    
    receiptModal.show();
    
    iframe.onload = () => {
        try {
            iframe.contentWindow.focus();
            iframe.contentWindow.print();
        } catch (e) {
            console.warn('Print failed:', e);
        }
    };
}

// Close payment modal
function closePaymentModal() {
    const modal = bootstrap.Modal.getInstance(document.getElementById('paymentModal'));
    if (modal) {
        modal.hide();
		
    }
}