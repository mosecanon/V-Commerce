function initializeInventorySystem() {
    console.log('🔄 Initializing inventory system components');
    
    // Initialize date range picker
    initializeDateRange();
    
    // Set up form submission handler
    $('#inventoryReportForm').on('submit', function(e) {
        e.preventDefault();
        console.log('📋 Form submitted, loading inventory report');
        loadInventoryReport();
    });
    
    // Load filter options using your tested function
    loadFilterOptions();
    
    console.log('✅ Inventory system initialized successfully');
}

function initializeDateRange() {
    if ($('#dateRange').length && typeof moment !== 'undefined') {
        $('#dateRange').daterangepicker({
            opens: 'left',
            startDate: moment().subtract(30, 'days'),
            endDate: moment(),
            locale: {
                format: 'DD/MM/YYYY'
            }
        });
        console.log('✅ Date range picker initialized');
    } else {
        console.warn('⚠️ Date range picker dependencies not available');
    }
}

// Use your existing tested function - no changes
function loadFilterOptions() {
    console.log('🔄 Loading filter options');
    
    $.ajax({
        url: 'api/reports/filter_options.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            console.log("✅ Filter options loaded:", response);
            
            if (response.success) {
                populateFilterOptions(response.data);
            } else {
                console.error('❌ Failed to load filter options:', response.message);
                setDefaultFilterOptions();
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Filter options AJAX error:', error);
            setDefaultFilterOptions();
        }
    });
}

// Updated to include categories from the API
function populateFilterOptions(data) {
    console.log('🎯 Populating filter options with data:', data);
    
    // Populate locations using your exact pattern
    let locationOptions = '<option value="all">All Locations</option>';
    if (data.locations && data.locations.length > 0) {
        data.locations.forEach(function(location) {
            locationOptions += `<option value="${location.id}">${location.name}</option>`;
        });
    } else {
        locationOptions = '<option value="all">No locations available</option>';
    }
    $('#locationFilter').html(locationOptions);
    
    // Populate categories from API
    let categoryOptions = '<option value="all">All Categories</option>';
    if (data.categories && data.categories.length > 0) {
        data.categories.forEach(function(category) {
            categoryOptions += `<option value="${category.id}">${category.name}</option>`;
        });
    } else {
        categoryOptions = '<option value="all">No categories available</option>';
    }
    $('#categoryFilter').html(categoryOptions);
    
    // Populate products using your exact pattern
    let productOptions = '<option value="all">All Products</option>';
    if (data.products && data.products.length > 0) {
        data.products.forEach(function(product) {
            productOptions += `<option value="${product.id}">${product.sku} - ${product.name}</option>`;
        });
    } else {
        productOptions = '<option value="all">No products available</option>';
    }
    $('#productFilter').html(productOptions);
    
    // Populate units (simple static options since not in your API)
    let unitOptions = '<option value="all">All Units</option>';
    unitOptions += '<option value="pcs">Pcs</option>';
    unitOptions += '<option value="kg">Kg</option>';
    unitOptions += '<option value="g">G</option>';
    unitOptions += '<option value="l">L</option>';
    unitOptions += '<option value="ml">Ml</option>';
    unitOptions += '<option value="box">Box</option>';
    unitOptions += '<option value="pack">Pack</option>';
    unitOptions += '<option value="set">Set</option>';
    $('#unitFilter').html(unitOptions);
    
    console.log('✅ Inventory filter options populated successfully');
}

// Updated to include location filter
function setDefaultFilterOptions() {
    console.log('🔄 Setting default filter options');
    $('#locationFilter').html('<option value="all">All Locations</option>');
    $('#categoryFilter').html('<option value="all">All Categories</option>');
    $('#productFilter').html('<option value="all">All Products</option>');
    $('#unitFilter').html('<option value="all">All Units</option>');
}
function loadInventoryReport() {
    console.log('🔄 Loading inventory report');
    
    // Show loading state
    $('#inventoryTable tbody').html(`
        <tr>
            <td colspan="6" class="text-center py-4">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 mb-0">Loading inventory report...</p>
            </td>
        </tr>
    `);
    
    // Get filter values
    const locationId = $('#locationFilter').val();
    const categoryId = $('#categoryFilter').val();
    const productId = $('#productFilter').val();
    const unit = $('#unitFilter').val();
    
    console.log('📊 Current filter values:', {
        locationId,
        categoryId,
        productId,
        unit
    });
    
    // Prepare request data
    const requestData = {};
    
    if (locationId && locationId !== 'all') {
        requestData.location_id = locationId;
    }
    
    if (categoryId && categoryId !== 'all') {
        requestData.category_id = categoryId;
    }
    
    if (productId && productId !== 'all') {
        requestData.product_id = productId;
    }
    
    if (unit && unit !== 'all') {
        requestData.unit = unit;
    }
    
    console.log('📤 Sending request data:', requestData);
    
    $.ajax({
        url: 'api/reports/inventory_report.php',
        type: 'GET',
        data: requestData,
        dataType: 'json',
        success: function(response) {
            console.log('✅ Inventory report response:', response);
            
            if (response.success) {
                renderInventoryReport(response.data);
                console.log('✅ Inventory report rendered successfully');
            } else {
                $('#inventoryTable tbody').html(`
                    <tr>
                        <td colspan="6" class="text-center py-4 text-danger">
                            <i class="ti ti-alert-circle me-2"></i>${response.message}
                        </td>
                    </tr>
                `);
                console.error('❌ Inventory report error:', response.message);
            }
        },
        error: function(xhr, status, error) {
            console.error('❌ Inventory report AJAX error:', {
                status: status,
                error: error,
                responseText: xhr.responseText
            });
            
            $('#inventoryTable tbody').html(`
                <tr>
                    <td colspan="6" class="text-center py-4 text-danger">
                        <i class="ti ti-alert-circle me-2"></i>Failed to load inventory report: ${error}
                    </td>
                </tr>
            `);
        }
    });
}

