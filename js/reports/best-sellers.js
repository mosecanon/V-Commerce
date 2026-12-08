class BestSellersReport {
    constructor() {
        this.currentPage = 1;
        this.perPage = 25;
        this.isLoading = false;
        this.currentRequest = null;
        this.debounceTimer = null;
        
        this.init();
    }
    
    init() {
        this.preventDataTables();
        this.initializeEventListeners();
        this.loadStoresFilter();
        this.loadProductsFilter();
        this.loadBestSellers();
    }
    
    preventDataTables() {
        // Completely prevent DataTables from initializing on our table
        const table = $('#bestSellersTable');
        
        // Remove DataTables classes and data
        table.removeClass('datatable dataTable');
        table.removeAttr('id'); // Remove ID temporarily
        table.attr('id', 'bestSellersTable'); // Add it back
        
        // Clear any DataTables data
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#bestSellersTable')) {
            const dataTable = $('#bestSellersTable').DataTable();
            dataTable.destroy(true);
            $('#bestSellersTable').empty();
        }
        
        // Remove DataTables initialization if it exists in other scripts
        $(document).off('init.dt', '#bestSellersTable');
    }
    
    initializeEventListeners() {
        // Remove any existing event listeners first
        $('#bestSellersForm').off('submit');
        $('#storeFilter, #productFilter').off('change');
        $('#dateRange').off('apply.daterangepicker cancel.daterangepicker');
        
        // Form submission with prevention
        $('#bestSellersForm').on('submit', (e) => {
            e.preventDefault();
            this.currentPage = 1;
            this.debouncedLoadBestSellers();
        });
        
        // Filter change events with debouncing
        $('#storeFilter, #productFilter').on('change', () => {
            this.currentPage = 1;
            this.debouncedLoadBestSellers();
        });
        
        // Date range change with debouncing
        $('#dateRange').on('apply.daterangepicker', () => {
            this.currentPage = 1;
            this.debouncedLoadBestSellers();
        });
        
        $('#dateRange').on('cancel.daterangepicker', () => {
            this.currentPage = 1;
            this.debouncedLoadBestSellers();
        });
    }
    
    // Debounced version to prevent multiple rapid requests
    debouncedLoadBestSellers() {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => {
            this.loadBestSellers();
        }, 300);
    }
    
    async loadStoresFilter() {
        try {
            const storeSelect = $('#storeFilter');
            storeSelect.empty().append('<option value="all">All Stores</option>');
            
            // Show loading state
            storeSelect.append('<option value="">Loading stores...</option>');
            
            const response = await $.ajax({
                url: 'api/locations/best_seller_locations.php',
                type: 'GET',
                data: { 
                    simple: true,
                    active_only: true
                },
                dataType: 'json',
                timeout: 10000
            });
            
            storeSelect.find('option[value=""]').remove();
            
            if (response.success && response.data.length > 0) {
                response.data.forEach(store => {
                    storeSelect.append(
                        `<option value="${store.id}">${this.escapeHtml(store.display_name || store.name)}</option>`
                    );
                });
            } else {
                storeSelect.append('<option value="">No stores found</option>');
            }
            
        } catch (error) {
            console.error('Error loading stores:', error);
            const storeSelect = $('#storeFilter');
            storeSelect.find('option[value=""]').remove();
            storeSelect.append('<option value="">Failed to load stores</option>');
            
            // Fallback to empty state
            setTimeout(() => {
                storeSelect.find('option[value=""]').remove();
                storeSelect.append('<option value="all">All Stores</option>');
            }, 2000);
        }
    }
    
    async loadProductsFilter() {
        try {
            const productSelect = $('#productFilter');
            productSelect.empty().append('<option value="all">All Products</option>');
            
            // Show loading state
            productSelect.append('<option value="">Loading products...</option>');
            
            const response = await $.ajax({
                url: 'api/products/get_products.php',
                type: 'GET',
                data: { 
                    simple: true,
                    active_only: true,
                    limit: 500 // Adjust based on your needs
                },
                dataType: 'json',
                timeout: 10000
            });
            
            productSelect.find('option[value=""]').remove();
            
            if (response.success && response.data.length > 0) {
                response.data.forEach(product => {
                    productSelect.append(
                        `<option value="${product.id}">${this.escapeHtml(product.name)} (${this.escapeHtml(product.sku)})</option>`
                    );
                });
            } else {
                productSelect.append('<option value="">No products found</option>');
            }
            
        } catch (error) {
            console.error('Error loading products:', error);
            const productSelect = $('#productFilter');
            productSelect.find('option[value=""]').remove();
            productSelect.append('<option value="">Failed to load products</option>');
            
            // Fallback to empty state
            setTimeout(() => {
                productSelect.find('option[value=""]').remove();
                productSelect.append('<option value="all">All Products</option>');
            }, 2000);
        }
    }
    
    async loadBestSellers() {
       
        // Cancel previous request if still pending
        if (this.currentRequest) {
            this.currentRequest.abort();
        }
        
        if (this.isLoading) {
            return;
        }
        
        this.isLoading = true;
        this.showLoadingState();
        this.updateButtonState(true);
        
        try {
            const filters = this.getFilters();
             
            // Create new AJAX request with abort capability
            this.currentRequest = $.ajax({
                url: 'api/reports/best_sellers.php',
                type: 'GET',
                data: {
                    ...filters,
                    page: this.currentPage,
                    per_page: this.perPage
                },
                dataType: 'json',
                timeout: 30000
            });
            
            const response = await this.currentRequest;
            
            if (response.success) {
                this.renderBestSellers(response.data);
                this.updatePagination(response.pagination);
                this.updateSummary(response.summary);
                this.updateExportButtons(filters);
            } else {
                this.showErrorState(response.message || 'Unknown error occurred');
            }
            
        } catch (error) {
            // Only show error if it's not an abort
            if (error.statusText !== 'abort') {
                console.error('Error loading best sellers:', error);
                this.showErrorState('Failed to load best sellers data');
            }
        } finally {
            this.isLoading = false;
            this.currentRequest = null;
            this.updateButtonState(false);
        }
    }
    
    updateButtonState(loading) {
        const button = $('#generateReportBtn');
        const buttonText = $('.btn-text', button);
        const spinner = $('#generateSpinner', button);
        
        if (loading) {
            button.prop('disabled', true);
            buttonText.text('Loading...');
            spinner.removeClass('d-none');
        } else {
            button.prop('disabled', false);
            buttonText.text('Generate Report');
            spinner.addClass('d-none');
        }
    }
    
    getFilters() {
        const dateRange = $('#dateRange').val();
        const locationId = $('#storeFilter').val();
        const productId = $('#productFilter').val();
        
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
        
        const filters = {};
        
        if (startDate && endDate) {
            filters.start_date = startDate;
            filters.end_date = endDate;
        }
        
        if (locationId && locationId !== 'all') {
            filters.location_id = locationId;
        }
        
        if (productId && productId !== 'all') {
            filters.product_id = productId;
        }
        
        return filters;
    }

    debouncedLoadBestSellers() {
        clearTimeout(this.debounceTimer);
        this.debounceTimer = setTimeout(() => {
            this.loadBestSellers();
        }, 300);
    }
    
    renderBestSellers(data) {
        
        const tbody = $('#bestSellersReportTable tbody');
        
        if (!data || data.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        <i class="ti ti-package-off me-2"></i>No sales data found for the selected criteria
                    </td>
                </tr>
            `);
            return;
        }
        
        let html = '';
        const startRank = ((this.currentPage - 1) * this.perPage) + 1;
        
        data.forEach((product, index) => {
            const rank = startRank + index;
            const imageUrl = this.getProductImage(product.images);
            const stockStatus = this.getStockStatus(product.instock_qty);
            
            html += `
                <tr>
                    <td class="fw-medium">${this.escapeHtml(product.sku)}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 fw-medium text-dark">${this.escapeHtml(product.name)}</p>
                                <small class="text-muted">Rank #${rank}</small>
                            </div>
                        </div>
                    </td>
                    <td>${this.escapeHtml(product.brand_name)}</td>
                    <td>${this.escapeHtml(product.category_name)}</td>
                    <td class="text-end">
                        <span class="fw-bold text-primary">${this.formatNumber(product.sold_qty)}</span>
                    </td>
                    <td class="text-end">
                        <span class="fw-bold text-success">${this.formatCurrency(product.sold_amount)}</span>
                    </td>
                    <td class="text-end">
                        <span class="fw-medium ${stockStatus.class}">
                            ${this.formatNumber(product.instock_qty)}
                            ${stockStatus.icon ? `<i class="ti ${stockStatus.icon} ms-1"></i>` : ''}
                        </span>
                    </td>
                </tr>
            `;
        });
        
        tbody.html(html);
        this.initializeTooltips();
    }
    
    getProductImage(images) {
        if (!images) return 'assets/img/products/default-product.jpg';
        
        try {
            const imageArray = JSON.parse(images);
            return imageArray.length > 0 ? imageArray[0] : 'assets/img/products/default-product.jpg';
        } catch (e) {
            return 'assets/img/products/default-product.jpg';
        }
    }
    
    getStockStatus(stockQty) {
        if (stockQty <= 0) {
            return { class: 'text-danger', icon: 'ti-alert-circle' };
        } else if (stockQty <= 10) {
            return { class: 'text-warning', icon: 'ti-alert-triangle' };
        } else {
            return { class: 'text-success', icon: 'ti-circle-check' };
        }
    }
    
    updatePagination(pagination) {
        const container = $('#paginationContainer');
        
        if (!pagination || pagination.total_pages <= 1) {
            container.hide();
            return;
        }
        
        container.show();
        
        let html = `
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="text-muted">
                    Showing ${((pagination.current_page - 1) * pagination.per_page) + 1} to 
                    ${Math.min(pagination.current_page * pagination.per_page, pagination.total_records)} 
                    of ${this.formatNumber(pagination.total_records)} entries
                </div>
                <nav>
                    <ul class="pagination mb-0">
        `;
        
        // Previous button
        const prevDisabled = pagination.current_page === 1 ? 'disabled' : '';
        html += `
            <li class="page-item ${prevDisabled}">
                <a class="page-link" href="javascript:void(0)" onclick="bestSellersReport.changePage(${pagination.current_page - 1})">
                    <i class="ti ti-chevron-left"></i>
                </a>
            </li>
        `;
        
        // Page numbers
        const startPage = Math.max(1, pagination.current_page - 2);
        const endPage = Math.min(pagination.total_pages, startPage + 4);
        
        for (let i = startPage; i <= endPage; i++) {
            const active = i === pagination.current_page ? 'active' : '';
            html += `
                <li class="page-item ${active}">
                    <a class="page-link" href="javascript:void(0)" onclick="bestSellersReport.changePage(${i})">${i}</a>
                </li>
            `;
        }
        
        // Next button
        const nextDisabled = pagination.current_page === pagination.total_pages ? 'disabled' : '';
        html += `
            <li class="page-item ${nextDisabled}">
                <a class="page-link" href="javascript:void(0)" onclick="bestSellersReport.changePage(${pagination.current_page + 1})">
                    <i class="ti ti-chevron-right"></i>
                </a>
            </li>
        `;
        
        html += `
                    </ul>
                </nav>
            </div>
        `;
        
        container.html(html);
    }
    
    changePage(page) {
        this.currentPage = page;
        this.loadBestSellers();
        // Smooth scroll to top
        $('html, body').animate({ scrollTop: $('.card').offset().top - 20 }, 300);
    }
    
    updateSummary(summary) {
        if (!summary) return;
        
        if ($('#totalSoldQty').length) {
            $('#totalSoldQty').text(this.formatNumber(summary.total_sold_qty));
        }
        if ($('#totalSoldAmount').length) {
            $('#totalSoldAmount').text(this.formatCurrency(summary.total_sold_amount));
        }
        if ($('#totalProducts').length) {
            $('#totalProducts').text(this.formatNumber(summary.total_products));
        }
    }
    
    updateExportButtons(filters) {
        // Store current filters in data attributes for export functions
        $('.export-pdf, .export-excel').data('filters', filters);
    }
    
    showLoadingState() {
        const tbody = $('#bestSellersReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="7" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0 text-muted">Loading best sellers...</p>
                </td>
            </tr>
        `);
    }
    
    showErrorState(message) {
        const tbody = $('#bestSellersReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="7" class="text-center py-4 text-danger">
                    <i class="ti ti-alert-circle me-2"></i>${message}
                </td>
            </tr>
        `);
    }
    
    initializeTooltips() {
        // Reinitialize tooltips if Bootstrap is available
        if (typeof $().tooltip === 'function') {
            $('[data-bs-toggle="tooltip"]').tooltip();
        }
    }
    
    // Utility functions
    escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) return 'N/A';
        return unsafe.toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
    
    formatNumber(num) {
        return parseInt(num || 0).toLocaleString();
    }
    
    formatCurrency(amount) {
        const sym = window.VCOMMERCE_SYMBOL || window.VCOMMERCE_CURRENCY || 'KES';
        return sym + ' ' + parseFloat(amount || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
    
    exportReport(format) {
        const filters = this.getFilters();
        
        try {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'api/reports/export_best_sellers.php';
            form.target = '_blank';
            
            // Add filters
            Object.keys(filters).forEach(key => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = filters[key];
                form.appendChild(input);
            });
            
            // Add export format
            const formatInput = document.createElement('input');
            formatInput.type = 'hidden';
            formatInput.name = 'export_format';
            formatInput.value = format;
            form.appendChild(formatInput);
            
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
            
        } catch (error) {
            console.error('Export error:', error);
            alert('Export failed: ' + error.message);
        }
    }
    
    printReport() {
        window.print();
    }
}

// Initialize with comprehensive DataTables prevention
$(document).ready(function() {
    try {
        // Prevent DataTables from initializing on our table
        const originalDataTable = $.fn.DataTable;
        if (originalDataTable) {
            $.fn.DataTable = function(options) {
                if (this.selector === '#bestSellersTable' || this.context?.[0]?.id === 'bestSellersTable') {
                    console.log('Prevented DataTables initialization on bestSellersTable');
                    return this;
                }
                return originalDataTable.apply(this, arguments);
            };
            
            // Copy all properties from original DataTable
            Object.keys(originalDataTable).forEach(key => {
                $.fn.DataTable[key] = originalDataTable[key];
            });
        }
        
        // Check if already initialized
        if (window.bestSellersReport) {
            console.warn('BestSellersReport already initialized');
            return;
        }
        
        window.bestSellersReport = new BestSellersReport();
        
        // Initialize date range picker only once
        const dateRangeElement = $('.bookingrange');
        if (dateRangeElement.length && dateRangeElement.data('daterangepicker') === undefined) {
            dateRangeElement.daterangepicker({
                autoUpdateInput: false,
                locale: {
                    format: 'DD/MM/YYYY',
                    cancelLabel: 'Clear'
                },
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                }
            });

            dateRangeElement.on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format('DD/MM/YYYY'));
            });

            dateRangeElement.on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });
        }
        
    } catch (error) {
        console.error('Failed to initialize BestSellersReport:', error);
    }
});

// Global functions for HTML onclick handlers
function exportBestSellers(format) {
    if (window.bestSellersReport) {
        window.bestSellersReport.exportReport(format);
    }
}

function printBestSellers() {
    if (window.bestSellersReport) {
        window.bestSellersReport.printReport();
    }
}