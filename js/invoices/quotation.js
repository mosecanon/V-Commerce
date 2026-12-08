
$(document).ready(function() {
    
    // Set default dates
    var today = new Date().toISOString().split('T')[0];
    var validUntil = new Date();
    validUntil.setDate(validUntil.getDate() + 30);
    var validUntilStr = validUntil.toISOString().split('T')[0];
    
    $('#quotation_date').val(today);
    $('#valid_until').val(validUntilStr);
    
    // Generate quotation number via AJAX
    $.ajax({
        url: 'api/invoices/generate-quotation-number.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            console.log(response)
            if (response.success) {
                $('#quotation_number').val(response.quotation_number);
            }
        }
    });
    
    // Line items management
    var itemIndex = 1;
    
    $('#addLineItem').click(function() {
        var newRow = `
            <tr class="line-item-row">
                <td>
                    <input type="text" class="form-control item-description" name="items[${itemIndex}][description]" placeholder="Item description" required>
                </td>
                <td>
                    <input type="number" class="form-control item-quantity" name="items[${itemIndex}][quantity]" value="1" min="0.01" step="0.01" required>
                </td>
                <td>
                    <input type="number" class="form-control item-unit-price" name="items[${itemIndex}][unit_price]" value="0.00" min="0" step="0.01" required>
                </td>
                <td>
                    <input type="number" class="form-control item-tax" name="items[${itemIndex}][tax_rate]" value="0" min="0" max="100" step="0.01">
                </td>
                <td>
                    <input type="text" class="form-control item-amount" name="items[${itemIndex}][amount]" value="0.00" readonly>
                </td>
                <td>
                    <button type="button" class="btn btn-sm btn-danger remove-line-item">
                        <i class="ti ti-trash"></i>
                    </button>
                </td>
            </tr>
        `;
        
        $('#lineItemsBody').append(newRow);
        itemIndex++;
        
        // Enable remove buttons if more than one row
        if ($('.line-item-row').length > 1) {
            $('.remove-line-item').prop('disabled', false);
        }
    });
    
    // Remove line item
    $(document).on('click', '.remove-line-item', function() {
        $(this).closest('tr').remove();
        
        // Disable remove buttons if only one row remains
        if ($('.line-item-row').length === 1) {
            $('.remove-line-item').prop('disabled', true);
        }
        
        calculateTotals();
    });
    
    // Calculate line item amount
    $(document).on('input', '.item-quantity, .item-unit-price, .item-tax', function() {
        var row = $(this).closest('tr');
        var quantity = parseFloat(row.find('.item-quantity').val()) || 0;
        var unitPrice = parseFloat(row.find('.item-unit-price').val()) || 0;
        var taxRate = parseFloat(row.find('.item-tax').val()) || 0;
        
        var subtotal = quantity * unitPrice;
        var taxAmount = subtotal * (taxRate / 100);
        var total = subtotal + taxAmount;
        
        row.find('.item-amount').val(total.toFixed(2));
        
        calculateTotals();
    });
    
    // Calculate discount and totals
    $('#discount, #discount_type').on('input change', function() {
        calculateTotals();
    });
    
    function calculateTotals() {
        var subtotal = 0;
        var totalTax = 0;
        
        $('.line-item-row').each(function() {
            var quantity = parseFloat($(this).find('.item-quantity').val()) || 0;
            var unitPrice = parseFloat($(this).find('.item-unit-price').val()) || 0;
            var taxRate = parseFloat($(this).find('.item-tax').val()) || 0;
            
            var itemSubtotal = quantity * unitPrice;
            var itemTax = itemSubtotal * (taxRate / 100);
            
            subtotal += itemSubtotal;
            totalTax += itemTax;
        });
        
        var discount = parseFloat($('#discount').val()) || 0;
        var discountType = $('#discount_type').val();
        
        var discountAmount = 0;
        if (discountType === 'percentage') {
            discountAmount = subtotal * (discount / 100);
        } else {
            discountAmount = discount;
        }
        
        var total = subtotal + totalTax - discountAmount;
        
        // Update displays
        $('#subtotalDisplay').text('$' + subtotal.toFixed(2));
        $('#taxDisplay').text('$' + totalTax.toFixed(2));
        $('#totalDisplay').text('$' + total.toFixed(2));
        
        // Update hidden fields
        $('#subtotal').val(subtotal.toFixed(2));
        $('#tax_amount').val(totalTax.toFixed(2));
        $('#total_amount').val(total.toFixed(2));
    }
    
    // Customer search
    $('#customer_search').on('input', function() {
        var searchTerm = $(this).val();
        
        if (searchTerm.length < 2) {
            $('#customerDropdown').hide();
            return;
        }
        
        $.ajax({
            url: 'api/invoices/search-customers.php',
            method: 'POST',
            data: { search: searchTerm },
            dataType: 'json',
            success: function(response) {
                var dropdown = $('#customerDropdown');
                dropdown.empty();
                
                if (response.customers && response.customers.length > 0) {
                    $.each(response.customers, function(index, customer) {
                        // Create display text with additional info
                        var displayText = customer.name;
                        var subText = [];
                        
                        if (customer.email) subText.push(customer.email);
                        if (customer.phone) subText.push(customer.phone);
                        if (customer.city) subText.push(customer.city);
                        
                        var subTextStr = subText.length > 0 ? ' - ' + subText.join(' • ') : '';
                        
                        var dropdownItem = $('<a href="#" class="dropdown-item customer-item"></a>');
                        dropdownItem.data('id', customer.id);
                        dropdownItem.data('name', customer.name);
                        dropdownItem.data('email', customer.email || '');
                        dropdownItem.data('phone', customer.phone || '');
                        dropdownItem.data('type', customer.customer_type);
                        dropdownItem.data('first_name', customer.first_name || '');
                        dropdownItem.data('last_name', customer.last_name || '');
                        dropdownItem.data('business_name', customer.business_name || '');
                        
                        // Add icon based on customer type
                        var icon = customer.customer_type === 'business' 
                            ? '<i class="ti ti-building me-2"></i>' 
                            : '<i class="ti ti-user me-2"></i>';
                        
                        dropdownItem.html(icon + displayText + '<small class="text-muted d-block small">' + subTextStr + '</small>');
                        
                        dropdown.append(dropdownItem);
                    });
                    dropdown.show();
                } else {
                    dropdown.append('<span class="dropdown-item text-muted">No customers found</span>');
                    dropdown.show();
                }
            },
            error: function(xhr, status, error) {
                console.error('Customer search error:', error);
                $('#customerDropdown').hide();
            }
        });
    });

    // Updated customer selection handler
    $(document).on('click', '.customer-item', function(e) {
        e.preventDefault();
        
        var id = $(this).data('id');
        var name = $(this).data('name');
        var email = $(this).data('email');
        var phone = $(this).data('phone');
        var type = $(this).data('type');
        var firstName = $(this).data('first_name');
        var lastName = $(this).data('last_name');
        var businessName = $(this).data('business_name');
        
        $('#customer_search').val(name);
        $('#customer_id').val(id);
        $('#customer_email').val(email);
        $('#customer_phone').val(phone);
        
        // Also populate the new customer form if it's visible
        if ($('#newCustomerForm').is(':visible')) {
            $('#customer_type').val(type);
            if (type === 'business') {
                $('#business_name').val(businessName);
                $('#firstNameField, #lastNameField').hide();
                $('#businessNameField').show();
            } else {
                $('#first_name').val(firstName);
                $('#last_name').val(lastName);
                $('#firstNameField, #lastNameField').show();
                $('#businessNameField').hide();
            }
        }
        
        $('#customerDropdown').hide();
    });
    
    // Select customer from dropdown
    $(document).on('click', '.customer-item', function(e) {
        e.preventDefault();
        
        var id = $(this).data('id');
        var name = $(this).data('name');
        var email = $(this).data('email');
        var phone = $(this).data('phone');
        
        $('#customer_search').val(name);
        $('#customer_id').val(id);
        $('#customer_email').val(email);
        $('#customer_phone').val(phone);
        $('#customerDropdown').hide();
    });
    
    // Hide dropdown when clicking outside
    $(document).click(function(e) {
        if (!$(e.target).closest('#customer_search, #customerDropdown').length) {
            $('#customerDropdown').hide();
        }
    });
    
    // Show/hide new customer form
    $('#addNewCustomerLink').click(function(e) {
        e.preventDefault();
        $('#newCustomerForm').slideDown();
    });
    
    $('#cancelNewCustomer').click(function() {
        $('#newCustomerForm').slideUp();
        // Clear new customer form fields
        $('#customer_type').val('individual');
        $('#customer_code').val('');
        $('#first_name').val('');
        $('#last_name').val('');
        $('#business_name').val('');
        $('#customer_email').val('');
        $('#customer_phone').val('');
    });
    
    // Toggle business/individual fields
    $('#customer_type').change(function() {
        if ($(this).val() === 'business') {
            $('#firstNameField, #lastNameField').hide();
            $('#businessNameField').show();
        } else {
            $('#firstNameField, #lastNameField').show();
            $('#businessNameField').hide();
        }
    });
    
    // Save Quotation
    $('#saveQuotationBtn').click(function() {
        // Validate form
        if (!$('#quotationForm')[0].checkValidity()) {
            $('#quotationForm')[0].reportValidity();
            return;
        }
        
        // Collect form data
        var formData = {
            quotation_number: $('#quotation_number').val(),
            quotation_date: $('#quotation_date').val(),
            valid_until: $('#valid_until').val(),
            payment_terms: $('#payment_terms').val(),
            customer_id: $('#customer_id').val(),
            customer_name: $('#customer_search').val(),
            customer_email: $('#customer_email').val(),
            customer_phone: $('#customer_phone').val(),
            notes: $('#notes').val(),
            terms_conditions: $('#terms_conditions').val(),
            subtotal: $('#subtotal').val(),
            tax_amount: $('#tax_amount').val(),
            discount: $('#discount').val(),
            discount_type: $('#discount_type').val(),
            total_amount: $('#total_amount').val(),
            status: $('#status').val(),
            items: []
        };
        
        // Collect items
        $('.line-item-row').each(function(index) {
            var item = {
                description: $(this).find('.item-description').val(),
                quantity: $(this).find('.item-quantity').val(),
                unit_price: $(this).find('.item-unit-price').val(),
                tax_rate: $(this).find('.item-tax').val(),
                amount: $(this).find('.item-amount').val()
            };
            formData.items.push(item);
        });
        
        // Check if new customer was added
        if ($('#newCustomerForm').is(':visible')) {
            formData.new_customer = {
                type: $('#customer_type').val(),
                code: $('#customer_code').val(),
                first_name: $('#first_name').val(),
                last_name: $('#last_name').val(),
                business_name: $('#business_name').val(),
                email: $('#customer_email').val(),
                phone: $('#customer_phone').val()
            };
        }
        
        // Disable button and show loading
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="ti ti-loader me-1"></i>Saving...');
        
        // AJAX request
        $.ajax({
            url: 'api/invoices/create-quotation.php',
            method: 'POST',
            data: JSON.stringify(formData),
            contentType: 'application/json',
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    
                    showToast(response.message, 'success');
                    
                    // Reset form and close modal
                    $('#quotationForm')[0].reset();
                    $('#createQuotationModal').modal('hide');
                    
                    // Refresh quotations list if needed
                    if (typeof loadQuotations === 'function') {
                        loadQuotations();
                    }
                } else {
                    showToast(response.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showToast('An error occurred while saving the quotation. Please try again.', 'success');
                console.error(error);
            },
            complete: function() {
                $btn.prop('disabled', false).html('<i class="ti ti-check me-1"></i>Create Quotation');
            }
        });
    });
    
    // Save as Draft
    $('#saveDraftBtn').click(function() {
        $('#status').val('draft');
        $('#saveQuotationBtn').click();
    });
});