function renderInventoryReport(data) {
    const tbody = $('#inventoryTable tbody');
    
    if (!data || data.length === 0) {
        tbody.html(`
            <tr>
                <td colspan="6" class="text-center py-4 text-muted">
                    <i class="ti ti-package-off me-2"></i>No inventory data found for the selected criteria
                </td>
            </tr>
        `);
        return;
    }

    let html = '';
    data.forEach(item => {
        const imageUrl = getProductImage(item.images);
        const stockStatus = getStockStatus(item.current_stock, item.reorder_level);
        const locationIcon = getLocationIcon(item.location_type);
        
        html += `
            <tr>
                <td class="fw-medium">${escapeHtml(item.sku)}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="ms-2">
                            <p class="text-dark mb-0">${escapeHtml(item.name)}</p>
                            ${item.brand_name && item.brand_name !== 'N/A' ? `<small class="text-muted">${escapeHtml(item.brand_name)}</small>` : ''}
                        </div>
                    </div>
                </td>
                <td>${escapeHtml(item.category_name)}</td>
                <td>${escapeHtml(item.unit || 'Pcs')}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <i class="ti ${locationIcon} me-2 text-muted"></i>
                        <div>
                            <div class="fw-medium">${escapeHtml(item.location_name)}</div>
                            <small class="text-muted text-capitalize">${escapeHtml(item.location_type)}</small>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="fw-medium ${stockStatus.class}">
                        ${formatNumber(item.current_stock)}
                        ${stockStatus.icon ? `<i class="ti ${stockStatus.icon} ms-1"></i>` : ''}
                    </span>
                    ${item.reorder_level > 0 ? `<br><small class="text-muted">Reorder: ${formatNumber(item.reorder_level)}</small>` : ''}
                    ${item.available_stock !== item.current_stock ? `<br><small class="text-info">Available: ${formatNumber(item.available_stock)}</small>` : ''}
                </td>
            </tr>
        `;
    });
    
    tbody.html(html);
    
    // Initialize tooltips
    initializeTooltips();
}

function getLocationIcon(locationType) {
    const icons = {
        'warehouse': 'ti-building-warehouse',
        'branch': 'ti-building-store',
        'depot': 'ti-package'
    };
    return icons[locationType] || 'ti-building';
}

function getProductImage(images) {
    if (!images) return 'assets/img/products/default-product.jpg';
    
    try {
        if (typeof images === 'string') {
            const imageArray = JSON.parse(images);
            return imageArray.length > 0 ? imageArray[0] : 'assets/img/products/default-product.jpg';
        } else if (Array.isArray(images)) {
            return images.length > 0 ? images[0] : 'assets/img/products/default-product.jpg';
        }
    } catch (e) {
        console.warn('Error parsing product images:', e);
    }
    
    return 'assets/img/products/default-product.jpg';
}

function getStockStatus(currentStock, reorderLevel) {
    const stock = parseFloat(currentStock) || 0;
    if (stock <= 0) {
        return { class: 'text-danger', icon: 'ti-alert-circle' };
    } else if (reorderLevel > 0 && stock <= reorderLevel) {
        return { class: 'text-warning', icon: 'ti-alert-triangle' };
    } else {
        return { class: 'text-success', icon: 'ti-circle-check' };
    }
}

// Utility functions (reuse from your existing code)
function escapeHtml(unsafe) {
    if (unsafe === null || unsafe === undefined) return 'N/A';
    return unsafe.toString()
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function formatNumber(num) {
    return parseInt(num || 0).toLocaleString();
}

function initializeTooltips() {
    if (typeof $().tooltip === 'function') {
        $('[data-bs-toggle="tooltip"]').tooltip();
    }
}

// Export functions
function exportInventoryReport(format) {
    const locationId = $('#locationFilter').val();
    const categoryId = $('#categoryFilter').val();
    const productId = $('#productFilter').val();
    const unit = $('#unitFilter').val();
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'api/reports/export_inventory.php';
    form.target = '_blank';
    
    if (locationId && locationId !== 'all') {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'location_id';
        input.value = locationId;
        form.appendChild(input);
    }
    
    if (categoryId && categoryId !== 'all') {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'category_id';
        input.value = categoryId;
        form.appendChild(input);
    }
    
    if (productId && productId !== 'all') {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'product_id';
        input.value = productId;
        form.appendChild(input);
    }
    
    if (unit && unit !== 'all') {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'unit';
        input.value = unit;
        form.appendChild(input);
    }
    
    const formatInput = document.createElement('input');
    formatInput.type = 'hidden';
    formatInput.name = 'export_format';
    formatInput.value = format;
    form.appendChild(formatInput);
    
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function printInventoryReport() {
    window.print();
}

// Initialize when document is ready
$(document).ready(function() {
    initializeInventorySystem();
    loadInventoryReport();
});