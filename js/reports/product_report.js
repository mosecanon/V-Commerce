class ProductReport {
    constructor() {
        this.currentPage = 1;
        this.perPage = 50;
        this.isLoading = false;
        this.currentRequest = null;
        
        this.init();
    }
    
    init() {
        this.preventDataTables();
        this.initializeEventListeners();
        this.loadFilters();
        this.loadProductReport();
    }
    
    preventDataTables() {
        const table = $('#productReportTable');
        table.removeClass('datatable dataTable');
        
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#productReportTable')) {
            const dataTable = $('#productReportTable').DataTable();
            dataTable.destroy(true);
        }
    }
    
    initializeEventListeners() {
        $('#productReportForm').off('submit').on('submit', (e) => {
            e.preventDefault();
            this.currentPage = 1;
            this.loadProductReport();
        });
        
        $('#storeFilter, #categoryFilter, #brandFilter, #productFilter').off('change').on('change', () => {
            this.currentPage = 1;
            this.loadProductReport();
        });
        
        // Date range change
        $('#dateRange').on('apply.daterangepicker', () => {
            this.currentPage = 1;
            this.loadProductReport();
        });
        
        $('#dateRange').on('cancel.daterangepicker', () => {
            this.currentPage = 1;
            this.loadProductReport();
        });
    }
    
    async loadFilters() {
        await this.loadFilterOptions();
    }
    
    async loadFilterOptions() {
        try {
            const response = await $.ajax({
                url: 'api/reports/filter_options.php',
                type: 'GET',
                dataType: 'json',
                timeout: 10000
            });
            
            if (response.success) {
                this.populateFilterOptions(response.data);
            } else {
                console.error('Failed to load filter options:', response.message);
                this.setDefaultFilterOptions();
            }
        } catch (error) {
            console.error('Filter options AJAX error:', error);
            this.setDefaultFilterOptions();
        }
    }
    
    populateFilterOptions(data) {
        //console.log('Populating filter options with data:', data);
        
        // Populate stores (locations)
        let storeOptions = '<option value="all">All Stores</option>';
        if (data.locations && data.locations.length > 0) {
            data.locations.forEach(store => {
                storeOptions += `<option value="${store.id}">${store.name}</option>`;
            });
        }
        $('#storeFilter').html(storeOptions);
        
        // Populate categories
        let categoryOptions = '<option value="all">All Categories</option>';
        if (data.categories && data.categories.length > 0) {
            data.categories.forEach(category => {
                categoryOptions += `<option value="${category.id}">${category.name}</option>`;
            });
        }
        $('#categoryFilter').html(categoryOptions);
        
        // Populate brands
        let brandOptions = '<option value="all">All Brands</option>';
        if (data.brands && data.brands.length > 0) {
            data.brands.forEach(brand => {
                brandOptions += `<option value="${brand.id}">${brand.name}</option>`;
            });
        }
        $('#brandFilter').html(brandOptions);
        
        // Populate products
        let productOptions = '<option value="all">All Products</option>';
        if (data.products && data.products.length > 0) {
            data.products.forEach(product => {
                productOptions += `<option value="${product.id}">${product.sku} - ${product.name}</option>`;
            });
        }
        $('#productFilter').html(productOptions);
        
        //console.log('Product filter options populated successfully');
    }
    
    setDefaultFilterOptions() {
        $('#storeFilter').html('<option value="all">All Stores</option>');
        $('#categoryFilter').html('<option value="all">All Categories</option>');
        $('#brandFilter').html('<option value="all">All Brands</option>');
        $('#productFilter').html('<option value="all">All Products</option>');
    }
    
    async loadProductReport() {
        if (this.isLoading) return;
        
        // Cancel previous request
        if (this.currentRequest) {
            this.currentRequest.abort();
        }
        
        this.isLoading = true;
        this.showLoadingState();
        
        try {
            const filters = this.getFilters();
            
            this.currentRequest = $.ajax({
                url: 'api/reports/product_report.php',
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
                this.renderProductReport(response.data);
                this.updatePagination(response.pagination);
                this.updateSummary(response.summary);
            } else {
                this.showErrorState(response.message);
            }
            
        } catch (error) {
            if (error.statusText !== 'abort') {
               // console.error('Error loading product report:', error);
                this.showErrorState('Failed to load product report data');
            }
        } finally {
            this.isLoading = false;
            this.currentRequest = null;
        }
    }
    
    getFilters() {
        const dateRange = $('#dateRange').val();
        const locationId = $('#storeFilter').val();
        const categoryId = $('#categoryFilter').val();
        const brandId = $('#brandFilter').val();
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
        
        if (categoryId && categoryId !== 'all') {
            filters.category_id = categoryId;
        }
        
        if (brandId && brandId !== 'all') {
            filters.brand_id = brandId;
        }
        
        if (productId && productId !== 'all') {
            filters.product_id = productId;
        }
        
        return filters;
    }
    
    renderProductReport(data) {
        const tbody = $('#productReportTable tbody');
        
        if (!data || data.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted">
                        <i class="ti ti-package-off me-2"></i>No product data found for the selected criteria
                    </td>
                </tr>
            `);
            return;
        }
        
        let html = '';
        
        data.forEach(product => {
            const imageUrl = this.getProductImage(product.images);
            
            // Safely handle profit margin - ensure it's a number
            let profitMargin = 0;
            if (product.profit_margin !== null && product.profit_margin !== undefined) {
                profitMargin = parseFloat(product.profit_margin) || 0;
            }
            
            const marginClass = this.getMarginClass(profitMargin);
            
            html += `
                <tr>
                    <td class="fw-medium">${this.escapeHtml(product.sku)}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 fw-medium text-dark">${this.escapeHtml(product.name)}</p>
                                <small class="text-muted">${product.order_count || 0} orders</small>
                            </div>
                        </div>
                    </td>
                    <td>${this.escapeHtml(product.category_name)}</td>
                    <td>${this.escapeHtml(product.brand_name)}</td>
                    <td class="text-end">${this.formatNumber(product.instock_qty)}</td>
                    <td class="text-end">
                        <span class="fw-medium text-success">${this.formatCurrency(product.price)}</span>
                        ${product.cost > 0 ? `<br><small class="text-muted">Cost: ${this.formatCurrency(product.cost)}</small>` : ''}
                    </td>
                    <td class="text-end fw-bold text-primary">${this.formatNumber(product.total_ordered)}</td>
                    <td class="text-end">
                        <div class="fw-bold text-success">${this.formatCurrency(product.total_revenue)}</div>
                        ${profitMargin > 0 ? `
                            <div class="small">
                                <span class="${marginClass}">Profit: ${this.formatCurrency(product.total_profit)}</span>
                                <br>
                                <span class="${marginClass}">Margin: ${profitMargin.toFixed(1)}%</span>
                            </div>
                        ` : ''}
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
    
    getMarginClass(margin) {
        if (margin >= 30) return 'text-success';
        if (margin >= 15) return 'text-warning';
        return 'text-danger';
    }
    
    updatePagination(pagination) {
        const container = $('#productReportPagination');
        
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
                <a class="page-link" href="javascript:void(0)" onclick="productReport.changePage(${pagination.current_page - 1})">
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
                    <a class="page-link" href="javascript:void(0)" onclick="productReport.changePage(${i})">${i}</a>
                </li>
            `;
        }
        
        // Next button
        const nextDisabled = pagination.current_page === pagination.total_pages ? 'disabled' : '';
        html += `
            <li class="page-item ${nextDisabled}">
                <a class="page-link" href="javascript:void(0)" onclick="productReport.changePage(${pagination.current_page + 1})">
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
        this.loadProductReport();
        $('html, body').animate({ scrollTop: $('.card').offset().top - 20 }, 300);
    }
    
    updateSummary(summary) {
        if (!summary) return;
        
        // Update summary cards if they exist
        if ($('#totalProductsCount').length) {
            $('#totalProductsCount').text(this.formatNumber(summary.total_products));
        }
        if ($('#totalOrderedCount').length) {
            $('#totalOrderedCount').text(this.formatNumber(summary.total_ordered));
        }
        if ($('#totalRevenue').length) {
            $('#totalRevenue').text(this.formatCurrency(summary.total_revenue));
        }
        if ($('#totalProfit').length) {
            $('#totalProfit').text(this.formatCurrency(summary.total_profit));
        }
        if ($('#averageMargin').length) {
            $('#averageMargin').text(summary.average_margin.toFixed(1) + '%');
        }
    }
    
    showLoadingState() {
        const tbody = $('#productReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="8" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0 text-muted">Loading product report...</p>
                </td>
            </tr>
        `);
    }
    
    showErrorState(message) {
        const tbody = $('#productReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="8" class="text-center py-4 text-danger">
                    <i class="ti ti-alert-circle me-2"></i>${message}
                </td>
            </tr>
        `);
    }
    
    initializeTooltips() {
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
            form.action = 'api/reports/export_product_report.php';
            form.target = '_blank';
            
            Object.keys(filters).forEach(key => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = filters[key];
                form.appendChild(input);
            });
            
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

// Initialize product report
$(document).ready(function() {
    try {
        if (window.productReport) {
            console.warn('ProductReport already initialized');
            return;
        }
        
        window.productReport = new ProductReport();
        
        // Initialize date range picker
        if ($('#dateRange').length && typeof moment !== 'undefined') {
            $('#dateRange').daterangepicker({
                opens: 'left',
                startDate: moment().subtract(30, 'days'),
                endDate: moment(),
                locale: {
                    format: 'DD/MM/YYYY'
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

            $('#dateRange').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format('DD/MM/YYYY'));
            });

            $('#dateRange').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });
        }
        
    } catch (error) {
        console.error('Failed to initialize ProductReport:', error);
        $('#productReportTable tbody').html(`
            <tr>
                <td colspan="8" class="text-center py-4 text-danger">
                    <i class="ti ti-alert-circle me-2"></i>Failed to initialize report
                </td>
            </tr>
        `);
    }
});

// Global functions for export
function exportProductReport(format) {
    if (window.productReport) {
        window.productReport.exportReport(format);
    }
}

function printProductReport() {
    if (window.productReport) {
        window.productReport.printReport();
    }
}