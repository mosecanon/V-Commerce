// Global variables
let itemIndex = 0;

// Toast notification function
function showToast(message, type = 'info') {
    // You can implement this based on your preferred toast library
    // For Bootstrap 5 toast:
    let toastHtml = `
        <div class="toast align-items-center text-white bg-${type} border-0 position-fixed top-0 end-0 m-3" role="alert" aria-live="assertive" aria-atomic="true" style="z-index: 9999;">
            <div class="d-flex">
                <div class="toast-body">
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    // Remove any existing toasts
    $('.toast').remove();
    
    // Add new toast to body
    $('body').append(toastHtml);
    
    // Initialize and show toast
    let toastElement = $('.toast');
    let toast = new bootstrap.Toast(toastElement, {
        autohide: true,
        delay: 3000
    });
    toast.show();
    
    // Remove toast after it's hidden
    toastElement.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}

// Edit Quotation function
function editQuotation(id) {
    // Show loading state using a loading indicator instead of Swal
    showToast('Fetching quotation details...', 'info');

    // Fetch quotation data
    fetch(`api/quotations/get_quotation.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                populateEditModal(data.quotation, data.items);
                $('#editQuotationModal').modal('show');
                showToast('Quotation loaded successfully', 'success');
            } else {
                showToast(data.message || 'Failed to load quotation', 'danger');
            }
        })
        .catch(error => {
            showToast('Failed to connect to server', 'danger');
            console.error('Error:', error);
        });
}

// Populate edit modal with quotation data
function populateEditModal(quotation, items) {
    // Basic information
    $('#edit_quotation_id').val(quotation.id);
    $('#edit_quotation_number').val(quotation.quotation_number);
    $('#edit_quotation_date').val(quotation.quotation_date);
    $('#edit_valid_until').val(quotation.valid_until);
    $('#edit_payment_terms').val(quotation.payment_terms);
    
    // Customer information - handle based on your data structure
    let customerDisplayName = '';
    
    // Check if we have customer details from the join
    if (quotation.customer_id) {
        if (quotation.customer_type === 'business') {
            customerDisplayName = quotation.business_name || quotation.customer_name;
            $('#edit_customer_type').val('business');
            $('#edit_business_name').val(quotation.business_name || '');
            $('#edit_businessNameField').show();
            $('#edit_firstNameField, #edit_lastNameField').hide();
            $('#edit_first_name, #edit_last_name').val('');
        } else {
            customerDisplayName = quotation.first_name && quotation.last_name ? 
                quotation.first_name + ' ' + quotation.last_name : 
                quotation.customer_name;
            $('#edit_customer_type').val('individual');
            $('#edit_first_name').val(quotation.first_name || '');
            $('#edit_last_name').val(quotation.last_name || '');
            $('#edit_businessNameField').hide();
            $('#edit_firstNameField, #edit_lastNameField').show();
            $('#edit_business_name').val('');
        }
        
        $('#edit_customer_id').val(quotation.customer_id);
        $('#edit_customer_code').val(quotation.customer_code || '');
        $('#edit_customer_email').val(quotation.customer_email || '');
        $('#edit_customer_phone').val(quotation.customer_phone || '');
    } else {
        // Manual customer entry (no customer_id)
        customerDisplayName = quotation.customer_name || '';
        $('#edit_customer_id').val('');
        $('#edit_customer_type').val('individual');
        $('#edit_first_name, #edit_last_name, #edit_business_name, #edit_customer_code').val('');
        $('#edit_customer_email').val(quotation.customer_email || '');
        $('#edit_customer_phone').val(quotation.customer_phone || '');
        $('#edit_businessNameField').hide();
        $('#edit_firstNameField, #edit_lastNameField').show();
    }
    
    $('#edit_customer_search').val(customerDisplayName);
    
    // Notes and terms
    $('#edit_notes').val(quotation.notes || '');
    $('#edit_terms_conditions').val(quotation.terms_conditions || '');
    
    // Status
    $('#edit_status').val(quotation.status || 'draft');
    
    // Discount
    $('#edit_discount').val(parseFloat(quotation.discount || 0).toFixed(2));
    $('#edit_discount_type').val(quotation.discount_type || 'fixed');
    
    // Clear and populate line items
    $('#edit_lineItemsBody').empty();
    
    if (items && items.length > 0) {
        items.forEach((item, index) => {
            addEditLineItem(item, index);
        });
    } else {
        addEditLineItem(null, 0);
    }
    
    // Calculate totals
    calculateEditTotals();
}

