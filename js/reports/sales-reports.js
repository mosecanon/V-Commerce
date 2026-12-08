$(document).ready(function() {
    console.log('✅ DOM fully loaded - Initializing sales report system');
    
    // Initialize all components
    initializeSalesSystem();
    
    // Load initial data
    loadSalesSummary();
    loadFilterOptions();
    loadSalesReport(); // Load report immediately
    
    // Auto-refresh summary every 5 minutes
    setInterval(loadSalesSummary, 300000);
});

function initializeSalesSystem() {
    console.log('🔄 Initializing sales system components');
    
    // Initialize date range picker
    initializeDateRange();
    
    // Set up form submission handler
    $('#salesReportForm').on('submit', function(e) {
        e.preventDefault();
        console.log('📋 Form submitted, loading sales report');
        loadSalesReport();
    });
    
    console.log('✅ Sales system initialized successfully');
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

function populateFilterOptions(data) {
    console.log('🎯 Populating filter options with data:', data);
    
    // Populate locations
    let locationOptions = '<option value="all">All Stores</option>';
    if (data.locations && data.locations.length > 0) {
        data.locations.forEach(function(location) {
            locationOptions += `<option value="${location.id}">${location.name}</option>`;
        });
    } else {
        locationOptions = '<option value="all">No stores available</option>';
    }
    $('#locationFilter').html(locationOptions);
    
    // Populate products
    let productOptions = '<option value="all">All Products</option>';
    if (data.products && data.products.length > 0) {
        data.products.forEach(function(product) {
            productOptions += `<option value="${product.id}">${product.sku} - ${product.name}</option>`;
        });
    } else {
        productOptions = '<option value="all">No products available</option>';
    }
    $('#productFilter').html(productOptions);
    
    console.log('✅ Filter options populated successfully');
}

function setDefaultFilterOptions() {
    console.log('🔄 Setting default filter options');
    $('#locationFilter').html('<option value="all">All Stores</option>');
    $('#productFilter').html('<option value="all">All Products</option>');
}

function loadSalesSummary() {
    //console.log('🔄 Loading sales summary');
    
    // Show loading state
    $('#salesSummary').addClass('d-none');
    $('#salesSummaryLoading').removeClass('d-none');
    
    $.ajax({
        url: 'api/reports/sales_summary.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                updateSalesSummary(response.data);
                $('#salesSummary').removeClass('d-none');
                $('#salesSummaryLoading').addClass('d-none');
                //console.log('✅ Sales summary updated');
            } else {
                showSalesSummaryError(response.message);
                //console.error('❌ Sales summary error:', response.message);
            }
        },
        error: function(xhr, status, error) {
            //console.error('❌ Sales summary AJAX error:', error);
            showSalesSummaryError('Failed to load sales data');
        }
    });
}

