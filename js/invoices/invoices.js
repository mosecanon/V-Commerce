// Invoice Management JavaScript
(function() {
    'use strict';

    let lineItemCounter = 1;
    let draftTimer = null;
    let currentInvoiceId = null;

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        initializeInvoice();
        loadInvoices();
        setupEventListeners();
        loadDraftFromStorage();
        startAutoSaveDraft();
    });

    function initializeInvoice() {
        // Set default dates
        const today = new Date().toISOString().split('T')[0];
        const dueDate = new Date();
        dueDate.setDate(dueDate.getDate() + 30);
        
        document.getElementById('invoice_date').value = today;
        document.getElementById('due_date').value = dueDate.toISOString().split('T')[0];
        
        // Generate invoice number
        generateInvoiceNumber();
    }

    function generateInvoiceNumber() {
        fetch('api/invoices/generate-number.php')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('invoice_number').value = data.invoice_number;
                }
            })
            .catch(error => console.error('Error generating invoice number:', error));
    }

    function setupEventListeners() {
        // Add line item
        document.getElementById('addLineItem').addEventListener('click', addLineItem);

        // Customer search
        const customerSearch = document.getElementById('customer_search');
        customerSearch.addEventListener('input', debounce(searchCustomers, 300));
        customerSearch.addEventListener('focus', function() {
            if (this.value.length >= 2) searchCustomers();
        });

        // Add new customer toggle
        document.getElementById('addNewCustomerLink').addEventListener('click', function(e) {
            e.preventDefault();
            document.getElementById('newCustomerForm').style.display = 'block';
            this.style.display = 'none';
        });

        document.getElementById('cancelNewCustomer').addEventListener('click', function() {
            document.getElementById('newCustomerForm').style.display = 'none';
            document.getElementById('addNewCustomerLink').style.display = 'inline';
            clearNewCustomerForm();
        });

        // Customer type toggle
        document.getElementById('customer_type').addEventListener('change', function() {
            const isIndividual = this.value === 'individual';
            document.getElementById('firstNameField').style.display = isIndividual ? 'block' : 'none';
            document.getElementById('lastNameField').style.display = isIndividual ? 'block' : 'none';
            document.getElementById('businessNameField').style.display = isIndividual ? 'none' : 'block';
        });

        // Line item calculations
        document.getElementById('lineItemsBody').addEventListener('input', function(e) {
            if (e.target.classList.contains('item-quantity') || 
                e.target.classList.contains('item-unit-price') || 
                e.target.classList.contains('item-tax')) {
                calculateLineItem(e.target.closest('.line-item-row'));
                calculateTotals();
            }
        });

        // Remove line item
        document.getElementById('lineItemsBody').addEventListener('click', function(e) {
            if (e.target.closest('.remove-line-item')) {
                e.target.closest('.line-item-row').remove();
                updateLineItemIndexes();
                calculateTotals();
            }
        });

        // Discount changes
        document.getElementById('discount').addEventListener('input', calculateTotals);
        document.getElementById('discount_type').addEventListener('change', calculateTotals);

        // Amount paid changes
        document.getElementById('amount_paid').addEventListener('input', updateAmountDue);

        // Save invoice
        document.getElementById('saveInvoiceBtn').addEventListener('click', function() {
            saveInvoice('pending');
        });

        // Save as draft
        document.getElementById('saveDraftBtn').addEventListener('click', function() {
            saveInvoice('draft');
        });

        // Form inputs for auto-save
        const form = document.getElementById('invoiceForm');
        form.addEventListener('input', function() {
            clearTimeout(draftTimer);
            draftTimer = setTimeout(saveDraftToStorage, 2000);
        });

        // Modal events
        const createModal = document.getElementById('createInvoiceModal');
        createModal.addEventListener('hidden.bs.modal', function() {
            window.AppConfirm('Do you want to save this invoice as a draft?').then(function (ok) { if (ok) {
                saveDraftToStorage();
            }
            });
        });

        createModal.addEventListener('shown.bs.modal', function() {
            loadDraftFromStorage();
        });
    }

    function addLineItem() {
        const tbody = document.getElementById('lineItemsBody');
        const newRow = document.createElement('tr');
        newRow.className = 'line-item-row';
        newRow.innerHTML = `
            <td>
                <input type="text" class="form-control item-description" name="items[${lineItemCounter}][description]" placeholder="Item description" required>
            </td>
            <td>
                <input type="number" class="form-control item-quantity" name="items[${lineItemCounter}][quantity]" value="1" min="0.01" step="0.01" required>
            </td>
            <td>
                <input type="number" class="form-control item-unit-price" name="items[${lineItemCounter}][unit_price]" value="0.00" min="0" step="0.01" required>
            </td>
            <td>
                <input type="number" class="form-control item-tax" name="items[${lineItemCounter}][tax_rate]" value="0" min="0" max="100" step="0.01">
            </td>
            <td>
                <input type="text" class="form-control item-amount" name="items[${lineItemCounter}][amount]" value="0.00" readonly>
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-danger remove-line-item">
                    <i class="ti ti-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(newRow);
        lineItemCounter++;
        updateRemoveButtons();
    }

    function updateLineItemIndexes() {
        const rows = document.querySelectorAll('.line-item-row');
        rows.forEach((row, index) => {
            row.querySelectorAll('input').forEach(input => {
                const name = input.getAttribute('name');
                if (name) {
                    input.setAttribute('name', name.replace(/\[\d+\]/, `[${index}]`));
                }
            });
        });
        lineItemCounter = rows.length;
    }

    function updateRemoveButtons() {
        const rows = document.querySelectorAll('.line-item-row');
        const removeButtons = document.querySelectorAll('.remove-line-item');
        removeButtons.forEach((btn, index) => {
            btn.disabled = rows.length === 1;
        });
    }

    function calculateLineItem(row) {
        const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
        const unitPrice = parseFloat(row.querySelector('.item-unit-price').value) || 0;
        const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;
        
        const subtotal = quantity * unitPrice;
        const taxAmount = subtotal * (taxRate / 100);
        const total = subtotal + taxAmount;
        
        row.querySelector('.item-amount').value = total.toFixed(2);
    }

    function calculateTotals() {
        let subtotal = 0;
        let totalTax = 0;

        document.querySelectorAll('.line-item-row').forEach(row => {
            const quantity = parseFloat(row.querySelector('.item-quantity').value) || 0;
            const unitPrice = parseFloat(row.querySelector('.item-unit-price').value) || 0;
            const taxRate = parseFloat(row.querySelector('.item-tax').value) || 0;
            
            const itemSubtotal = quantity * unitPrice;
            const itemTax = itemSubtotal * (taxRate / 100);
            
            subtotal += itemSubtotal;
            totalTax += itemTax;
        });

        const discount = parseFloat(document.getElementById('discount').value) || 0;
        const discountType = document.getElementById('discount_type').value;
        
        let discountAmount = 0;
        if (discountType === 'fixed') {
            discountAmount = discount;
        } else {
            discountAmount = subtotal * (discount / 100);
        }

        const total = subtotal + totalTax - discountAmount;

        document.getElementById('subtotalDisplay').textContent = '$' + subtotal.toFixed(2);
        document.getElementById('taxDisplay').textContent = '$' + totalTax.toFixed(2);
        document.getElementById('totalDisplay').textContent = '$' + total.toFixed(2);
        
        document.getElementById('subtotal').value = subtotal.toFixed(2);
        document.getElementById('tax_amount').value = totalTax.toFixed(2);
        document.getElementById('total_amount').value = total.toFixed(2);

        updateAmountDue();
    }

    function updateAmountDue() {
        const total = parseFloat(document.getElementById('total_amount').value) || 0;
        const paid = parseFloat(document.getElementById('amount_paid').value) || 0;
        const due = total - paid;
        
        // Auto-update status based on payment
        if (paid >= total && total > 0) {
            document.getElementById('status').value = 'paid';
        } else if (paid > 0 && paid < total) {
            document.getElementById('status').value = 'partial';
        }
    }

    function searchCustomers() {
        const searchTerm = document.getElementById('customer_search').value;
        if (searchTerm.length < 2) {
            document.getElementById('customerDropdown').classList.remove('show');
            return;
        }

        fetch(`api/customers/search.php?q=${encodeURIComponent(searchTerm)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayCustomerDropdown(data.customers);
                }
            })
            .catch(error => console.error('Error searching customers:', error));
    }

    function displayCustomerDropdown(customers) {
        const dropdown = document.getElementById('customerDropdown');
        dropdown.innerHTML = '';

        if (customers.length === 0) {
            dropdown.innerHTML = '<div class="dropdown-item text-muted">No customers found</div>';
        } else {
            customers.forEach(customer => {
                const item = document.createElement('a');
                item.className = 'dropdown-item';
                item.href = 'javascript:void(0);';
                
                const displayName = customer.customer_type === 'business' 
                    ? customer.business_name 
                    : `${customer.first_name} ${customer.last_name}`;
                
                item.innerHTML = `
                    <div>
                        <strong>${displayName}</strong>
                        ${customer.email ? `<br><small class="text-muted">${customer.email}</small>` : ''}
                    </div>
                `;
                
                item.addEventListener('click', function() {
                    selectCustomer(customer);
                });
                
                dropdown.appendChild(item);
            });
        }

        dropdown.classList.add('show');
    }

    function selectCustomer(customer) {
        const displayName = customer.customer_type === 'business' 
            ? customer.business_name 
            : `${customer.first_name} ${customer.last_name}`;
        
        document.getElementById('customer_search').value = displayName;
        document.getElementById('customer_id').value = customer.id;
        document.getElementById('customerDropdown').classList.remove('show');
    }

    function clearNewCustomerForm() {
        document.getElementById('customer_type').value = 'individual';
        document.getElementById('customer_code').value = '';
        document.getElementById('first_name').value = '';
        document.getElementById('last_name').value = '';
        document.getElementById('business_name').value = '';
        document.getElementById('customer_email').value = '';
        document.getElementById('customer_phone').value = '';
    }

    function saveInvoice(status) {
        const form = document.getElementById('invoiceForm');
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }

        const formData = new FormData(form);
        formData.set('status', status);

        // Collect line items
        const items = [];
        document.querySelectorAll('.line-item-row').forEach((row, index) => {
            items.push({
                description: row.querySelector('.item-description').value,
                quantity: row.querySelector('.item-quantity').value,
                unit_price: row.querySelector('.item-unit-price').value,
                tax_rate: row.querySelector('.item-tax').value,
                amount: row.querySelector('.item-amount').value
            });
        });
        formData.set('items', JSON.stringify(items));

        // Check if we need to add a new customer
        const newCustomerForm = document.getElementById('newCustomerForm');
        if (newCustomerForm.style.display === 'block') {
            formData.set('add_customer', '1');
        }

        const saveBtn = status === 'draft' ? document.getElementById('saveDraftBtn') : document.getElementById('saveInvoiceBtn');
        const originalText = saveBtn.innerHTML;
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

        fetch('api/invoices/create.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert('Success', data.message, 'success');
                clearDraftFromStorage();
                
                // Close modal and refresh table
                const modal = bootstrap.Modal.getInstance(document.getElementById('createInvoiceModal'));
                modal.hide();
                
                // Reset form
                form.reset();
                initializeInvoice();
                
                // Reload invoices
                loadInvoices();
                
                // Show preview if requested
                if (data.invoice_id) {
                    currentInvoiceId = data.invoice_id;
                    showInvoicePreview(data.invoice_id);
                }
            } else {
                showAlert('Error', data.message, 'danger');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error', 'An error occurred while saving the invoice', 'danger');
        })
        .finally(() => {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        });
    }

    function getStatusBadge(status) {
        const badges = {
            'paid': '<span class="badge badge-soft-success badge-xs shadow-none"><i class="ti ti-point-filled me-1"></i>Paid</span>',
            'pending': '<span class="badge badge-soft-warning badge-xs shadow-none"><i class="ti ti-point-filled me-1"></i>Pending</span>',
            'overdue': '<span class="badge badge-soft-danger badge-xs shadow-none"><i class="ti ti-point-filled me-1"></i>Overdue</span>',
            'draft': '<span class="badge badge-soft-secondary badge-xs shadow-none"><i class="ti ti-point-filled me-1"></i>Draft</span>',
            'cancelled': '<span class="badge badge-soft-dark badge-xs shadow-none"><i class="ti ti-point-filled me-1"></i>Cancelled</span>',
            'partial': '<span class="badge badge-soft-info badge-xs shadow-none"><i class="ti ti-point-filled me-1"></i>Partial</span>'
        };
        return badges[status] || badges['pending'];
    }

    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    function saveDraftToStorage() {
        const formData = {
            invoice_number: document.getElementById('invoice_number').value,
            invoice_date: document.getElementById('invoice_date').value,
            due_date: document.getElementById('due_date').value,
            payment_terms: document.getElementById('payment_terms').value,
            customer_search: document.getElementById('customer_search').value,
            customer_id: document.getElementById('customer_id').value,
            notes: document.getElementById('notes').value,
            discount: document.getElementById('discount').value,
            discount_type: document.getElementById('discount_type').value,
            status: document.getElementById('status').value,
            amount_paid: document.getElementById('amount_paid').value,
            items: []
        };

        document.querySelectorAll('.line-item-row').forEach(row => {
            formData.items.push({
                description: row.querySelector('.item-description').value,
                quantity: row.querySelector('.item-quantity').value,
                unit_price: row.querySelector('.item-unit-price').value,
                tax_rate: row.querySelector('.item-tax').value
            });
        });

        localStorage.setItem('invoice_draft', JSON.stringify(formData));
        console.log('Draft saved to local storage');
    }

    function loadDraftFromStorage() {
        const draft = localStorage.getItem('invoice_draft');
        if (!draft) return;

        try {
            const formData = JSON.parse(draft);
            
            // Restore form fields
            document.getElementById('invoice_number').value = formData.invoice_number || '';
            document.getElementById('invoice_date').value = formData.invoice_date || '';
            document.getElementById('due_date').value = formData.due_date || '';
            document.getElementById('payment_terms').value = formData.payment_terms || 'net_30';
            document.getElementById('customer_search').value = formData.customer_search || '';
            document.getElementById('customer_id').value = formData.customer_id || '';
            document.getElementById('notes').value = formData.notes || '';
            document.getElementById('discount').value = formData.discount || '0';
            document.getElementById('discount_type').value = formData.discount_type || 'fixed';
            document.getElementById('status').value = formData.status || 'pending';
            document.getElementById('amount_paid').value = formData.amount_paid || '0.00';

            // Restore line items
            if (formData.items && formData.items.length > 0) {
                const tbody = document.getElementById('lineItemsBody');
                tbody.innerHTML = '';
                
                formData.items.forEach((item, index) => {
                    const row = document.createElement('tr');
                    row.className = 'line-item-row';
                    row.innerHTML = `
                        <td>
                            <input type="text" class="form-control item-description" name="items[${index}][description]" placeholder="Item description" value="${item.description || ''}" required>
                        </td>
                        <td>
                            <input type="number" class="form-control item-quantity" name="items[${index}][quantity]" value="${item.quantity || 1}" min="0.01" step="0.01" required>
                        </td>
                        <td>
                            <input type="number" class="form-control item-unit-price" name="items[${index}][unit_price]" value="${item.unit_price || 0}" min="0" step="0.01" required>
                        </td>
                        <td>
                            <input type="number" class="form-control item-tax" name="items[${index}][tax_rate]" value="${item.tax_rate || 0}" min="0" max="100" step="0.01">
                        </td>
                        <td>
                            <input type="text" class="form-control item-amount" name="items[${index}][amount]" value="0.00" readonly>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-danger remove-line-item">
                                <i class="ti ti-trash"></i>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(row);
                    
                    // Calculate line item
                    calculateLineItem(row);
                });
                
                lineItemCounter = formData.items.length;
                updateRemoveButtons();
            }

            calculateTotals();
            console.log('Draft loaded from local storage');
        } catch (error) {
            console.error('Error loading draft:', error);
        }
    }

    function clearDraftFromStorage() {
        localStorage.removeItem('invoice_draft');
        console.log('Draft cleared from local storage');
    }

    function startAutoSaveDraft() {
        // Auto-save every 30 seconds
        setInterval(function() {
            const modal = document.getElementById('createInvoiceModal');
            if (modal.classList.contains('show')) {
                saveDraftToStorage();
            }
        }, 30000);
    }

    // Global variables
    
    window.viewInvoice = function(id) {
        currentInvoiceId = id;
        showInvoiceModal(id);
    };

    function showInvoiceModal(invoiceId) {
        // Show modal with loading state
        const modalContent = document.getElementById('invoiceModalContent');
        const modalElement = document.getElementById('invoiceModal');
        
        if (!modalContent || !modalElement) {
            console.error('Modal elements not found');
            return;
        }
        
        // Show loading state
        modalContent.innerHTML = `
            <div style="text-align: center; padding: 60px 20px;">
                <div style="display: inline-block; width: 50px; height: 50px; border: 4px solid #f3f3f3; border-top: 4px solid #667eea; border-radius: 50%; animation: spin 1s linear infinite;"></div>
                <p style="margin-top: 20px; color: #5f6368; font-size: 16px;">Loading invoice preview...</p>
            </div>
        `;
        
        // Add animation style if not exists
        if (!document.getElementById('modal-spinner-style')) {
            const style = document.createElement('style');
            style.id = 'modal-spinner-style';
            style.textContent = `
                @keyframes spin {
                    0% { transform: rotate(0deg); }
                    100% { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);
        }
        
        // Show the modal
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
        
        // Fetch invoice data
        fetch(`api/invoices/preview.php?id=${invoiceId}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    modalContent.innerHTML = data.html;
                    window.currentInvoice = data.invoice;
                    
                    // Initialize feather icons if available
                    if (typeof feather !== 'undefined') {
                        feather.replace();
                    }
                    
                    // Add modal-specific styles
                    addModalStyles();
                } else {
                    modalContent.innerHTML = `
                        <div style="text-align: center; padding: 60px 20px;">
                            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#c5221f" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <line x1="12" y1="8" x2="12" y2="12"/>
                                <line x1="12" y1="16" x2="12.01" y2="16"/>
                            </svg>
                            <p style="margin-top: 16px; color: #5f6368; font-size: 16px;">${data.message || 'Failed to load invoice preview'}</p>
                            <button class="btn btn-primary mt-3" onclick="bootstrap.Modal.getInstance(document.getElementById(\'invoiceModal\')).hide()">Close</button>
                        </div>
                    `;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                modalContent.innerHTML = `
                    <div style="text-align: center; padding: 60px 20px;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#c5221f" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <p style="margin-top: 16px; color: #5f6368; font-size: 16px;">Error loading invoice preview. Please try again.</p>
                        <button class="btn btn-primary mt-3" onclick="bootstrap.Modal.getInstance(document.getElementById(\'invoiceModal\')).hide()">Close</button>
                    </div>
                `;
            });
    }

    function addModalStyles() {
        const styleId = 'invoice-modal-styles';
        if (document.getElementById(styleId)) return;
        
        const style = document.createElement('style');
        style.id = styleId;
        style.textContent = `
            /* Modal customization */
            .modal-dialog.invoice-modal {
                max-width: 95%;
                width: 1200px;
                margin: 1.75rem auto;
            }
            
            @media (min-width: 992px) {
                .modal-dialog.invoice-modal {
                    max-width: 1100px;
                }
            }
            
            .modal-content.invoice-modal-content {
                border: none;
                border-radius: 16px;
                overflow: hidden;
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
                max-height: 85vh;
            }
            
            .modal-header.invoice-modal-header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                border-bottom: none;
                padding: 20px 24px;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            
            .modal-header.invoice-modal-header h5 {
                margin: 0;
                font-weight: 600;
                font-size: 18px;
                letter-spacing: 0.5px;
            }
            
            .modal-header.invoice-modal-header .btn-close {
                filter: brightness(0) invert(1);
                opacity: 0.8;
                transition: opacity 0.3s ease;
            }
            
            .modal-header.invoice-modal-header .btn-close:hover {
                opacity: 1;
            }
            
            .modal-body.invoice-modal-body {
                padding: 0;
                background: #f8fafc;
                overflow-y: auto;
                max-height: calc(85vh - 70px);
            }
            
            .modal-body.invoice-modal-body::-webkit-scrollbar {
                width: 8px;
            }
            
            .modal-body.invoice-modal-body::-webkit-scrollbar-track {
                background: #f1f1f1;
            }
            
            .modal-body.invoice-modal-body::-webkit-scrollbar-thumb {
                background: #c1c1c1;
                border-radius: 4px;
            }
            
            .modal-body.invoice-modal-body::-webkit-scrollbar-thumb:hover {
                background: #a8a8a8;
            }
            
            /* Print button in modal */
            .modal-print-btn {
                background: rgba(255,255,255,0.15);
                border: 1px solid rgba(255,255,255,0.3);
                color: white;
                padding: 8px 16px;
                border-radius: 8px;
                font-size: 14px;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.3s ease;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                margin-right: 10px;
            }
            
            .modal-print-btn:hover {
                background: rgba(255,255,255,0.25);
                border-color: rgba(255,255,255,0.5);
            }
            
            .modal-print-btn svg {
                width: 16px;
                height: 16px;
            }
            
            /* Action buttons inside invoice */
            .modal-action-bar {
                display: flex;
                justify-content: flex-end;
                gap: 12px;
                margin: 20px 30px;
            }
            
            .modal-action-bar .btn {
                padding: 10px 20px;
                border-radius: 8px;
                font-size: 14px;
                font-weight: 500;
                display: inline-flex;
                align-items: center;
                gap: 8px;
                transition: all 0.3s ease;
            }
            
            .modal-action-bar .btn-primary {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                border: none;
                color: white;
            }
            
            .modal-action-bar .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 20px -5px rgba(102, 126, 234, 0.4);
            }
            
            .modal-action-bar .btn-secondary {
                background: white;
                border: 1px solid #e0e7ef;
                color: #4a5a6e;
            }
            
            .modal-action-bar .btn-secondary:hover {
                background: #f8fafc;
                transform: translateY(-2px);
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            /* Responsive adjustments */
            @media (max-width: 768px) {
                .modal-dialog.invoice-modal {
                    max-width: 100%;
                    margin: 0;
                }
                
                .modal-content.invoice-modal-content {
                    max-height: 100vh;
                    border-radius: 0;
                }
                
                .modal-body.invoice-modal-body {
                    max-height: calc(100vh - 70px);
                }
                
                .modal-action-bar {
                    flex-direction: column;
                    margin: 15px;
                }
                
                .modal-action-bar .btn {
                    width: 100%;
                    justify-content: center;
                }
            }
        `;
        
        document.head.appendChild(style);
    }

    // Function to print invoice from modal
    function printInvoiceFromModal() {
        const printContent = document.getElementById('invoiceModalContent').innerHTML;
        const originalTitle = document.title;
        
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Invoice</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        padding: 30px;
                        background: white;
                    }
                    @media print {
                        body { padding: 0; }
                    }
                </style>
            </head>
            <body>
                ${printContent}
            </body>
            </html>
        `);
        
        printWindow.document.close();
        printWindow.focus();
        printWindow.print();
        printWindow.close();
    }

    function showAlert(title, message, type) {
        // You can use your existing alert system or implement a custom one
        alert(`${title}: ${message}`);
    }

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

    // Global functions for table actions
    

    window.editInvoice = function(id) {
        // Load invoice data and open modal for editing
        fetch(`api/invoices/get.php?id=${id}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Populate form with invoice data
                    // ... implementation for editing
                    const modal = new bootstrap.Modal(document.getElementById('createInvoiceModal'));
                    modal.show();
                }
            });
    };

    window.downloadInvoicePDF = function(id) {
        window.open(`api/invoices/download-pdf.php?id=${id}`, '_blank');
    };

})();

// Global variables
let currentPage = 1;
let itemsPerPage = 10;
let totalItems = 0;
let currentFilters = {
    search: '',
    customer: 'all',
    status: 'all',
    sortBy: 'last7days'
};

// Debounce timer for search
let searchTimer;

// Initialize when document is ready
$(document).ready(function() {
    console.log('Document ready, initializing...');
    loadInvoices();
    initializeEventListeners();
    
    // Initialize select all checkbox
    $('#select-all').on('change', function() {
        $('.invoice-checkbox').prop('checked', $(this).prop('checked'));
    });
});

function initializeEventListeners() {
    console.log('Initializing event listeners...');
    
    // Search input with debounce
    const searchInput = document.getElementById('searchReturns');
    if (searchInput) {
        console.log('Search input found');
        searchInput.addEventListener('keyup', function(e) {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => {
                console.log('Search triggered:', e.target.value);
                currentFilters.search = e.target.value;
                currentPage = 1;
                loadInvoices();
            }, 500);
        });
    } else {
        console.log('Search input not found');
    }

    // Customer filter clicks
    $(document).on('click', '.customer-filter .dropdown-item', function(e) {
        e.preventDefault();
        const value = $(this).data('value');
        const text = $(this).text();
        console.log('Customer filter clicked:', value, text);
        
        currentFilters.customer = value;
        currentPage = 1;
        
        // Update button text
        const btnText = value === 'all' ? 'Customer' : text;
        $('[data-filter="customer"]').html(`${btnText} <i class="ti ti-chevron-down"></i>`);
        
        loadInvoices();
    });

    // Status filter clicks
    $(document).on('click', '#status-filter .dropdown-item', function(e) {
        e.preventDefault();
        const value = $(this).data('value');
        const text = $(this).text();
        console.log('Status filter clicked:', value, text);
        
        currentFilters.status = value;
        currentPage = 1;
        
        // Update button text
        const btnText = value === 'all' ? 'Status' : text;
        $('[data-filter="status"]').html(`${btnText} <i class="ti ti-chevron-down"></i>`);
        
        loadInvoices();
    });

    // Sort filter clicks
    $(document).on('click', '.sort-filter .dropdown-item', function(e) {
        e.preventDefault();
        const value = $(this).data('value');
        const text = $(this).text();
        console.log('Sort filter clicked:', value, text);
        
        currentFilters.sortBy = value;
        currentPage = 1;
        
        // Update button text
        $('[data-filter="sort"]').html(`Sort By: ${text} <i class="ti ti-chevron-down"></i>`);
        
        loadInvoices();
    });

    // Items per page change
    $('#itemsPerPage').on('change', function() {
        itemsPerPage = parseInt($(this).val());
        currentPage = 1;
        console.log('Items per page changed:', itemsPerPage);
        loadInvoices();
    });
}

function loadInvoices() {
    console.log('Loading invoices with filters:', currentFilters);
    
    // Build query parameters
    const params = new URLSearchParams({
        page: currentPage,
        limit: itemsPerPage,
        search: currentFilters.search,
        customer: currentFilters.customer,
        status: currentFilters.status,
        sort: currentFilters.sortBy
    });

    // Show loading state
    $('#invoicesTable tbody').html(`
        <tr>
            <td colspan="9" class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading invoices...</p>
            </td>
        </tr>
    `);

    // Make the AJAX request
    fetch(`api/invoices/list.php?${params.toString()}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Received data:', data);
            if (data.success) {
                totalItems = data.total;
                populateInvoicesTable(data.invoices);
                updatePagination();
                updatePaginationInfo();
                
                // Update customer filter dropdown if customers are returned
                if (data.customers) {
                    updateCustomerFilter(data.customers);
                }
            } else {
                showError(data.message || 'Failed to load invoices');
            }
        })
        .catch(error => {
            console.error('Error loading invoices:', error);
            showError('Error loading invoices. Please try again.');
        });
}

function populateInvoicesTable(invoices) {
    console.log('Populating table with', invoices.length, 'invoices');
    
    // Check if DataTable is initialized and destroy it
    const table = $('#invoicesTable');
    if ($.fn.DataTable.isDataTable(table)) {
        table.DataTable().destroy();
    }
    
    const tbody = table.find('tbody');
    tbody.empty();

    if (invoices.length === 0) {
        tbody.html('<tr><td colspan="9" class="text-center text-muted py-4">No invoices found</td></tr>');
        return;
    }

    invoices.forEach(invoice => {
        const statusBadge = getStatusBadge(invoice.status);
        const customerName = invoice.customer_type === 'business' 
            ? (invoice.business_name || 'N/A')
            : `${invoice.first_name || ''} ${invoice.last_name || ''}`.trim() || 'N/A';
        
        const row = `
            <tr>
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" class="invoice-checkbox" value="${invoice.id}">
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td>
                    <a href="javascript:void(0);" onclick="viewInvoice(${invoice.id})">
                        ${invoice.invoice_number || 'N/A'}
                    </a>
                </td>
                <td>${escapeHtml(customerName)}</td>
                <td>${formatDate(invoice.due_date)}</td>
                <td>$${parseFloat(invoice.total_amount || 0).toFixed(2)}</td>
                <td>$${parseFloat(invoice.amount_paid || 0).toFixed(2)}</td>
                <td>$${parseFloat(invoice.amount_due || invoice.total_amount || 0).toFixed(2)}</td>
                <td>${statusBadge}</td>
                <td>
                    <div class="edit-delete-action d-flex align-items-center justify-content-center">
                        <a class="me-2 p-2 d-flex align-items-center justify-content-between border rounded" 
                           href="javascript:void(0);" onclick="viewInvoice(${invoice.id})" title="View">
                            <i data-feather="eye" class="feather-eye"></i>
                        </a>
                        <a class="me-2 p-2 d-flex align-items-center justify-content-between border rounded" 
                           href="javascript:void(0);" onclick="editInvoice(${invoice.id})" title="Edit">
                            <i data-feather="edit" class="feather-edit"></i>
                        </a>
                        <a class="p-2 d-flex align-items-center justify-content-between border rounded" 
                           href="javascript:void(0);" onclick="downloadInvoicePDF(${invoice.id})" title="Download PDF">
                            <i data-feather="download" class="feather-download"></i>
                        </a>
                    </div>
                </td>
            </tr>
        `;
        
        tbody.append(row);
    });

    // Re-initialize DataTable
    table.DataTable({
        retrieve: true,
        destroy: true,
        pageLength: 10,
        order: [[1, 'desc']], // Order by invoice number
        columnDefs: [
            { orderable: false, targets: [0, 8] } // Disable sorting on checkbox and action columns
        ]
    });

    // Re-initialize feather icons
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
}

function updateCustomerFilter(customers) {
    console.log('Updating customer filter');
    const filterMenu = $('.customer-filter');
    filterMenu.empty();
    
    // Add "All Customers" option
    filterMenu.append(`
        <li>
            <a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="all">All Customers</a>
        </li>
    `);
    
    // Add divider if there are customers
    if ((customers.business && customers.business.length > 0) || 
        (customers.individual && customers.individual.length > 0)) {
        filterMenu.append('<li><hr class="dropdown-divider"></li>');
    }
    
    // Add business customers
    if (customers.business && customers.business.length > 0) {
        customers.business.forEach(customer => {
            filterMenu.append(`
                <li>
                    <a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="${customer.id}">
                        ${escapeHtml(customer.business_name)} (Business)
                    </a>
                </li>
            `);
        });
    }
    
    // Add individual customers
    if (customers.individual && customers.individual.length > 0) {
        if (customers.business && customers.business.length > 0) {
            filterMenu.append('<li><hr class="dropdown-divider"></li>');
        }
        customers.individual.forEach(customer => {
            const name = `${customer.first_name || ''} ${customer.last_name || ''}`.trim();
            filterMenu.append(`
                <li>
                    <a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="${customer.id}">
                        ${escapeHtml(name)} (Individual)
                    </a>
                </li>
            `);
        });
    }
}

function updatePagination() {
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    const pagination = $('.pagination');
    pagination.empty();
    
    if (totalPages <= 1) {
        return;
    }
    
    // Previous button
    pagination.append(`
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="changePage(${currentPage - 1})">
                <i class="ti ti-chevron-left"></i>
            </a>
        </li>
    `);
    
    // Page numbers
    const startPage = Math.max(1, currentPage - 2);
    const endPage = Math.min(totalPages, currentPage + 2);
    
    if (startPage > 1) {
        pagination.append(`
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(1)">1</a>
            </li>
        `);
        if (startPage > 2) {
            pagination.append(`<li class="page-item disabled"><span class="page-link">...</span></li>`);
        }
    }
    
    for (let i = startPage; i <= endPage; i++) {
        pagination.append(`
            <li class="page-item ${i === currentPage ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${i})">${i}</a>
            </li>
        `);
    }
    
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            pagination.append(`<li class="page-item disabled"><span class="page-link">...</span></li>`);
        }
        pagination.append(`
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${totalPages})">${totalPages}</a>
            </li>
        `);
    }
    
    // Next button
    pagination.append(`
        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="changePage(${currentPage + 1})">
                <i class="ti ti-chevron-right"></i>
            </a>
        </li>
    `);
}

function changePage(page) {
    const totalPages = Math.ceil(totalItems / itemsPerPage);
    if (page < 1 || page > totalPages) return;
    
    console.log('Changing to page:', page);
    currentPage = page;
    loadInvoices();
    $('html, body').animate({ scrollTop: 0 }, 300);
}

function updatePaginationInfo() {
    const start = ((currentPage - 1) * itemsPerPage) + 1;
    const end = Math.min(currentPage * itemsPerPage, totalItems);
    const infoText = totalItems > 0 ? `Showing ${start} to ${end} of ${totalItems} entries` : 'No entries found';
    $('.pagination-info').html(infoText);
}

// Export functions
function exportToExcel() {
    const params = new URLSearchParams({
        export: 'excel',
        search: currentFilters.search,
        customer: currentFilters.customer,
        status: currentFilters.status,
        sort: currentFilters.sortBy
    });
    
    window.location.href = `api/invoices/export.php?${params.toString()}`;
}

function exportToCSV() {
    const params = new URLSearchParams({
        export: 'csv',
        search: currentFilters.search,
        customer: currentFilters.customer,
        status: currentFilters.status,
        sort: currentFilters.sortBy
    });
    
    window.location.href = `api/invoices/export.php?${params.toString()}`;
}

function exportSelectedToExcel() {
    const selectedIds = getSelectedInvoiceIds();
    if (selectedIds.length === 0) {
        alert('Please select at least one invoice to export');
        return;
    }
    
    const params = new URLSearchParams({
        export: 'excel',
        ids: selectedIds.join(',')
    });
    
    window.location.href = `api/invoices/export.php?${params.toString()}`;
}

function getSelectedInvoiceIds() {
    const ids = [];
    $('.invoice-checkbox:checked').each(function() {
        ids.push($(this).val());
    });
    return ids;
}

function clearFilters() {
    console.log('Clearing all filters');
    currentFilters = {
        search: '',
        customer: 'all',
        status: 'all',
        sortBy: 'last7days'
    };
    
    // Reset UI
    $('.search-input input').val('');
    $('[data-filter="customer"]').html('Customer <i class="ti ti-chevron-down"></i>');
    $('[data-filter="status"]').html('Status <i class="ti ti-chevron-down"></i>');
    $('[data-filter="sort"]').html('Sort By: Last 7 Days <i class="ti ti-chevron-down"></i>');
    
    currentPage = 1;
    loadInvoices();
}

// Utility functions
function getStatusBadge(status) {
    const badges = {
        'paid': '<span class="badge bg-success">Paid</span>',
        'pending': '<span class="badge bg-warning text-dark">Pending</span>',
        'overdue': '<span class="badge bg-danger">Overdue</span>',
        'draft': '<span class="badge bg-secondary">Draft</span>',
        'cancelled': '<span class="badge bg-dark">Cancelled</span>',
        'partial': '<span class="badge bg-info">Partial</span>'
    };
    return badges[status] || '<span class="badge bg-secondary">Unknown</span>';
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showError(message) {
    $('#invoicesTable tbody').html(`
        <tr>
            <td colspan="9" class="text-center py-4">
                <div class="alert alert-danger mb-0">${escapeHtml(message)}</div>
            </td>
        </tr>
    `);
}

// View invoice function
window.viewInvoice = function(id) {
    console.log('Viewing invoice:', id);
    // Implement your view logic here
    window.location.href = `preview_invoice.php?id=${id}`;
};

// Download PDF function
window.downloadInvoicePDF = function(id) {
    console.log('Downloading PDF for invoice:', id);
    window.open(`api/invoices/download-pdf.php?id=${id}`, '_blank');
};