// Add line item to edit modal
function addEditLineItem(itemData = null, index = null) {
    let rowIndex = index !== null ? index : itemIndex;
    let newRow = `
        <tr class="line-item-row" data-index="${rowIndex}">
            <td>
                <input type="text" class="form-control item-description" name="items[${rowIndex}][description]" placeholder="Item description" value="${itemData ? itemData.description : ''}" required>
            </td>
            <td>
                <input type="number" class="form-control item-quantity" name="items[${rowIndex}][quantity]" value="${itemData ? itemData.quantity : '1'}" min="0.01" step="0.01" required>
            </td>
            <td>
                <input type="number" class="form-control item-unit-price" name="items[${rowIndex}][unit_price]" value="${itemData ? itemData.unit_price : '0.00'}" min="0" step="0.01" required>
            </td>
            <td>
                <input type="number" class="form-control item-tax" name="items[${rowIndex}][tax_rate]" value="${itemData ? itemData.tax_rate : '0'}" min="0" max="100" step="0.01">
            </td>
            <td>
                <input type="text" class="form-control item-amount" name="items[${rowIndex}][amount]" value="${itemData ? itemData.amount : '0.00'}" readonly>
            </td>
            <td>
                <button type="button" class="btn btn-sm btn-danger remove-line-item">
                    <i class="ti ti-trash"></i>
                </button>
            </td>
        </tr>
    `;
    
    $('#edit_lineItemsBody').append(newRow);
    
    // Enable/disable remove buttons
    toggleRemoveButtons();
    
    // Attach event handlers
    let row = $(`#edit_lineItemsBody tr:last-child`);
    attachEditItemEvents(row);
    
    if (index === null) {
        itemIndex++;
    }
    
    calculateEditTotals();
}

// Attach events to edit modal line items
function attachEditItemEvents(row) {
    row.find('.item-quantity, .item-unit-price, .item-tax').on('input', function() {
        calculateEditRowAmount(row);
        calculateEditTotals();
    });
    
    row.find('.remove-line-item').on('click', function() {
        if ($('#edit_lineItemsBody tr').length > 1) {
            row.remove();
            toggleRemoveButtons();
            calculateEditTotals();
            showToast('Item removed', 'info');
        }
    });
}

// Calculate amount for a single row in edit modal
function calculateEditRowAmount(row) {
    let quantity = parseFloat(row.find('.item-quantity').val()) || 0;
    let unitPrice = parseFloat(row.find('.item-unit-price').val()) || 0;
    let amount = quantity * unitPrice;
    row.find('.item-amount').val(amount.toFixed(2));
}

// Calculate totals for edit modal
function calculateEditTotals() {
    let subtotal = 0;
    let totalTax = 0;
    
    $('#edit_lineItemsBody tr').each(function() {
        let quantity = parseFloat($(this).find('.item-quantity').val()) || 0;
        let unitPrice = parseFloat($(this).find('.item-unit-price').val()) || 0;
        let taxRate = parseFloat($(this).find('.item-tax').val()) || 0;
        let amount = quantity * unitPrice;
        
        subtotal += amount;
        totalTax += amount * (taxRate / 100);
    });
    
    let discount = parseFloat($('#edit_discount').val()) || 0;
    let discountType = $('#edit_discount_type').val();
    
    let discountAmount = discountType === 'percentage' ? subtotal * (discount / 100) : discount;
    let total = subtotal + totalTax - discountAmount;
    
    $('#edit_subtotalDisplay').text('$' + subtotal.toFixed(2));
    $('#edit_taxDisplay').text('$' + totalTax.toFixed(2));
    $('#edit_totalDisplay').text('$' + total.toFixed(2));
    
    $('#edit_subtotal').val(subtotal.toFixed(2));
    $('#edit_tax_amount').val(totalTax.toFixed(2));
    $('#edit_total_amount').val(total.toFixed(2));
}

// Toggle remove buttons in edit modal
function toggleRemoveButtons() {
    let rowCount = $('#edit_lineItemsBody tr').length;
    $('#edit_lineItemsBody .remove-line-item').prop('disabled', rowCount <= 1);
}

