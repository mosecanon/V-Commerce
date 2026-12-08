/**
 * Products Manager Class
 * With:
 *  - Request-token race protection (no stale responses)
 *  - Cache-busting `_t` param + `cache: 'no-store'` on every fetch
 *  - Pagination applied BEFORE render (page state stays in sync)
 *  - Predis-friendly server contract (works with api/products/products_list.php)
 */
class ProductsManager {
    constructor() {
        this.filters = {
            search: '',
            category: '',
            brand: '',
            created_by: '',
            status: '1'
        };
        this.selectedProducts = [];
        this.isExporting = false;
        this.isLoading = false;
        this.allProducts = [];

        this.pagination = {
            current_page: 1,
            per_page: 50,
            total_items: 0,
            total_pages: 0,
            has_next: false,
            has_prev: false
        };

        // Request-token (for ignoring stale AJAX/fetch responses)
        this._reqSeq = 0;
        this._currentReqId = 0;

        this.importStep = 1;
        this.selectedFile = null;
        this.previewData = [];

        this.init();
    }

    init() {
        this.bindEvents();
        this.loadProducts();
        this.loadFilterOptions();
        this.setupImportModal();
        this.initDeleteModal();
    }

    // =========================================================
    //  DELETE
    // =========================================================
    initDeleteModal() {
        $(document).on('click', '.btn-delete-product', (e) => {
            e.preventDefault();
            const productId = $(e.currentTarget).data('id');
            const $row = $(e.currentTarget).closest('tr');
            const productName = $row.find('td:eq(2)').text().trim();

            $('#deleteProductId').val(productId);
            $('#deleteProductName').text(productName);
            $('#deletePassword').val('');
            $('#deleteError').hide();
            $('#deleteProductModal').modal('show');

            setTimeout(() => $('#deletePassword').focus(), 500);
        });

        $('#confirmDeleteBtn').on('click', () => {
            this.deleteProductWithPassword();
        });

        $('#deletePassword').on('keypress', (e) => {
            if (e.which === 13) {
                e.preventDefault();
                this.deleteProductWithPassword();
            }
        });

        $('#toggleDeletePassword').on('click', function () {
            const $input = $('#deletePassword');
            const $icon = $(this).find('i');
            if ($input.attr('type') === 'password') {
                $input.attr('type', 'text');
                $icon.removeClass('feather-eye').addClass('feather-eye-off');
            } else {
                $input.attr('type', 'password');
                $icon.removeClass('feather-eye-off').addClass('feather-eye');
            }
        });

        $('#deleteProductModal').on('hidden.bs.modal', () => {
            $('#deletePassword').val('');
            $('#deleteError').hide();
        });
    }

