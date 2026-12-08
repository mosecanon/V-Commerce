class ProductExpiryReport {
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
        this.loadExpiryReport();
    }
    
    preventDataTables() {
        const table = $('#productExpiryReportTable');
        table.removeClass('datatable dataTable');
        
        if ($.fn.DataTable && $.fn.DataTable.isDataTable('#productExpiryReportTable')) {
            const dataTable = $('#productExpiryReportTable').DataTable();
            dataTable.destroy(true);
        }
    }
    
    initializeEventListeners() {
        $('#productExpiryReportForm').off('submit').on('submit', (e) => {
            e.preventDefault();
            this.currentPage = 1;
            this.loadExpiryReport();
        });
        
        $('#expiryStatusFilter, #storeFilter, #categoryFilter, #brandFilter, #productFilter').off('change').on('change', () => {
            this.currentPage = 1;
            this.loadExpiryReport();
        });
        
        // Date range change
        $('#expiryDateRange').on('apply.daterangepicker', () => {
            this.currentPage = 1;
            this.loadExpiryReport();
        });
        
        $('#expiryDateRange').on('cancel.daterangepicker', () => {
            this.currentPage = 1;
            this.loadExpiryReport();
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
    
    async loadExpiryReport() {
        if (this.isLoading) return;
        
        if (this.currentRequest) {
            this.currentRequest.abort();
        }
        
        this.isLoading = true;
        this.showLoadingState();
        
        try {
            const filters = this.getFilters();
            
            this.currentRequest = $.ajax({
                url: 'api/reports/product_expiry_report.php',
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
                this.renderExpiryReport(response.data);
                this.updatePagination(response.pagination);
                this.updateSummary(response.summary);
            } else {
                this.showErrorState(response.message);
            }
            
        } catch (error) {
            if (error.statusText !== 'abort') {
                console.error('Error loading expiry report:', error);
                this.showErrorState('Failed to load expiry report data');
            }
        } finally {
            this.isLoading = false;
            this.currentRequest = null;
        }
    }
    
    getFilters() {
        const dateRange = $('#expiryDateRange').val();
        const expiryStatus = $('#expiryStatusFilter').val();
        const locationId = $('#storeFilter').val();
        const categoryId = $('#categoryFilter').val();
        const brandId = $('#brandFilter').val();
        const productId = $('#productFilter').val();
        
        let startDate = null;
        let endDate = null;
        
        if (dateRange) {
            const dates = dateRange.split(' - ');
            if (dates.length === 2) {
                startDate = moment(dates[0], 'DD/MM/YYYY').format('YYYY-MM-DD');
                endDate = moment(dates[1], 'DD/MM/YYYY').format('YYYY-MM-DD');
            }
        }
        
        const filters = {};
        
        if (startDate && endDate) {
            filters.start_date = startDate;
            filters.end_date = endDate;
        }
        
        if (expiryStatus && expiryStatus !== 'all') {
            filters.expiry_status = expiryStatus;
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
    
    getExpiryStatusClass(status) {
        switch (status) {
            case 'Expired': return 'bg-danger';
            case 'Expiring Soon': return 'bg-warning';
            case 'Future': return 'bg-success';
            case 'No Expiry Date': return 'bg-secondary';
            default: return 'bg-secondary';
        }
    }

    getExpiryStatusBadgeStyle(status) {
        switch (status) {
            case 'Expired': return 'background: #EF4444; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            case 'Expiring Soon': return 'background: #FE9F43; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            case 'Future': return 'background: #10B981; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            case 'No Expiry Date': return 'background: #6B7280; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px; display: inline-flex; align-items: center;';
            default: return 'background: #6B7280; color: #fff; font-weight: 600; padding: 6px 10px; border-radius: 6px;';
        }
    }

    getExpiryStatusTextStyle(status) {
        switch (status) {
            case 'Expired': return 'color: #DC2626; font-weight: 700;';
            case 'Expiring Soon': return 'color: #D97706; font-weight: 700;';
            case 'Future': return 'color: #059669; font-weight: 600;';
            default: return '';
        }
    }

    // Update the getExpiryStatusIcon method:
    getExpiryStatusIcon(status) {
        switch (status) {
            case 'Expired': return 'ti-alert-triangle';
            case 'Expiring Soon': return 'ti-clock';
            case 'Future': return 'ti-calendar-time';
            case 'No Expiry Date': return 'ti-calendar-off';
            default: return 'ti-calendar';
        }
    }

    // Update the updateSummary method:
    updateSummary(summary) {
        if (!summary) return;
        
        $('#expiredCount').next().find('p').text(this.formatNumber(summary.expired_count));
        $('#expiringSoonCount').next().find('p').text(this.formatNumber(summary.expiring_soon_count));
        $('#futureCount').next().find('p').text(this.formatNumber(summary.future_count));
        $('#noExpiryCount').next().find('p').text(this.formatNumber(summary.no_expiry_count));
        $('#totalStockCount').next().find('p').text(this.formatNumber(summary.total_stock));
    }

    // Update the renderExpiryReport method to handle "No Expiry Date":
    renderExpiryReport(data) {
        const tbody = $('#productExpiryReportTable tbody');
        
        if (!data || data.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="10" class="text-center py-4 text-muted">
                        <i class="ti ti-package-off me-2"></i>No expiry data found for the selected criteria
                    </td>
                </tr>
            `);
            return;
        }
        
        let html = '';
        
        data.forEach(product => {
            const daysUntilExpiry = parseInt(product.days_until_expiry);
            const statusClass = this.getExpiryStatusClass(product.expiry_status);
            const badgeStyle = this.getExpiryStatusBadgeStyle(product.expiry_status);
            const textStyle = this.getExpiryStatusTextStyle(product.expiry_status);
            const statusIcon = this.getExpiryStatusIcon(product.expiry_status);
            
            let daysText = 'N/A';
            if (product.expiry_status !== 'No Expiry Date') {
                daysText = daysUntilExpiry < 0 ? 
                    Math.abs(daysUntilExpiry) + ' days ago' : 
                    daysUntilExpiry + ' days';
            }
            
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
                    <td>${this.escapeHtml(product.location_name)}</td>
                    <td class="text-end">
                        <span class="fw-medium">${this.formatNumber(product.current_stock)}</span>
                        ${product.reserved_stock > 0 ? `<br><small class="text-warning">Reserved: ${product.reserved_stock}</small>` : ''}
                    </td>
                    <td>${product.manufactured_date ? this.formatDate(product.manufactured_date) : 'N/A'}</td>
                    <td>
                        ${product.expiry_date && product.expiry_date !== '0000-00-00' ? 
                            `<span style="${textStyle}">${this.formatDate(product.expiry_date)}</span>` : 
                            '<span class="text-muted">No expiry date</span>'
                        }
                    </td>
                    <td class="text-end">
                        ${product.expiry_status !== 'No Expiry Date' ? 
                            `<span class="badge" style="${badgeStyle}">${daysText}</span>` : 
                            '<span class="badge bg-secondary">N/A</span>'
                        }
                    </td>
                    <td>
                        <span class="badge" style="${badgeStyle}">
                            <i class="ti ${statusIcon} me-1"></i>${product.expiry_status}
                        </span>
                    </td>
                </tr>
            `;
        });
        
        tbody.html(html);
        this.initializeTooltips();
    }
    
    updatePagination(pagination) {
        const container = $('#expiryReportPagination');
        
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
                <a class="page-link" href="javascript:void(0)" onclick="expiryReport.changePage(${pagination.current_page - 1})">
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
                    <a class="page-link" href="javascript:void(0)" onclick="expiryReport.changePage(${i})">${i}</a>
                </li>
            `;
        }
        
        // Next button
        const nextDisabled = pagination.current_page === pagination.total_pages ? 'disabled' : '';
        html += `
            <li class="page-item ${nextDisabled}">
                <a class="page-link" href="javascript:void(0)" onclick="expiryReport.changePage(${pagination.current_page + 1})">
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
        this.loadExpiryReport();
        $('html, body').animate({ scrollTop: $('.card').offset().top - 20 }, 300);
    }
    
    updateSummary(summary) {
        if (!summary) return;
        
        $('#expiredCount').next().find('p').text(this.formatNumber(summary.expired_count));
        $('#expiringSoonCount').next().find('p').text(this.formatNumber(summary.expiring_soon_count));
        $('#futureCount').next().find('p').text(this.formatNumber(summary.future_count));
        $('#totalStockCount').next().find('p').text(this.formatNumber(summary.total_stock));
    }
    
    showLoadingState() {
        const tbody = $('#productExpiryReportTable tbody');
        tbody.html(`
            <tr>
                <td colspan="10" class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 mb-0 text-muted">Loading expiry report...</p>
                </td>
            </tr>
        `);
    }
    
    showErrorState(message) {
        const tbody = $('#productExpiryReportTable tbody');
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
        return parseInt(num || 0).toLocaleString();
    }
    
    formatDate(dateString) {
        if (!dateString) return 'N/A';
        return moment(dateString).format('DD MMM YYYY');
    }
    
    exportReport(format) {
        const filters = this.getFilters();
        
        try {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'api/reports/export_expiry_report.php';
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

// Initialize expiry report
$(document).ready(function() {
    try {
        if (window.expiryReport) {
            console.warn('ProductExpiryReport already initialized');
            return;
        }
        
        window.expiryReport = new ProductExpiryReport();
        
        // Initialize date range picker
        if ($('#expiryDateRange').length && typeof moment !== 'undefined') {
            $('#expiryDateRange').daterangepicker({
                opens: 'left',
                locale: {
                    format: 'DD/MM/YYYY'
                },
                ranges: {
                    'Next 7 Days': [moment(), moment().add(6, 'days')],
                    'Next 30 Days': [moment(), moment().add(29, 'days')],
                    'Next 90 Days': [moment(), moment().add(89, 'days')],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Next Month': [moment().add(1, 'month').startOf('month'), moment().add(1, 'month').endOf('month')]
                }
            });

            $('#expiryDateRange').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate.format('DD/MM/YYYY'));
            });

            $('#expiryDateRange').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });
        }
        
    } catch (error) {
        console.error('Failed to initialize ProductExpiryReport:', error);
        $('#productExpiryReportTable tbody').html(`
            <tr>
                <td colspan="10" class="text-center py-4 text-danger">
                    <i class="ti ti-alert-circle me-2"></i>Failed to initialize report
                </td>
            </tr>
        `);
    }
});

// Global functions for export
function exportExpiryReport(format) {
    if (window.expiryReport) {
        window.expiryReport.exportReport(format);
    }
}

function printExpiryReport() {
    if (window.expiryReport) {
        window.expiryReport.printReport();
    }
}