// quotations.js
let currentPage = 1;
let itemsPerPage = 10;
let totalRecords = 0;
let totalPages = 0;
let currentFilters = {
    customer_id: 'all',
    status: 'all',
    date_range: 'last7days',
    search: ''
};

$(document).ready(function() {
    loadQuotations();
    loadCustomersFilter();
    initializeEventListeners();
});

// Initialize all event listeners
function initializeEventListeners() {
    // Search input with debounce
    let searchTimer;
    $('.search-input input').on('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            currentFilters.search = $(this).val();
            currentPage = 1;
            loadQuotations();
        }, 500);
    });

    // Items per page change
    $('#itemsPerPage').on('change', function() {
        itemsPerPage = parseInt($(this).val());
        currentPage = 1;
        loadQuotations();
    });

    // Customer filter
    $(document).on('click', '.customer-filter .dropdown-item', function(e) {
        e.preventDefault();
        const customerId = $(this).data('value');
        const customerName = $(this).text();
        
        currentFilters.customer_id = customerId;
        currentPage = 1;
        
        // Update dropdown button text
        const $btn = $('[data-filter="customer"]');
        if (customerId === 'all') {
            $btn.html('Customer <i class="ti ti-chevron-down"></i>');
        } else {
            $btn.html(customerName + ' <i class="ti ti-chevron-down"></i>');
        }
        
        loadQuotations();
    });

    // Status filter
    $(document).on('click', '.status-filter .dropdown-item', function(e) {
        e.preventDefault();
        const status = $(this).data('value');
        const statusName = $(this).text();
        
        currentFilters.status = status;
        currentPage = 1;
        
        // Update dropdown button text
        const $btn = $('[data-filter="status"]');
        if (status === 'all') {
            $btn.html('Status <i class="ti ti-chevron-down"></i>');
        } else {
            $btn.html('Status: ' + statusName + ' <i class="ti ti-chevron-down"></i>');
        }
        
        loadQuotations();
    });

    // Sort/Date filter
    $(document).on('click', '.sort-filter .dropdown-item', function(e) {
        e.preventDefault();
        const dateRange = $(this).data('value');
        const rangeText = $(this).text();
        
        currentFilters.date_range = dateRange;
        currentPage = 1;
        
        // Update dropdown button text
        $('[data-filter="sort"]').html('Sort By: ' + rangeText + ' <i class="ti ti-chevron-down"></i>');
        
        loadQuotations();
    });

    // Select all checkbox
    $('#select-all').on('change', function() {
        $('.quotation-checkbox').prop('checked', $(this).is(':checked'));
    });

    // Pagination click
    $(document).on('click', '.pagination .page-link', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && page !== currentPage) {
            currentPage = page;
            loadQuotations();
        }
    });
}