// Update quotation function
function updateQuotation() {
    // Validate form
    if (!$('#editQuotationForm')[0].checkValidity()) {
        $('#editQuotationForm')[0].reportValidity();
        return;
    }
    
    // Validate line items
    let hasValidItems = true;
    $('#edit_lineItemsBody tr').each(function() {
        let description = $(this).find('.item-description').val();
        let quantity = parseFloat($(this).find('.item-quantity').val());
        let unitPrice = parseFloat($(this).find('.item-unit-price').val());
        
        if (!description || quantity <= 0 || unitPrice < 0) {
            hasValidItems = false;
            return false;
        }
    });
    
    if (!hasValidItems) {
        showToast('Please fill in all item details correctly', 'warning');
        return;
    }
    
    // Collect form data
    let formData = {
        id: $('#edit_quotation_id').val(),
        quotation_number: $('#edit_quotation_number').val(),
        quotation_date: $('#edit_quotation_date').val(),
        valid_until: $('#edit_valid_until').val(),
        payment_terms: $('#edit_payment_terms').val(),
        customer_id: $('#edit_customer_id').val(),
        customer_name: $('#edit_customer_search').val(),
        customer_email: $('#edit_customer_email').val(),
        customer_phone: $('#edit_customer_phone').val(),
        subtotal: $('#edit_subtotal').val(),
        tax_amount: $('#edit_tax_amount').val(),
        discount: $('#edit_discount').val(),
        discount_type: $('#edit_discount_type').val(),
        total_amount: $('#edit_total_amount').val(),
        notes: $('#edit_notes').val(),
        terms_conditions: $('#edit_terms_conditions').val(),
        status: $('#edit_status').val(),
        items: []
    };
    
    // Collect items
    $('#edit_lineItemsBody tr').each(function() {
        let item = {
            description: $(this).find('.item-description').val(),
            quantity: $(this).find('.item-quantity').val(),
            unit_price: $(this).find('.item-unit-price').val(),
            tax_rate: $(this).find('.item-tax').val(),
            amount: $(this).find('.item-amount').val()
        };
        formData.items.push(item);
    });
    
    // Show loading toast
    showToast('Updating quotation...', 'info');
    
    // Send update request
    fetch('api/quotations/update_quotation.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(formData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Quotation updated successfully', 'success');
            $('#editQuotationModal').modal('hide');
            
            // Optional: Refresh the quotations list
            setTimeout(() => {
                location.reload();
            }, 1500);
        } else {
            showToast(data.message || 'Failed to update quotation', 'danger');
        }
    })
    .catch(error => {
        showToast('Failed to connect to server', 'danger');
        console.error('Error:', error);
    });
}