function formatVCommerceMoney(val) {
    const sym = window.VCOMMERCE_SYMBOL || (window.VCOMMERCE_CURRENCY || 'KSh');
    const num = parseFloat(val || 0);
    return sym + ' ' + num.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function updateSalesSummary(data) {
    // Update the values with dynamic currency
    $('#totalAmount').text(formatVCommerceMoney(data.total_amount));
    $('#totalPaid').text(formatVCommerceMoney(data.total_paid));
    $('#totalUnpaid').text(formatVCommerceMoney(data.total_unpaid));
    $('#overdueAmount').text(formatVCommerceMoney(data.overdue));
    
    // Add animation
    $('h3').addClass('animate__animated animate__fadeInUp');
    setTimeout(() => {
        $('h3').removeClass('animate__animated animate__fadeInUp');
    }, 1000);
}

function showSalesSummaryError(message) {
    $('#salesSummaryLoading').html(`
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center py-5">
                    <i class="ti ti-alert-circle fs-48 text-danger mb-3"></i>
                    <h5>Unable to load sales data</h5>
                    <p class="text-muted">${message}</p>
                    <button class="btn btn-primary mt-2" onclick="loadSalesSummary()">
                        <i class="ti ti-refresh me-1"></i> Try Again
                    </button>
                </div>
            </div>
        </div>
    `);
}

function loadSalesReport() {
    //console.log('🔄 Loading sales report with current filters');
    
    // Show loading state
    $('#generateReportBtn').prop('disabled', true);
    $('#generateSpinner').removeClass('d-none');
    $('.btn-text').text('Generating...');
    
    $('#salesReportBody').html(`
        <tr>
            <td colspan="7" class="text-center py-4">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 mb-0">Loading sales report...</p>
            </td>
        </tr>
    `);
    
    // Get filter values
    const dateRange = $('#dateRange').val();
    const locationId = $('#locationFilter').val();
    const productId = $('#productFilter').val();
    const limit = $('#limitFilter').val();

    console.log('📊 Current filter values:', {
        dateRange,
        locationId,
        productId,
        limit
    });

    // Parse date range
    let startDate = null;
    let endDate = null;

    if (dateRange) {
        const dates = dateRange.split(' - ');
        if (dates.length === 2) {
            const mStart = moment(dates[0].trim(), ['DD/MM/YYYY', 'YYYY-MM-DD', 'MM/DD/YYYY']);
            const mEnd = moment(dates[1].trim(), ['DD/MM/YYYY', 'YYYY-MM-DD', 'MM/DD/YYYY']);
            if (mStart.isValid() && mEnd.isValid()) {
                startDate = mStart.format('YYYY-MM-DD');
                endDate = mEnd.format('YYYY-MM-DD');
            }
        }
    }

    
    // Prepare request data - if no filters, show all data
    const requestData = {};
    
    // Only include filters that have values
    if (startDate && endDate) {
        requestData.start_date = startDate;
        requestData.end_date = endDate;
    }
    
    if (locationId && locationId !== 'all') {
        requestData.location_id = locationId;
    }
    
    if (productId && productId !== 'all') {
        requestData.product_id = productId;
    }
    
    if (limit && limit !== '0') {
        requestData.limit = limit;
    }
    
    //console.log('📤 Sending request data:', requestData);
    
    $.ajax({
        url: 'api/reports/sales_report.php',
        type: 'GET',
        data: requestData,
        dataType: 'json',
        success: function(response) {
            //console.log('✅ Sales report response:', response);
            
            // Show debug info in a collapsible section
            if (response.debug) {
                //console.log('🐛 Debug info:', response.debug);
                //showDebugInfo(response.debug);
            }
            
            if (response.success) {
                renderSalesReport(response.data, response.summary);
                $('#reportSummary').show();
                //console.log('✅ Sales report rendered successfully');
                
                if (response.message) {
                    //console.log('ℹ️ Server message:', response.message);
                }
            } else {
                $('#salesReportBody').html(`
                    <tr>
                        <td colspan="7" class="text-center py-4 text-danger">
                            <i class="ti ti-alert-circle me-2"></i>${response.message}
                        </td>
                    </tr>
                `);
                $('#reportSummary').hide();
                //console.error('❌ Sales report error:', response.message);
            }
        },
        error: function(xhr, status, error) {
            
            $('#salesReportBody').html(`
                <tr>
                    <td colspan="7" class="text-center py-4 text-danger">
                        <i class="ti ti-alert-circle me-2"></i>Failed to load sales report: ${error}
                    </td>
                </tr>
            `);
            $('#reportSummary').hide();
        },
        complete: function() {
            $('#generateReportBtn').prop('disabled', false);
            $('#generateSpinner').addClass('d-none');
            $('.btn-text').text('Generate Report');
            console.log('✅ Sales report request completed');
        }
    });
}

// Function to show debug information
function showDebugInfo(debugInfo) {
    // Remove existing debug info
    $('#debugInfo').remove();
    
    // Create debug info section
    const debugHtml = `
        <div id="debugInfo" class="card mt-3 border-warning">
            <div class="card-header bg-warning text-dark">
                <h6 class="mb-0">
                    <i class="ti ti-bug me-2"></i>Debug Information
                    <button class="btn btn-sm btn-outline-dark float-end" onclick="$('#debugContent').toggle()">
                        Toggle
                    </button>
                </h6>
            </div>
            <div class="card-body" id="debugContent" style="display: none;">
                <pre class="mb-0" style="font-size: 12px;">${JSON.stringify(debugInfo, null, 2)}</pre>
            </div>
        </div>
    `;
    
    $('#salesReportForm').after(debugHtml);
}

function renderSalesReport(data, summary) {
    
    if (data.length === 0) {
        $('#salesReportBody').html(`
            <tr>
                <td colspan="7" class="text-center py-4 text-muted">
                    <i class="ti ti-package-off me-2"></i>No sales data found for the selected criteria
                </td>
            </tr>
        `);
        $('#reportSummary').show();
        $('#totalProductsCount').text('0');
        $('#totalSoldQty').text('0');
        $('#totalSoldAmount').text(formatVCommerceMoney(0));
        return;
    }
    
    let html = '';
    
    data.forEach(function(item, index) {
        html += `
            <tr>
                <td>${item.sku || 'N/A'}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <a class="avatar avatar-md">
                            <img src="assets/img/products/product-default.png" class="img-fluid" alt="img" onerror="this.src='assets/img/products/product-default.png'">
                        </a>
                        <div class="ms-2">
                            <p class="text-dark mb-0">${item.name || 'Unknown Product'}</p>
                        </div>
                    </div>
                </td>
                <td>${item.brand_name || 'N/A'}</td>
                <td>${item.category_name || 'N/A'}</td>
                <td><span class="badge bg-primary">${item.sold_qty || 0}</span></td>
                <td><strong>${formatVCommerceMoney(item.sold_amount || 0)}</strong></td>
                <td>
                    <span class="badge ${(item.instock_qty || 0) > 0 ? 'bg-success' : 'bg-danger'}">
                        ${item.instock_qty || 0}
                    </span>
                </td>
            </tr>
        `;
    });
    
    $('#salesReportBody').html(html);
    
    // Update summary section and show cards
    $('#reportSummary').show();
    $('#totalProductsCount').text((summary.total_products || 0).toLocaleString());
    $('#totalSoldQty').text((summary.total_sold_qty || 0).toLocaleString());
    $('#totalSoldAmount').text(formatVCommerceMoney(summary.total_sold_amount || 0));
}

// Export functions
function exportReport(format) {
    console.log(`📄 Exporting report as ${format}`);
    alert(`${format.toUpperCase()} export feature would be implemented here`);
    // Implementation for PDF/Excel export would go here
}

function printReport() {
    console.log('🖨️ Printing report');
    window.print();
}

// Make functions globally available for onclick handlers
window.loadSalesSummary = loadSalesSummary;
window.loadSalesReport = loadSalesReport;
window.exportReport = exportReport;
window.printReport = printReport;