// Load customers for filter dropdown
function loadCustomersFilter() {
    $.ajax({
        url: 'api/invoices/get-customers-list.php',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success && response.customers) {
                const $filter = $('.customer-filter');
                // Keep the "All Customers" option
                $filter.find('li:first-child').siblings().remove();
                
                response.customers.forEach(customer => {
                    const name = customer.customer_type === 'business' 
                        ? customer.business_name 
                        : customer.first_name + ' ' + customer.last_name;
                    
                    $filter.append(`
                        <li>
                            <a href="javascript:void(0);" class="dropdown-item rounded-1" data-value="${customer.id}">
                                ${name}
                            </a>
                        </li>
                    `);
                });
            }
        }
    });
}

// Main function to load quotations
function loadQuotations() {
    showTableLoader();
    
    $.ajax({
        url: 'api/invoices/get-quotations.php',
        method: 'POST',
        data: {
            page: currentPage,
            limit: itemsPerPage,
            filters: currentFilters
        },
        dataType: 'json',
        success: function(response) {
            console.log(response)
            if (response.success) {
                populateQuotationsTable(response.quotations);
                updatePagination(response);
                updateTableInfo(response);
            } else {
                showError('Failed to load quotations');
            }
        },
        error: function(xhr, status, error) {
            console.error('Error loading quotations:', error);
            showError('An error occurred while loading quotations');
        },
        complete: function() {
            hideTableLoader();
        }
    });
}