// Document ready functions
$(document).ready(function() {
    // Add line item
    $('#edit_addLineItem').on('click', function() {
        addEditLineItem();
        showToast('New item added', 'success');
    });
    
    // Update button click
    $('#updateQuotationBtn').on('click', updateQuotation);
    
    // Discount change events
    $('#edit_discount, #edit_discount_type').on('input change', calculateEditTotals);
    
    // Customer type change
    $('#edit_customer_type').on('change', function() {
        if ($(this).val() === 'business') {
            $('#edit_businessNameField').show();
            $('#edit_firstNameField, #edit_lastNameField').hide();
            $('#edit_first_name, #edit_last_name').val('');
        } else {
            $('#edit_businessNameField').hide();
            $('#edit_firstNameField, #edit_lastNameField').show();
            $('#edit_business_name').val('');
        }
    });
    
    // Add new customer link
    $('#edit_addNewCustomerLink').on('click', function(e) {
        e.preventDefault();
        $('#edit_newCustomerForm').slideDown();
        showToast('Fill in new customer details', 'info');
    });
    
    // Cancel new customer
    $('#edit_cancelNewCustomer').on('click', function() {
        $('#edit_newCustomerForm').slideUp();
        $('#edit_newCustomerForm input').val('');
        $('#edit_customer_type').val('individual');
        $('#edit_businessNameField').hide();
        $('#edit_firstNameField, #edit_lastNameField').show();
        showToast('New customer form cancelled', 'info');
    });
    
    // Customer search
    let searchTimeout;
    $('#edit_customer_search').on('input', function() {
        clearTimeout(searchTimeout);
        let query = $(this).val();
        
        if (query.length < 2) {
            $('#edit_customerDropdown').hide();
            return;
        }
        
        searchTimeout = setTimeout(function() {
            $.ajax({
                url: 'api/quotations/search.php',
                method: 'GET',
                data: { query: query },
                success: function(response) {
                    if (response.success && response.customers.length > 0) {
                        let dropdown = $('#edit_customerDropdown');
                        dropdown.empty();
                        
                        response.customers.forEach(function(customer) {
                            // Create dropdown item with customer details
                            let displayText = customer.display_name;
                            if (customer.customer_code) {
                                displayText += ` (${customer.customer_code})`;
                            }
                            
                            let dropdownItem = $(`
                                <a class="dropdown-item" href="#" 
                                    data-id="${customer.id}"
                                    data-type="${customer.customer_type || 'individual'}"
                                    data-first="${customer.first_name || ''}"
                                    data-last="${customer.last_name || ''}"
                                    data-business="${customer.business_name || ''}"
                                    data-code="${customer.customer_code || ''}"
                                    data-email="${customer.email || ''}"
                                    data-phone="${customer.phone || ''}"
                                    data-credit-limit="${customer.credit_limit || 0}"
                                    data-balance="${customer.current_balance || 0}">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <strong>${displayText}</strong>
                                            ${customer.contact_info ? 
                                              `<br><small class="text-muted">${customer.contact_info}</small>` : ''}
                                        </div>
                                        ${customer.current_balance > 0 ? 
                                          `<span class="badge bg-warning">Balance: $${parseFloat(customer.current_balance).toFixed(2)}</span>` : ''}
                                    </div>
                                </a>
                            `);
                            
                            dropdown.append(dropdownItem);
                        });
                        
                        dropdown.show();
                        
                        // Handle customer selection
                        dropdown.find('a').on('click', function(e) {
                            e.preventDefault();
                            
                            let link = $(this);
                            let displayName = link.find('strong').text().split(' (')[0];
                            
                            $('#edit_customer_search').val(displayName);
                            $('#edit_customer_id').val(link.data('id'));
                            $('#edit_customer_code').val(link.data('code'));
                            $('#edit_customer_email').val(link.data('email'));
                            $('#edit_customer_phone').val(link.data('phone'));
                            
                            // Set customer type specific fields
                            if (link.data('type') === 'business') {
                                $('#edit_customer_type').val('business');
                                $('#edit_business_name').val(link.data('business'));
                                $('#edit_businessNameField').show();
                                $('#edit_firstNameField, #edit_lastNameField').hide();
                                $('#edit_first_name, #edit_last_name').val('');
                            } else {
                                $('#edit_customer_type').val('individual');
                                $('#edit_first_name').val(link.data('first'));
                                $('#edit_last_name').val(link.data('last'));
                                $('#edit_businessNameField').hide();
                                $('#edit_firstNameField, #edit_lastNameField').show();
                                $('#edit_business_name').val('');
                            }
                            
                            $('#edit_customerDropdown').hide();
                            
                            // Show credit info if available
                            let creditLimit = parseFloat(link.data('credit-limit'));
                            let balance = parseFloat(link.data('balance'));
                            if (creditLimit > 0) {
                                showToast(`Credit Limit: $${creditLimit.toFixed(2)} | Current Balance: $${balance.toFixed(2)}`, 'info');
                            } else {
                                showToast('Customer selected successfully', 'success');
                            }
                        });
                    } else {
                        $('#edit_customerDropdown').hide();
                        // Optional: Show message that no customers found
                        if (query.length >= 2) {
                            let dropdown = $('#edit_customerDropdown');
                            dropdown.empty();
                            dropdown.append('<div class="dropdown-item text-muted">No customers found</div>');
                            dropdown.show();
                        }
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Search error:', error);
                    showToast('Error searching customers', 'danger');
                }
            });
        }, 300);
    });
    
    // Hide dropdown on click outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('#edit_customer_search, #edit_customerDropdown').length) {
            $('#edit_customerDropdown').hide();
        }
    });
    
    // Initialize feather icons if used
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
});