    async deleteProductWithPassword() {
        const productId = $('#deleteProductId').val();
        const password = $('#deletePassword').val();

        if (!password) {
            $('#deleteError').text('Please enter your password.').show();
            return;
        }

        const $btn = $('#confirmDeleteBtn');
        const originalText = $btn.text();
        $btn.prop('disabled', true).html(
            '<span class="spinner-border spinner-border-sm me-2"></span> Verifying...'
        );
        $('#deleteError').hide();

        try {
            const response = await fetch('api/products/delete_product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: productId, password: password })
            });

            const data = await response.json();
            $btn.prop('disabled', false).text(originalText);

            if (data.success) {
                $('#deleteProductModal').modal('hide');
                this.showToast('success', data.message || 'Product deleted successfully');
                this.loadProducts();
            } else {
                $('#deleteError').text(data.error || 'Failed to delete product').show();
                $('#deletePassword').val('').focus();
            }
        } catch (error) {
            console.error('Delete error:', error);
            $btn.prop('disabled', false).text(originalText);
            $('#deleteError').text('Failed to delete product: ' + error.message).show();
        }
    }

    // =========================================================
    //  EVENTS
    // =========================================================
    bindEvents() {
        // ---- Search (debounced) ----
        let searchTimeout;
        $(document).on('input', '.product-search', function () {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                const searchValue = $(this).val().trim();
                if (window.productsManager) {
                    window.productsManager.filters.search = searchValue;
                    window.productsManager.resetToFirstPage();
                    window.productsManager.loadProducts();
                }
            }, 500);
        });

        // ---- Category filter ----
        $(document).on('click', '#filter-category .dropdown-item', function (e) {
            e.preventDefault();
            const categoryId = $(this).data('id') || '';

            $('#filter-category .dropdown-item').removeClass('active');
            $(this).addClass('active');
            const text = categoryId === '' ? 'Category' : $(this).text().trim();
            $('#filter-category').prev('.dropdown-toggle').text(text);

            if (window.productsManager) {
                window.productsManager.filters.category = categoryId;
                window.productsManager.resetToFirstPage();
                window.productsManager.loadProducts();
            }
        });

        // ---- Brand filter ----
        $(document).on('click', '#filter-brand .dropdown-item', function (e) {
            e.preventDefault();
            const brandId = $(this).data('id') || '';

            $('#filter-brand .dropdown-item').removeClass('active');
            $(this).addClass('active');
            const text = brandId === '' ? 'Brand' : $(this).text().trim();
            $('#filter-brand').prev('.dropdown-toggle').text(text);

            if (window.productsManager) {
                window.productsManager.filters.brand = brandId;
                window.productsManager.resetToFirstPage();
                window.productsManager.loadProducts();
            }
        });

        // ---- Created By filter ----
        $(document).on('click', '#filter-createdby .dropdown-item', function (e) {
            e.preventDefault();
            const userId = $(this).data('id') || '';

            $('#filter-createdby .dropdown-item').removeClass('active');
            $(this).addClass('active');
            const text = userId === '' ? 'Created By' : $(this).text().trim();
            $('#filter-createdby').prev('.dropdown-toggle').text(text);

            if (window.productsManager) {
                window.productsManager.filters.created_by = userId;
                window.productsManager.resetToFirstPage();
                window.productsManager.loadProducts();
            }
        });

        // ---- Export ----
        $(document).on('click', '.export-products-btn', function (e) {
            e.preventDefault();
            if (window.productsManager && !window.productsManager.isExporting) {
                window.productsManager.exportToExcel();
            }
        });

        // ---- Select all ----
        $(document).on('change', '#select-all', function () {
            const isChecked = $(this).is(':checked');
            $('.product-checkbox').prop('checked', isChecked);
            if (window.productsManager) {
                window.productsManager.updateSelectedProducts();
            }
        });

        // ---- Individual checkbox ----
        $(document).on('change', '.product-checkbox', function () {
            if (window.productsManager) {
                window.productsManager.updateSelectedProducts();
                window.productsManager.updateExportButtonText();
            }
        });

        // ---- Load more (append next page) ----
        $(document).on('click', '.load-more-btn', function (e) {
            e.preventDefault();
            if (window.productsManager &&
                !window.productsManager.isLoading &&
                window.productsManager.pagination.has_next) {
                window.productsManager.loadMoreProducts();
            }
        });

        // ---- Previous page ----
        $(document).on('click', '.load-page-btn', function (e) {
            e.preventDefault();
            const page = $(this).data('page');
            if (window.productsManager &&
                page &&
                page !== window.productsManager.pagination.current_page) {
                window.productsManager.pagination.current_page = page;
                window.productsManager.loadProducts();
            }
        });
    }

    resetToFirstPage() {
        this.pagination.current_page = 1;
        this.allProducts = [];
        this.selectedProducts = [];
        $('#select-all').prop('checked', false);
    }

    // =========================================================
    //  LOAD PRODUCTS — race-safe + cache-busted
    // =========================================================
    async loadProducts(append = false) {
        // Each call gets its own id; only the latest one is allowed to render
        const myReqId = ++this._reqSeq;
        this._currentReqId = myReqId;

        this.isLoading = true;
        if (append) {
            this.showLoadingMore();
        } else {
            this.showLoading();
        }

        try {
            const params = new URLSearchParams({
                page: this.pagination.current_page,
                per_page: this.pagination.per_page,
                _t: Date.now()                     // cache-buster
            });

            Object.keys(this.filters).forEach((key) => {
                const v = this.filters[key];
                if (v !== null && v !== '' && v !== undefined) {
                    params.append(key, v);
                }
            });

            const apiUrl = `api/products/products_list.php?${params.toString()}`;

            const response = await fetch(apiUrl, { cache: 'no-store' });
            const data = await response.json();

            // Stale response? A newer request already took over.
            if (myReqId !== this._currentReqId) return;

            if (data.success) {
                // Apply pagination BEFORE rendering
                this.pagination = data.pagination;

                if (append) {
                    this.appendProducts(data.data);
                } else {
                    this.allProducts = data.data;
                    this.renderProducts(data.data);
                }

                this.updatePagination();
                this.updateExportButtonText();
            } else {
                this.showError(data.error || 'Failed to load products');
            }
        } catch (error) {
            if (myReqId !== this._currentReqId) return;
            this.showError('Network error occurred: ' + error.message);
        } finally {
            if (myReqId === this._currentReqId) {
                this.isLoading = false;
                this.hideLoading();
                if (append) {
                    this.hideLoadingMore();
                }
            }
        }
    }

    // =========================================================
    //  RENDER
    // =========================================================
    renderProducts(products) {
        const tbody = $('#productsTableBody');
        tbody.empty();

        if (!products || products.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="9" class="text-center text-muted py-4">
                        <i class="feather-package" style="font-size: 2rem; opacity: 0.5;"></i>
                        <p class="mt-2">No products found</p>
                        ${this.filters.search || this.filters.category || this.filters.brand || this.filters.created_by
                            ? '<small>Try adjusting your search or filters</small>' : ''}
                    </td>
                </tr>
            `);
            this.updatePagination();
            return;
        }

        this.appendProducts(products, tbody);
    }

    appendProducts(products, tbody = null) {
        if (!tbody) tbody = $('#productsTableBody');

        const fragment = document.createDocumentFragment();

        products.forEach((product) => {
            const isSelected = this.selectedProducts.includes(String(product.id));
            const price = parseFloat(product.price || 0);
            const formattedPrice = price.toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });

            const row = document.createElement('tr');
            row.innerHTML = `
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" value="${product.id}" class="product-checkbox" ${isSelected ? 'checked' : ''}>
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td><code>${this.escapeHtml(product.sku)}</code></td>
                <td>
                    <div class="d-flex align-items-center">
                        <div>
                            <a href="product-details.php?product_id=${product.id}" class="text-gray-9">
                                ${this.escapeHtml(product.name)}
                            </a>
                            ${product.description
                                ? `<small class="text-muted d-block">${this.escapeHtml(product.description.substring(0, 50))}${product.description.length > 50 ? '...' : ''}</small>`
                                : ''}
                        </div>
                    </div>
                </td>
                <td>${this.escapeHtml(product.category_name || 'Uncategorized')}</td>
                <td>${this.escapeHtml(product.subcategory_name || ' ')}</td>
                <td>${this.escapeHtml(product.brand_name || 'No Brand')}</td>
                <td class="text-end">${formattedPrice}</td>
                <td>${this.escapeHtml(product.unit || 'pcs')}</td>
                <td>
                    <div class="d-flex align-items-center">
                        <div class="avatar avatar-xs me-2">
                            <i class="fa fa-user" style="font-size: 14px; line-height: 1;"></i>
                        </div>
                        <span>${this.escapeHtml(product.created_by_name || 'Unknown')}</span>
                    </div>
                </td>
                <td class="action-table-data">
                    <div class="edit-delete-action">
                        <a class="me-2 p-2" href="product-details/${product.slug}" title="View">
                            <i data-feather="eye" class="feather-eye"></i>
                        </a>
                        <a class="me-2 p-2" href="edit-product/${product.slug}" title="Edit">
                            <i data-feather="edit" class="feather-edit"></i>
                        </a>
                        <a class="p-2 btn-delete-product" href="javascript:void(0);"
                           data-id="${product.id}" title="Delete">
                            <i data-feather="trash-2" class="feather-trash-2"></i>
                        </a>
                    </div>
                </td>
            `;

            fragment.appendChild(row);
        });

        tbody.append(fragment);

        // Update select-all checkbox state
        const totalCheckboxes = $('.product-checkbox').length;
        const checkedCheckboxes = $('.product-checkbox:checked').length;
        $('#select-all').prop('checked', totalCheckboxes > 0 && totalCheckboxes === checkedCheckboxes);

        // Refresh feather icons
        if (typeof feather !== 'undefined') {
            feather.replace();
        }
    }

    async loadMoreProducts() {
        if (this.pagination.has_next) {
            this.pagination.current_page++;
            await this.loadProducts(true);
        }
    }

    // =========================================================
    //  FILTER OPTIONS
    // =========================================================
    async loadFilterOptions() {
        try {
            const response = await fetch('api/products/get_filters.php', { cache: 'no-store' });
            const data = await response.json();

            if (data.success) {
                this.renderFilterOptions(data.data);
            }
        } catch (error) {
            console.warn('Failed to load filter options:', error);
        }
    }

    renderFilterOptions(data) {
        // Categories
        const categoryMenu = $('#filter-category');
        categoryMenu.empty();
        categoryMenu.append('<li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Categories</a></li>');
        if (data.categories) {
            data.categories.forEach(category => {
                categoryMenu.append(`<li><a href="javascript:void(0);" class="dropdown-item" data-id="${category.id}">${this.escapeHtml(category.name)}</a></li>`);
            });
        }

        // Brands
        const brandMenu = $('#filter-brand');
        brandMenu.empty();
        brandMenu.append('<li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Brands</a></li>');
        if (data.brands) {
            data.brands.forEach(brand => {
                brandMenu.append(`<li><a href="javascript:void(0);" class="dropdown-item" data-id="${brand.id}">${this.escapeHtml(brand.name)}</a></li>`);
            });
        }

        // Users
        const userMenu = $('#filter-createdby');
        userMenu.empty();
        userMenu.append('<li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Users</a></li>');
        if (data.users) {
            data.users.forEach(user => {
                userMenu.append(`<li><a href="javascript:void(0);" class="dropdown-item" data-id="${user.id}">${this.escapeHtml(user.name)}</a></li>`);
            });
        }
    }

    // =========================================================
    //  LOADING UI
    // =========================================================
    showLoading() {
        const tbody = $('#productsTableBody');
        if (tbody.find('.loading-row').length === 0) {
            tbody.html(`
                <tr class="loading-row">
                    <td colspan="9" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <span class="ms-2">Loading products...</span>
                    </td>
                </tr>
            `);
        }
    }

    hideLoading() {
        $('#productsTableBody .loading-row').remove();
    }

    showLoadingMore() {
        const loadMoreBtn = $('.load-more-btn');
        if (loadMoreBtn.length) {
            loadMoreBtn.prop('disabled', true).html(`
                <span class="spinner-border spinner-border-sm text-light me-2"></span>
                Loading...
            `);
        }
    }

    hideLoadingMore() {
        const loadMoreBtn = $('.load-more-btn');
        if (loadMoreBtn.length) {
            loadMoreBtn.prop('disabled', false).html('Next <i class="feather-chevron-right"></i>');
        }
    }

    // =========================================================
    //  PAGINATION
    // =========================================================
    updatePagination() {
        $('.pagination-container').remove();

        if (this.pagination.total_items > 0) {
            const showingStart = ((this.pagination.current_page - 1) * this.pagination.per_page) + 1;
            const showingEnd = Math.min(
                this.pagination.current_page * this.pagination.per_page,
                this.pagination.total_items
            );

            let html = `
                <div class="pagination-container mt-3 p-3 border-top">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                        <div class="text-muted mb-2 mb-md-0">
                            Showing ${showingStart.toLocaleString()} to ${showingEnd.toLocaleString()}
                            of ${this.pagination.total_items.toLocaleString()} products
                        </div>
                        <div class="d-flex align-items-center gap-2">
            `;

            if (this.pagination.has_prev) {
                html += `
                    <button class="btn btn-outline-primary btn-sm load-page-btn" data-page="${this.pagination.current_page - 1}">
                        <i class="feather-chevron-left"></i> Previous
                    </button>
                `;
            }

            html += `
                <span class="badge bg-primary">Page ${this.pagination.current_page} of ${this.pagination.total_pages}</span>
            `;

            if (this.pagination.has_next) {
                html += `
                    <button class="btn btn-primary btn-sm load-more-btn">
                        Next <i class="feather-chevron-right"></i>
                    </button>
                `;
            }

            html += `
                        </div>
                    </div>
                </div>
            `;

            $('.card-body').append(html);
        }
    }

    // =========================================================
    //  ERROR UI
    // =========================================================
    showError(message) {
        const tbody = $('#productsTableBody');
        tbody.html(`
            <tr>
                <td colspan="9" class="text-center text-danger py-4">
                    <i class="feather-alert-circle" style="font-size: 2rem;"></i>
                    <p class="mt-2">${this.escapeHtml(message)}</p>
                    <button class="btn btn-outline-primary btn-sm mt-2" onclick="window.productsManager.loadProducts()">
                        <i class="feather-refresh-cw me-1"></i> Try Again
                    </button>
                </td>
            </tr>
        `);
    }

    // =========================================================
    //  SELECTION
    // =========================================================
    updateSelectedProducts() {
        this.selectedProducts = [];
        $('.product-checkbox:checked').each((index, checkbox) => {
            const productId = $(checkbox).val();
            if (productId) {
                this.selectedProducts.push(productId);
            }
        });
    }

    updateExportButtonText() {
        if (this.isExporting) return;

        const exportBtn = $('.export-products-btn');
        const totalSelected = this.selectedProducts.length;
        const totalFiltered = this.pagination.total_items;
        const hasFilters = Object.values(this.filters).some(val => val !== '' && val !== '1');

        let buttonText = 'Export Products';

        if (totalSelected > 0) {
            buttonText = `Export Selected (${totalSelected})`;
        } else if (hasFilters && totalFiltered > 0) {
            buttonText = `Export Filtered (${totalFiltered.toLocaleString()})`;
        } else if (totalFiltered > 0) {
            buttonText = `Export All (${totalFiltered.toLocaleString()})`;
        }

        exportBtn.html(`
            <img src="assets/img/icons/excel.svg" alt="Excel" style="width: 20px; height: 20px; margin-right: 5px;">
            ${buttonText}
        `);
    }

    // =========================================================
    //  EXPORT
    // =========================================================
    async exportToExcel() {
        if (this.isExporting) return;

        this.isExporting = true;
        const exportBtn = $('.export-products-btn');
        const originalHtml = exportBtn.html();

        exportBtn.prop('disabled', true).html(`
            <span class="spinner-border spinner-border-sm text-light me-2"></span>
            Preparing export...
        `);

        let exportScope = 'all';
        let rowCount = this.pagination.total_items;

        if (this.selectedProducts.length > 0) {
            exportScope = 'selected';
            rowCount = this.selectedProducts.length;
        } else if (Object.values(this.filters).some(val => val !== '' && val !== '1')) {
            exportScope = 'filtered';
            rowCount = this.pagination.total_items;
        }

        if (rowCount > 5000) {
            const proceed = confirm(
                `You are about to export ${rowCount.toLocaleString()} products. This may take a while. Continue?`
            );
            if (!proceed) {
                this.isExporting = false;
                exportBtn.prop('disabled', false);
                this.updateExportButtonText();
                return;
            }
        }

        const params = new URLSearchParams({
            action: 'export_excel',
            export_scope: exportScope,
            total_count: rowCount,
            _t: Date.now()
        });

        Object.keys(this.filters).forEach(key => {
            const v = this.filters[key];
            if (v !== null && v !== '' && v !== undefined && v !== '1') {
                params.append(key, v);
            }
        });

        if (this.selectedProducts.length > 0) {
            params.append('selected_ids', this.selectedProducts.join(','));
        }

        const iframe = document.createElement('iframe');
        iframe.style.display = 'none';
        iframe.src = `api/products/export_products.php?${params.toString()}`;
        document.body.appendChild(iframe);

        setTimeout(() => {
            this.isExporting = false;
            exportBtn.prop('disabled', false);
            this.updateExportButtonText();
            if (document.body.contains(iframe)) {
                document.body.removeChild(iframe);
            }
        }, 5000);
    }

    // =========================================================
    //  IMPORT
    // =========================================================
    setupImportModal() {
        $('#downloadTemplateBtn').on('click', () => {
            const iframe = document.createElement('iframe');
            iframe.style.display = 'none';
            iframe.src = 'api/products/download_template.php';
            document.body.appendChild(iframe);
            setTimeout(() => this.goToStep(2), 1000);
        });

        $('#skipToUploadBtn').on('click', () => {
            this.goToStep(2);
        });

        $('#productsFile').on('change', (e) => {
            this.handleFileSelect(e.target.files[0]);
        });

        $('#removeFileBtn').on('click', () => {
            this.selectedFile = null;
            $('#productsFile').val('');
            $('#filePreview').addClass('d-none');
            $('#nextStepBtn').hide();
        });

        $('#prevStepBtn').on('click', () => {
            this.goToStep(this.importStep - 1);
        });

        $('#nextStepBtn').on('click', () => {
            this.goToStep(this.importStep + 1);
        });

        $('#startImportBtn').on('click', () => {
            this.startImport();
        });

        $('#doneBtn').on('click', () => {
            $('#importProductsModal').modal('hide');
            this.resetImportModal();
            this.loadProducts();
        });

        $('#cancelBtn').on('click', () => {
            this.resetImportModal();
        });

        $('#importProductsModal').on('hidden.bs.modal', () => {
            this.resetImportModal();
        });
    }

    async handleFileSelect(file) {
        if (!file) return;

        const validExtensions = ['.xls', '.xlsx', '.csv'];
        const fileExtension = file.name.substring(file.name.lastIndexOf('.')).toLowerCase();

        if (!validExtensions.includes(fileExtension)) {
            this.showToast('error', 'Invalid file type. Please upload Excel (.xls, .xlsx) or CSV file.');
            return;
        }

        if (file.size > 10 * 1024 * 1024) {
            this.showToast('error', 'File size too large. Maximum size is 10MB.');
            return;
        }

        this.selectedFile = file;
        $('#fileName').text(file.name);
        $('#fileSize').text(this.formatFileSize(file.size));
        $('#filePreview').removeClass('d-none');
        $('#nextStepBtn').show();
        this.goToStep(3);

        try {
            const formData = new FormData();
            formData.append('file', file);
            formData.append('action', 'preview');
            formData.append('tenant_id', this.getTenantId());

            $('#importSummary').html(`
                <div class="text-center py-3">
                    <div class="spinner-border spinner-border-sm text-primary"></div>
                    <p class="mt-2 text-muted">Processing file preview...</p>
                </div>
            `);

            const response = await fetch('api/products/import_products.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (data.success) {
                this.previewData = data.data || [];
                this.renderPreview();

                $('#importSummary').html(`
                    <div class="alert alert-info">
                        <strong><i class="feather-check-circle me-2"></i>File Preview Summary:</strong><br>
                        • Total rows: <strong>${data.total_rows}</strong><br>
                        • Valid rows: <strong>${data.valid_rows}</strong><br>
                        • New products: <strong>${data.import_count}</strong><br>
                        • Updates: <strong>${data.update_count}</strong>
                    </div>
                `);

                if (data.valid_rows > 0) {
                    $('#nextStepBtn').hide();
                    $('#startImportBtn').show();
                } else {
                    $('#startImportBtn').hide();
                    this.showToast('warning', 'No valid rows found in the file.');
                }
            } else {
                this.showToast('error', data.error || 'Failed to preview file');
                $('#startImportBtn').hide();
            }
        } catch (error) {
            this.showToast('error', 'Failed to process file: ' + error.message);
        }
    }

    renderPreview() {
        const tbody = $('#previewTableBody');
        tbody.empty();

        if (!this.previewData || this.previewData.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="5" class="text-center text-muted py-4">No preview data available</td>
                </tr>
            `);
            return;
        }

        const previewRows = this.previewData.slice(0, 5);
        previewRows.forEach((row) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>${this.escapeHtml(row.sku || row[0] || '')}</td>
                <td>${this.escapeHtml(row.name || row[1] || '')}</td>
                <td>${this.escapeHtml(row.category || row[2] || '')}</td>
                <td>${parseFloat(row.price || row[3] || 0).toFixed(2)}</td>
                <td>${row.quantity || row[4] || 0}</td>
            `;
            tbody.append(tr);
        });

        if (this.previewData.length > 5) {
            tbody.append(`<tr><td colspan="5" class="text-center text-muted">
                ... and ${this.previewData.length - 5} more rows
            </td></tr>`);
        }
    }

    async startImport() {
        if (!this.selectedFile) {
            this.showToast('error', 'No file selected');
            return;
        }

        this.goToStep(4);

        const formData = new FormData();
        formData.append('file', this.selectedFile);
        formData.append('action', 'import');
        formData.append('update_existing', $('#updateExisting').is(':checked') ? '1' : '0');
        formData.append('skip_invalid', $('#skipInvalid').is(':checked') ? '1' : '0');
        formData.append('tenant_id', this.getTenantId());

        try {
            $('#importProgressBar').css('width', '10%').text('10%');
            $('#importStatus').text('Uploading file...');

            const response = await fetch('api/products/import_products.php', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            $('#importProgressBar').css('width', '60%').text('60%');
            $('#importStatus').text('Processing data...');

            await new Promise(resolve => setTimeout(resolve, 500));

            if (data.success) {
                $('#importProgressBar').css('width', '100%').text('100%');
                $('#importSpinner').removeClass('spinner-border').addClass('feather-check-circle text-success');
                $('#importStatus').text('Import completed successfully!');

                $('#importStats').html(`
                    <div class="alert alert-success">
                        <strong>Import Results:</strong><br>
                        • Imported: <strong>${data.imported_count || 0}</strong><br>
                        • Updated: <strong>${data.updated_count || 0}</strong><br>
                        • Skipped: <strong>${data.skipped_count || 0}</strong>
                    </div>
                `);

                $('#startImportBtn').hide();
                $('#doneBtn').show();
            } else {
                $('#importSpinner').removeClass('spinner-border').addClass('feather-x-circle text-danger');
                $('#importStatus').text('Import failed!');
                $('#importStats').html(`<div class="alert alert-danger">${data.error || 'Import failed'}</div>`);
                this.showToast('error', data.error || 'Import failed');
            }
        } catch (error) {
            $('#importSpinner').removeClass('spinner-border').addClass('feather-x-circle text-danger');
            $('#importStatus').text('Import failed!');
            $('#importStats').html(`<div class="alert alert-danger">${error.message}</div>`);
            this.showToast('error', 'Import failed: ' + error.message);
        }
    }

    goToStep(step) {
        this.importStep = step;
        $('.step-content').removeClass('active');
        $(`#step${step}`).addClass('active');

        $('#prevStepBtn').toggle(step > 1 && step < 4);
        $('#nextStepBtn').toggle(step === 1 || step === 2);
        $('#startImportBtn').toggle(step === 3);
        $('#doneBtn').toggle(step === 4);
        $('#cancelBtn').toggle(step < 4);

        if (step === 2 && !this.selectedFile) {
            $('#nextStepBtn').hide();
        }
    }

    resetImportModal() {
        this.importStep = 1;
        this.selectedFile = null;
        this.previewData = [];

        $('.step-content').removeClass('active');
        $('#step1').addClass('active');
        $('#productsFile').val('');
        $('#filePreview').addClass('d-none');
        $('#previewTableBody').empty();
        $('#importSummary').empty();
        $('#importStats').empty();
        $('#prevStepBtn').hide();
        $('#nextStepBtn').hide();
        $('#startImportBtn').hide();
        $('#doneBtn').hide();
        $('#cancelBtn').show();
        $('#importSpinner').removeClass('feather-check-circle feather-x-circle').addClass('spinner-border');
        $('#importStatus').text('Processing your file...');
        $('#importProgressBar').css('width', '0%').text('');
    }

    // =========================================================
    //  HELPERS
    // =========================================================
    getTenantId() {
        const tenantInput = $('#tenant_id');
        if (tenantInput.length) return tenantInput.val();
        if (typeof window.tenant_id !== 'undefined') return window.tenant_id;
        const stored = localStorage.getItem('tenant_id');
        if (stored) return stored;
        return 1;
    }

    formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }

    escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    showToast(type, message) {
        if (!message) return;
        if (typeof toastr !== 'undefined') {
            const methods = {
                success: toastr.success,
                error: toastr.error,
                warning: toastr.warning,
                info: toastr.info
            };
            const method = methods[type] || toastr.info;
            method(message);
        } else {
            console.log(type + ': ' + message);
        }
    }
}

// =========================================================
//  BOOT
// =========================================================
$(document).ready(function () {
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
    window.productsManager = new ProductsManager();
});