// Populate table with quotations
function populateQuotationsTable(quotations) {
    const tbody = $('#invoicesTable tbody');
    tbody.empty();

    if (!quotations || quotations.length === 0) {
        tbody.html('<tr><td colspan="9" class="text-center text-muted py-4">No quotations found</td></tr>');
        $('#select-all').prop('checked', false);
        return;
    }

    quotations.forEach(quotation => {
        const statusBadge = getQuotationStatusBadge(quotation.status);
        const customerName = quotation.customer_type === 'business' 
            ? (quotation.business_name || 'N/A')
            : `${quotation.first_name || ''} ${quotation.last_name || ''}`.trim() || 'N/A';
        
        const row = `
            <tr>
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" class="quotation-checkbox" value="${quotation.id}">
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td>
                    <a href="javascript:void(0);" onclick="viewQuotation(${quotation.id})" class="text-primary">
                        ${quotation.quotation_number || 'N/A'}
                    </a>
                </td>
                <td>${escapeHtml(customerName)}</td>
                <td>${formatDate(quotation.valid_until)}</td>
                <td>$${parseFloat(quotation.total_amount || 0).toFixed(2)}</td>
                <td>$${parseFloat(quotation.subtotal || 0).toFixed(2)}</td>
                <td>$${parseFloat(quotation.tax_amount || 0).toFixed(2)}</td>
                <td>${statusBadge}</td>
                <td>
                    <div class="edit-delete-action d-flex align-items-center justify-content-center">
                        <a class="me-2 p-2 d-flex align-items-center justify-content-between border rounded" 
                            href="javascript:void(0);" onclick="viewQuotation(${quotation.id})" title="View">
                            <i data-feather="eye" class="feather-eye"></i>
                        </a>
                        <a class="me-2 p-2 d-flex align-items-center justify-content-between border rounded" 
                            href="javascript:void(0);" onclick="editQuotation(${quotation.id})" title="Edit">
                            <i data-feather="edit" class="feather-edit"></i>
                        </a>
                        <a class="me-2 p-2 d-flex align-items-center justify-content-between border rounded" 
                            href="javascript:void(0);" onclick="convertToInvoice(${quotation.id})" title="Convert to Invoice">
                            <i data-feather="file-text" class="feather-file-text"></i>
                        </a>
                        <a class="p-2 d-flex align-items-center justify-content-between border rounded" 
                            href="javascript:void(0);" onclick="downloadQuotationPDF(${quotation.id})" title="Download PDF">
                            <i data-feather="download" class="feather-download"></i>
                        </a>
                    </div>
                </td>
            </tr>
        `;
        
        tbody.append(row);
    });

    // Re-initialize feather icons
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
}

// Get status badge HTML
function getQuotationStatusBadge(status) {
    const badges = {
        'draft': '<span class="badge bg-secondary">Draft</span>',
        'sent': '<span class="badge bg-info">Sent</span>',
        'accepted': '<span class="badge bg-success">Accepted</span>',
        'rejected': '<span class="badge bg-danger">Rejected</span>',
        'expired': '<span class="badge bg-warning">Expired</span>',
        'cancelled': '<span class="badge bg-dark">Cancelled</span>'
    };
    return badges[status] || '<span class="badge bg-secondary">Unknown</span>';
}

// Update pagination
function updatePagination(response) {
    totalRecords = response.total || 0;
    totalPages = response.total_pages || 0;
    
    let paginationHtml = '';
    
    // Previous button
    paginationHtml += `
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage - 1}">
                <i class="ti ti-chevron-left"></i>
            </a>
        </li>
    `;
    
    // Page numbers
    const startPage = Math.max(1, currentPage - 2);
    const endPage = Math.min(totalPages, currentPage + 2);
    
    if (startPage > 1) {
        paginationHtml += `
            <li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>
            ${startPage > 2 ? '<li class="page-item disabled"><span class="page-link">...</span></li>' : ''}
        `;
    }
    
    for (let i = startPage; i <= endPage; i++) {
        paginationHtml += `
            <li class="page-item ${i === currentPage ? 'active' : ''}">
                <a class="page-link" href="#" data-page="${i}">${i}</a>
            </li>
        `;
    }
    
    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            paginationHtml += '<li class="page-item disabled"><span class="page-link">...</span></li>';
        }
        paginationHtml += `<li class="page-item"><a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a></li>`;
    }
    
    // Next button
    paginationHtml += `
        <li class="page-item ${currentPage === totalPages || totalPages === 0 ? 'disabled' : ''}">
            <a class="page-link" href="#" data-page="${currentPage + 1}">
                <i class="ti ti-chevron-right"></i>
            </a>
        </li>
    `;
    
    $('.pagination').html(paginationHtml);
}

// Update table info text
function updateTableInfo(response) {
    const start = ((currentPage - 1) * itemsPerPage) + 1;
    const end = Math.min(currentPage * itemsPerPage, totalRecords);
    
    if (totalRecords === 0) {
        $('.pagination-info').text('Showing 0 entries');
    } else {
        $('.pagination-info').text(`Showing ${start} to ${end} of ${totalRecords} entries`);
    }
}

// Export functions
function exportToExcel() {
    exportData('excel', 'all');
}

function exportToCSV() {
    exportData('csv', 'all');
}

function exportSelectedToExcel() {
    exportData('excel', 'selected');
}

function exportSelectedToCSV() {
    exportData('csv', 'selected');
}

