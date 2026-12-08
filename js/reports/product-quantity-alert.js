class QuantityAlertReport {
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
        this.loadQuantityAlertReport();
    }
    
    preventDataTables() {
        const table = $('#quantityAlertReportTable');
        table.removeClass('datatable dataTable');
        
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#quantityAlertReportTable')) {
            const dataTable = $('#quantityAlertReportTable').DataTable();
            dataTable.destroy(true);
        }
    }
    
    initializeEventListeners() {
        $('#quantityAlertReportForm').off('submit').on('submit', (e) => {
            e.preventDefault();
            this.currentPage = 1;
            this.loadQuantityAlertReport();
        });
        
        $('#alertStatusFilter, #storeFilter, #categoryFilter, #brandFilter, #productFilter').off('change').on('change', () => {
            this.currentPage = 1;
            this.loadQuantityAlertReport();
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
    }
    
    setDefaultFilterOptions() {
        $('#storeFilter').html('<option value="all">All Stores</option>');
        $('#categoryFilter').html('<option value="all">All Categories</option>');
        $('#brandFilter').html('<option value="all">All Brands</option>');
        $('#productFilter').html('<option value="all">All Products</option>');
    }
    
    async loadQuantityAlertReport() {
        if (this.isLoading) return;
        
        if (this.currentRequest) {
            this.currentRequest.abort();
        }
        
        this.isLoading = true;
        this.showLoadingState();
        
        try {
            const filters = this.getFilters();
            
            this.currentRequest = $.ajax({
                url: 'api/reports/quantity_alert_report.php',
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
                this.renderQuantityAlertReport(response.data);
                this.updatePagination(response.pagination);
                this.updateSummary(response.summary);
            } else {
                this.showErrorState(response.message);
            }
            
        } catch (error) {
            if (error.statusText !== 'abort') {
                console.error('Error loading quantity alert report:', error);
                this.showErrorState('Failed to load quantity alert report data');
            }
        } finally {
            this.isLoading = false;
            this.currentRequest = null;
        }
    }
    
    getFilters() {
        const alertStatus = $('#alertStatusFilter').val();
        const locationId = $('#storeFilter').val();
        const categoryId = $('#categoryFilter').val();
        const brandId = $('#brandFilter').val();
        const productId = $('#productFilter').val();
        
        const filters = {};
        
        if (alertStatus && alertStatus !== 'all') {
            filters.alert_status = alertStatus;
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
    
    renderQuantityAlertReport(data) {
        const tbody = $('#quantityAlertReportTable tbody');
        
        if (!data || data.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="10" class="text-center py-4 text-muted">
                        <i class="ti ti-package-off me-2"></i>No quantity alert data found for the selected criteria
                    </td>
                </tr>
            `);
            return;
        }
        
        let html = '';
        
        data.forEach(product => {
            const imageUrl = this.getProductImage(product.images);
            const statusClass = this.getStockStatusClass(product.stock_status);
            const statusIcon = this.getStockStatusIcon(product.stock_status);
            
            html += `
                <tr>
                    <td class="fw-medium">${this.escapeHtml(product.sku)}</td>
                    <td>
                        <div class="d-flex align-items-center">
                            <div>
                                <p class="mb-1 fw-medium text-dark">${this.escapeHtml(product.name)}</p>
                                <small class="text-muted">${product.brand_name}</small>
                            </div>
                        </div>
                    </td>
                    <td>${this.escapeHtml(product.category_name)}</td>
                    <td>${this.escapeHtml(product.brand_name)}</td>
                    <td>
                        <span class="fw-medium">${this.escapeHtml(product.location_name)}</span>
                        <br>
                        <small class="text-muted">${product.location_type}</small>
                    </td>
                    <td class="text-end">
                        <span class="fw-bold ${this.getStockQuantityClass(product.current_stock, product.effective_reorder_level)}">
                            ${this.formatNumber(product.current_stock)}
                        </span>
                        ${product.reserved > 0 || product.allocated > 0 ? `
                            <br>
                            <small class="text-muted">
                                ${product.reserved > 0 ? `Reserved: ${product.reserved}` : ''}
                                ${product.allocated > 0 ? `Allocated: ${product.allocated}` : ''}
                            </small>
                        ` : ''}
                    </td>
                    <td class="text-end">
                        <span class="fw-medium">${this.formatNumber(product.available_stock)}</span>
                    </td>
                    <td class="text-end">
                        <span class="text-muted">${this.formatNumber(product.effective_reorder_level)}</span>
                    </td>
                    <td>
                        <span class="badge" style="${this.getStockStatusBadgeStyle(product.stock_status)}">
                            <i class="ti ${statusIcon} me-1"></i>${product.stock_status}
                        </span>
                    </td>
                    <td class="text-end">
                        <span class="fw-medium text-success">${this.formatCurrency(product.stock_value)}</span>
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
    
    getStockStatusBadgeStyle(status) {
        switch (status) {
            case 'Out of Stock': return 'background: #EF4444; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            case 'Below Reorder Level': return 'background: #FE9F43; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            case 'Low Stock': return 'background: #176FB8; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            case 'Normal Stock': return 'background: #10B981; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            default: return 'background: #6B7280; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px;';
        }
    }

    getStockStatusClass(status) {
        switch (status) {
            case 'Out of Stock': return 'bg-danger';
            case 'Below Reorder Level': return 'bg-warning';
            case 'Low Stock': return 'bg-info';
            case 'Normal Stock': return 'bg-success';
            default: return 'bg-secondary';
        }
    }
    
    getStockStatusIcon(status) {
        switch (status) {
            case 'Out of Stock': return 'ti-package-off';
            case 'Below Reorder Level': return 'ti-alert-triangle';
            case 'Low Stock': return 'ti-clock';
            case 'Normal Stock': return 'ti-package';
            default: return 'ti-package';
        }
    }
    
    getStockQuantityClass(currentStock, reorderLevel) {
        if (currentStock <= 0) return 'text-danger';
        if (currentStock <= reorderLevel) return 'text-warning';
        if (currentStock <= (reorderLevel * 1.5)) return 'text-info';
        return 'text-success';
    }
    
    updatePagination(pagination) {
        const container = $('#quantityAlertPagination');
        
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
                <a class="page-link" href="javascript:void(0)" onclick="quantityAlertReport.changePage(${pagination.current_page - 1})">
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
                    <a class="page-link" href="javascript:void(0)" onclick="quantityAlertReport.changePage(${i})">${i}</a>
                </li>
            `;
        }
        
        // Next button
        const nextDisabled = pagination.current_page === pagination.total_pages ? 'disabled' : '';
        html += `
            <li class="page-item ${nextDisabled}">
                <a class="page-link" href="javascript:void(0)" onclick="quantityAlertReport.changePage(${pagination.current_page + 1})">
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
        this.loadQuantityAlertReport();
        $('html, body').animate({ scrollTop: $('.card').offset().top - 20 }, 300);
    }
    
    updateSummary(summary) {
        if (!summary) return;
        
        $('#outOfStockCount').text(this.formatNumber(summary.out_of_stock_count));
        $('#belowReorderCount').text(this.formatNumber(summary.below_reorder_count));
        $('#lowStockCount').text(this.formatNumber(summary.low_stock_count));
        $('#totalItemsCount').text(this.formatNumber(summary.total_items));
    }
    
    showLoadingState() {
        const tbody = $('#quantityAlertReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="10" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0 text-muted">Loading quantity alert report...</p>
                </td>
            </tr>
        `);
    }
    
    showErrorState(message) {
        const tbody = $('#quantityAlertReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="10" class="text-center py-4 text-danger">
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
        return parseFloat(num || 0).toLocaleString('en-KE', {
            minimumFractionDigits: 0,
            maximumFractionDigits: 2
        });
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
            form.action = 'api/reports/export_quantity_alert_report.php';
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

// Initialize quantity alert report
$(document).ready(function() {
    try {
        if (window.quantityAlertReport) {
            console.warn('QuantityAlertReport already initialized');
            return;
        }
        
        window.quantityAlertReport = new QuantityAlertReport();
        
    } catch (error) {
        console.error('Failed to initialize QuantityAlertReport:', error);
        $('#quantityAlertReportTable tbody').html(`
            <tr>
                <td colspan="10" class="text-center py-4 text-danger">
                    <i class="ti ti-alert-circle me-2"></i>Failed to initialize report
                </td>
            </tr>
        `);
    }
});

// Global functions for export
function exportQuantityAlertReport(format) {
    if (window.quantityAlertReport) {
        window.quantityAlertReport.exportReport(format);
    }
}

function printQuantityAlertReport() {
    if (window.quantityAlertReport) {
        window.quantityAlertReport.printReport();
    }
}