function exportData(format, type) {
    let ids = [];
    if (type === 'selected') {
        ids = $('.quotation-checkbox:checked').map(function() {
            return $(this).val();
        }).get();
        
        if (ids.length === 0) {
            showToast('Please select at least one quotation to export', 'warning');
            return;
        }
    }
    
    showToast('Exporting... Please wait', 'info');
    
    // Create a form and submit it directly for file download
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'api/invoices/export-quotations.php';
    form.target = '_blank'; // Open in new tab to avoid navigation
    
    // Add form fields
    const addField = (name, value) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
    };
    
    addField('format', format);
    addField('type', type);
    addField('filters', JSON.stringify(currentFilters));
    
    if (type === 'selected' && ids.length > 0) {
        ids.forEach(id => addField('ids[]', id));
    }
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
    
    showToast('Export started', 'success');
}


// Helper function to check if the export endpoint is accessible
function testExportEndpoint() {
    $.ajax({
        url: 'api/invoices/export-quotations.php',
        method: 'POST',
        data: { test: true },
        timeout: 5000,
        success: function(response) {
            console.log('Export endpoint test successful:', response);
            showToast('Export endpoint is accessible', 'success');
        },
        error: function(xhr, status, error) {
            console.error('Export endpoint test failed:', {
                status: status,
                error: error,
                response: xhr.responseText
            });
            showToast('Export endpoint is not accessible', 'error');
        }
    });
}

// Call this from browser console to test endpoint: testExportEndpoint()

function clearFilters() {
    currentFilters = {
        customer_id: 'all',
        status: 'all',
        date_range: 'last7days',
        search: ''
    };
    currentPage = 1;
    
    // Reset UI
    $('.search-input input').val('');
    $('[data-filter="customer"]').html('Customer <i class="ti ti-chevron-down"></i>');
    $('[data-filter="status"]').html('Status <i class="ti ti-chevron-down"></i>');
    $('[data-filter="sort"]').html('Sort By: Last 7 Days <i class="ti ti-chevron-down"></i>');
    
    loadQuotations();
}

// Utility functions
function showTableLoader() {
    $('#invoicesTable tbody').html(`
        <tr>
            <td colspan="9" class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </td>
        </tr>
    `);
}

function hideTableLoader() {
    // Loader is replaced by actual data
}

function showError(message) {
    $('#invoicesTable tbody').html(`
        <tr>
            <td colspan="9" class="text-center text-danger py-4">
                <i class="ti ti-alert-circle fs-3"></i>
                <p class="mb-0">${message}</p>
            </td>
        </tr>
    `);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateString) {
    if (!dateString) return 'N/A';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'short', 
        day: 'numeric' 
    });
}



// Debug version to see what's happening
function downloadQuotationPDF(id) {
    showToast('Generating PDF...', 'info');
    
    fetch(`api/quotations/pdf.php?id=${id}&download=1`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(async response => {
        console.log('Response status:', response.status);
        console.log('Content-Type:', response.headers.get('content-type'));
        
        // Check if response is JSON (error) or PDF
        const contentType = response.headers.get('content-type');
        
        if (contentType && contentType.includes('application/json')) {
            // This is an error response
            const errorData = await response.json();
            throw new Error(errorData.message || 'Server error');
        }
        
        if (!response.ok) {
            throw new Error(`HTTP error ${response.status}`);
        }
        
        return response.blob();
    })
    .then(blob => {
        console.log('Blob size:', blob.size);
        console.log('Blob type:', blob.type);
        
        if (blob.size === 0) {
            throw new Error('PDF is empty');
        }
        
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `quotation_${id}.pdf`;
        
        document.body.appendChild(a);
        a.click();
        
        setTimeout(() => {
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }, 100);
        
        showToast('PDF downloaded successfully!', 'success');
    })
    .catch(error => {
        console.error('Download error:', error);
        showToast(error.message, 'danger');
    });
}


function printQuotation(id) {
    showToast('Preparing quotation for print...', 'info');
    
    // Open in new window for printing
    let printWindow = window.open(`api/quotations/pdf.php?id=${id}&print=1`, '_blank');
    
    // Wait for content to load then print
    if (printWindow) {
        printWindow.onload = function() {
            setTimeout(function() {
                printWindow.print();
            }, 500);
        };
    }
}

// Preview Quotation function (optional)
function previewQuotation(id) {
    showToast('Loading preview...', 'info');
    
    // Open in modal or new tab
    window.open(`api/quotations/pdf.php?id=${id}&preview=1`, '_blank');
}

// View Quotation function
function viewQuotation(id) {
    // Show modal with loading spinner
    $('#quotationPreviewModal').modal('show');
    
    // Show loading state
    $('#quotationPreviewContainer').html(`
        <div class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2 text-muted">Loading quotation preview...</p>
        </div>
    `);
    
    // Fetch quotation data
    fetch(`api/quotations/preview.php?id=${id}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderQuotationPreview(data.quotation, data.items, data.tenant);
            } else {
                $('#quotationPreviewContainer').html(`
                    <div class="alert alert-danger">
                        <i class="ti ti-alert-circle me-2"></i>
                        ${data.message || 'Failed to load quotation'}
                    </div>
                `);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            $('#quotationPreviewContainer').html(`
                <div class="alert alert-danger">
                    <i class="ti ti-alert-circle me-2"></i>
                    Failed to load quotation preview
                </div>
            `);
        });
}

// Render quotation preview HTML - FIXED VERSION
function renderQuotationPreview(quotation, items, tenant) {
    // Debug - check what data we're receiving
    console.log('Quotation data:', quotation);
    console.log('Items data:', items);
    console.log('Tenant data:', tenant);
    
    // Prepare customer information
    let customerName = '';
    if (quotation && quotation.customer_id) {
        customerName = quotation.customer_type === 'business' 
            ? (quotation.business_name || '') 
            : (quotation.first_name && quotation.last_name ? quotation.first_name + ' ' + quotation.last_name : '');
    }
    
    if (!customerName) {
        customerName = (quotation && quotation.customer_name) || 'Valued Customer';
    }

    // Build customer address
    let customerAddress = [];
    if (quotation && quotation.address_line1) customerAddress.push(escapeHtml(quotation.address_line1));
    if (quotation && quotation.address_line2) customerAddress.push(escapeHtml(quotation.address_line2));
    
    let cityLine = [];
    if (quotation && quotation.city) cityLine.push(quotation.city);
    if (quotation && quotation.county) cityLine.push(quotation.county);
    if (quotation && quotation.postal_code) cityLine.push(quotation.postal_code);
    if (cityLine.length > 0) customerAddress.push(escapeHtml(cityLine.join(', ')));
    if (quotation && quotation.country) customerAddress.push(escapeHtml(quotation.country));
    
    let customerAddressHTML = customerAddress.length > 0 ? '<br>' + customerAddress.join('<br>') : '';
    let customerEmail = (quotation && quotation.customer_email) ? '<br>' + escapeHtml(quotation.customer_email) : '';
    let customerPhone = (quotation && quotation.customer_phone) ? '<br>' + escapeHtml(quotation.customer_phone) : '';
    let customerTaxPin = (quotation && quotation.tax_pin) ? '<br>PIN: ' + escapeHtml(quotation.tax_pin) : '';

    // Prepare tenant information
    let tenantAddress = [];
    if (tenant && tenant.address) tenantAddress.push(escapeHtml(tenant.address));
    
    let tenantCityLine = [];
    if (tenant && tenant.city) tenantCityLine.push(tenant.city);
    if (tenant && tenant.state) tenantCityLine.push(tenant.state);
    if (tenant && tenant.postal_code) tenantCityLine.push(tenant.postal_code);
    if (tenantCityLine.length > 0) tenantAddress.push(escapeHtml(tenantCityLine.join(', ')));
    if (tenant && tenant.country) tenantAddress.push(escapeHtml(tenant.country));
    
    let tenantAddressHTML = tenantAddress.length > 0 ? '<br>' + tenantAddress.join('<br>') : '';
    let tenantEmail = (tenant && tenant.email) ? '<br>' + escapeHtml(tenant.email) : '';
    let tenantPhone = (tenant && tenant.phone) ? '<br>' + escapeHtml(tenant.phone) : '';
    let tenantWebsite = (tenant && tenant.website) ? '<br>' + escapeHtml(tenant.website) : '';

    // Ensure items is an array
    const itemsArray = items || [];
    
    // Generate line items HTML
    let itemsHTML = '';
    if (itemsArray.length > 0) {
        itemsArray.forEach((item, index) => {
            let rowClass = index % 2 === 0 ? 'preview-row-even' : '';
            let unitText = parseFloat(item.quantity) === 1 ? 'Unit' : 'Units';
            itemsHTML += `
                <tr class="${rowClass}">
                    <td class="preview-width-1">${String(index + 1).padStart(2, '0')}</td>
                    <td class="preview-width-3">${escapeHtml(item.description || '')}</td>
                    <td class="preview-width-1">${unitText}</td>
                    <td class="preview-width-1">$${formatNumber(item.unit_price, 2)}</td>
                    <td class="preview-width-1">${item.quantity || 0}</td>
                    <td class="preview-width-1 preview-text-right">$${formatNumber(item.amount, 2)}</td>
                </tr>
            `;
        });
    } else {
        // No items - show a message
        itemsHTML = `
            <tr>
                <td colspan="6" class="text-center py-3 text-muted">
                    No items found for this quotation
                </td>
            </tr>
        `;
    }

    // Format dates
    let quotationDate = (quotation && quotation.quotation_date) ? formatDate(quotation.quotation_date) : formatDate(new Date());
    let validUntil = (quotation && quotation.valid_until) ? formatDate(quotation.valid_until) : '';

    // Payment terms mapping
    const paymentTerms = {
        'net_15': 'Net 15 Days',
        'net_30': 'Net 30 Days',
        'net_45': 'Net 45 Days',
        'net_60': 'Net 60 Days',
        'due_on_receipt': 'Due on Receipt'
    };
    let paymentTermText = (quotation && quotation.payment_terms) ? 
        (paymentTerms[quotation.payment_terms] || quotation.payment_terms) : 'Net 30 Days';

    // Status class
    let statusClass = 'preview-status-' + ((quotation && quotation.status) || 'draft');
    let statusText = (quotation && quotation.status) ? 
        quotation.status.charAt(0).toUpperCase() + quotation.status.slice(1) : 'Draft';

    // Calculate validity notice
    let validityHTML = '';
    if (quotation && quotation.valid_until) {
        let today = new Date();
        let validUntilDate = new Date(quotation.valid_until);
        let daysValid = Math.ceil((validUntilDate - today) / (1000 * 60 * 60 * 24));
        
        if (validUntilDate < today) {
            validityHTML = `
                <div class="preview-validity">
                    <span class="fw-semibold">Validity Notice:</span><br>
                    <span>This quotation has expired. Please contact us for a new quotation.</span>
                </div>
            `;
        } else {
            validityHTML = `
                <div class="preview-validity">
                    <span class="fw-semibold">Validity Notice:</span><br>
                    <span>This quotation is valid until ${formatDate(quotation.valid_until, 'F d, Y')} (${daysValid} days remaining).</span>
                </div>
            `;
        }
    }

    // Build complete HTML
    let previewHTML = `
        <div class="quotation-preview-container">
            <!-- QUOTATION TITLE -->
            <div style="text-align: center; margin-bottom: 20px;">
                <h1 style="font-size: 32px; color: #333333; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0; padding: 0;">QUOTATION</h1>
                <div style="width: 80px; height: 3px; background-color: #2ad19d; margin: 10px auto 0 auto;"></div>
            </div>
            
            <!-- HEADER: Company Info Left, Quotation Details Right -->
            <div class="preview-header clearfix">
                <div class="preview-company-info">
                    <div class="preview-logo">
                        ${(tenant && tenant.logo_url) ? 
                            `<img src="${escapeHtml(tenant.logo_url)}" alt="${escapeHtml(tenant.name || 'Company')} Logo">` : 
                            `<h1 style="font-size: 24px; color: #111111; margin: 0 0 5px 0;">${escapeHtml(tenant ? tenant.name : 'Your Company')}</h1>`
                        }
                    </div>
                    <div class="preview-company-details">
                        ${tenantAddressHTML}
                        ${tenantEmail}
                        ${tenantPhone}
                        ${tenantWebsite}
                    </div>
                </div>
                
                <div class="preview-quotation-details">
                    <div style="margin-bottom: 10px;">
                        <span class="preview-status-badge ${statusClass}">${statusText}</span>
                    </div>
                    <div class="preview-meta">
                        <span class="label">Quotation No:</span>
                        <span class="value">${escapeHtml(quotation ? quotation.quotation_number : '')}</span>
                    </div>
                    <div class="preview-meta">
                        <span class="label">Date:</span>
                        <span class="value">${quotationDate}</span>
                    </div>
                    <div class="preview-meta">
                        <span class="label">Valid Until:</span>
                        <span class="value">${validUntil}</span>
                    </div>
                    <div class="preview-meta">
                        <span class="label">Payment Terms:</span>
                        <span class="value">${paymentTermText}</span>
                    </div>
                </div>
            </div>
            
            <div class="clear-both"></div>
            
            <!-- BILLING SECTION -->
            <div class="preview-billing-section clearfix">
                <div class="preview-billing-left">
                    <span class="preview-section-title">Prepared For:</span>
                    <p style="margin-top: 5px;">
                        <strong>${escapeHtml(customerName)}</strong>
                        ${customerAddressHTML}
                        ${customerEmail}
                        ${customerPhone}
                        ${customerTaxPin}
                    </p>
                </div>
                <div class="preview-billing-right">
                    <span class="preview-section-title">Quotation Details:</span>
                    <p style="margin-top: 5px;">
                        <strong>Prepared by:</strong> ${escapeHtml(quotation && quotation.created_by ? quotation.created_by : 'System')}<br>
                        <strong>Valid for:</strong> ${(quotation && quotation.valid_until && quotation.quotation_date) ? 
                            Math.ceil((new Date(quotation.valid_until) - new Date(quotation.quotation_date)) / (1000 * 60 * 60 * 24)) + ' days' : '30 days'}
                    </p>
                </div>
            </div>
            
            <div class="clear-both"></div>
            
            <!-- ITEMS TABLE -->
            <div class="preview-table">
                <table>
                    <thead>
                        <tr>
                            <th class="preview-width-1">#</th>
                            <th class="preview-width-3">Description</th>
                            <th class="preview-width-1">Unit</th>
                            <th class="preview-width-1">Rate</th>
                            <th class="preview-width-1">Qty</th>
                            <th class="preview-width-1 preview-text-right">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${itemsHTML}
                    </tbody>
                </table>
            </div>
            
            <!-- TOTALS -->
            <div class="preview-totals">
                <table>
                    <tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Subtotal:</td>
                        <td class="amount">$${formatNumber(quotation ? quotation.subtotal : 0, 2)}</td>
                    </tr>
    `;
    
    if (quotation && quotation.discount > 0) {
        let discountDisplay = quotation.discount_type === 'percentage' 
            ? formatNumber(quotation.discount, 2) + '%' 
            : '$' + formatNumber(quotation.discount, 2);
        previewHTML += `
                    <tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Discount (${discountDisplay}):</td>
                        <td class="amount">-$${formatNumber(quotation.discount, 2)}</td>
                    </tr>
        `;
    }
    
    if (quotation && quotation.tax_amount > 0) {
        previewHTML += `
                    <tr>
                        <td style="width: 70%;"></td>
                        <td class="label">Tax:</td>
                        <td class="amount">$${formatNumber(quotation.tax_amount, 2)}</td>
                    </tr>
        `;
    }
    
    previewHTML += `
                    <tr class="preview-total-row">
                        <td style="width: 70%;"></td>
                        <td class="label fw-semibold">Total:</td>
                        <td class="amount fw-semibold">$${formatNumber(quotation ? quotation.total_amount : 0, 2)}</td>
                    </tr>
                </table>
            </div>
            
            ${validityHTML}
    `;
    
    // NOTES
    if (quotation && quotation.notes) {
        previewHTML += `
            <div class="preview-notes">
                <span class="fw-semibold">Notes:</span><br>
                <span class="text-muted">${escapeHtml(quotation.notes).replace(/\n/g, '<br>')}</span>
            </div>
        `;
    }
    
    // TERMS AND CONDITIONS
    if (quotation && quotation.terms_conditions) {
        previewHTML += `
            <div class="preview-notes" style="margin-top: 10px;">
                <span class="fw-semibold">Terms & Conditions:</span><br>
                <span class="text-muted">${escapeHtml(quotation.terms_conditions).replace(/\n/g, '<br>')}</span>
            </div>
        `;
    }
    
    // SIGNATURE AND FOOTER
    previewHTML += `
            <div class="preview-signature-section">
                <div class="preview-signature-left">
                    ${(tenant && tenant.signature_url) ? 
                        `<div class="signature-img">
                            <img src="${escapeHtml(tenant.signature_url)}" alt="Signature" style="max-width: 150px; max-height: 50px;">
                        </div>` : ''
                    }
                    <span class="text-muted">Authorized Signature</span>
                </div>
                <div class="preview-signature-right">
                    <span class="text-muted">Generated on ${formatDate(new Date(), 'F d, Y')}</span>
                </div>
            </div>
            
            <div class="preview-footer">
                <p>Thank you for considering our quotation!</p>
                <p style="font-size: 10px; margin-top: 5px;">This is a computer generated quotation. No signature is required.</p>
            </div>
        </div>
    `;
    
    // Update container
    $('#quotationPreviewContainer').html(previewHTML);
    
    // Store quotation ID for download button
    if (quotation && quotation.id) {
        $('#quotationPreviewContainer').data('quotation-id', quotation.id);
    }
}

// Helper function to escape HTML
function escapeHtml(text) {
    if (!text) return '';
    let div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Helper function to format numbers
function formatNumber(number, decimals = 2) {
    return parseFloat(number || 0).toFixed(decimals);
}

// Helper function to format dates
function formatDate(date, format = 'd.m.Y') {
    let d = new Date(date);
    if (isNaN(d.getTime())) return '';
    
    const day = String(d.getDate()).padStart(2, '0');
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const year = d.getFullYear();
    
    const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                    'July', 'August', 'September', 'October', 'November', 'December'];
    
    switch(format) {
        case 'd.m.Y':
            return `${day}.${month}.${year}`;
        case 'F d, Y':
            return `${months[d.getMonth()]} ${day}, ${year}`;
        default:
            return `${day}.${month}.${year}`;
    }
}

// Initialize preview modal events
$(document).ready(function() {
    // Print button click
    $('#printPreviewBtn').on('click', function() {
        // Get the print content
        let printContents = $('#quotationPreviewContainer').html();
        
        // Create a new window for printing
        let printWindow = window.open('', '_blank');
        
        // Get all styles from the original document
        let styles = '';
        document.querySelectorAll('link[rel="stylesheet"], style').forEach(element => {
            if (element.tagName === 'LINK') {
                styles += element.outerHTML + '\n';
            } else {
                styles += element.outerHTML + '\n';
            }
        });
        
        // Write the print document
        printWindow.document.write(`
            <!DOCTYPE html>
            <html>
            <head>
                <title>Print Quotation</title>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                ${styles}
                <!-- Print-specific styles -->
                <style>
                    /* Hide non-printable elements */
                    .modal-header, .modal-footer, .btn-close, 
                    .btn, .modal-title button, .modal-footer button {
                        display: none !important;
                    }
                    
                    /* Ensure proper background colors print */
                    * {
                        -webkit-print-color-adjust: exact !important;
                        print-color-adjust: exact !important;
                    }
                    
                    /* Remove modal padding for print */
                    .modal-body {
                        padding: 0 !important;
                    }
                    
                    /* Adjust container for print */
                    .quotation-preview-container {
                        margin: 0;
                        padding: 20px;
                        max-width: 100%;
                        box-shadow: none;
                        border: none;
                    }
                    
                    /* Ensure tables look good in print */
                    .preview-table table {
                        border-collapse: collapse;
                        width: 100%;
                    }
                    
                    .preview-table th {
                        background-color: #f8fafc !important;
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    
                    /* Status badge colors for print */
                    .preview-status-badge {
                        -webkit-print-color-adjust: exact;
                        print-color-adjust: exact;
                    }
                    
                    /* Page break handling */
                    .preview-table, .preview-totals, .preview-signature-section {
                        page-break-inside: avoid;
                    }
                    
                    /* Ensure proper spacing */
                    @page {
                        margin: 1.5cm;
                    }
                    
                    /* Hide elements that shouldn't print */
                    .modal-backdrop, .fade {
                        display: none !important;
                    }
                </style>
            </head>
            <body style="margin: 0; padding: 20px; font-family: 'Helvetica', 'Arial', sans-serif;">
                ${printContents}
                <script>
                    // Auto-trigger print when loaded
                    window.onload = function() {
                        window.print();
                        window.onafterprint = function() {
                            window.close();
                        };
                    };
                </script>
            </body>
            </html>
        `);
        
        printWindow.document.close();
    });
    
    // Download button click
    $('#downloadPreviewBtn').on('click', function() {
        let quotationId = $('#quotationPreviewContainer').data('quotation-id');
        if (quotationId) {
            downloadQuotationPDF(quotationId);
        }
    });
});