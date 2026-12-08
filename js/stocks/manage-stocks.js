/**
 * Manage Stocks — Branch-specific inventory & pricing
 * Features:
 *  - Redis-backed caching (server side)
 *  - Race-safe fetch (request tokens)
 *  - Branch / type / stock-status / sort filters
 *  - Inline edit of branch price & cost
 *  - Bulk price setting
 *  - View details per branch
 */

class ManageStocks {
    constructor() {
        this.filters = {
            search: '',
            location_id: 'all',
            location_type: '',
            stock_status: '',
            sort_by: 'last_updated',
            sort_dir: 'DESC'
        };

        this.pagination = {
            current_page: 1,
            per_page: 50,
            total_items: 0,
            total_pages: 0
        };

        this.allLocations = [];
        this.selectedRows = new Set();

        // Race-safe request token
        this._reqSeq = 0;
        this._currentReqId = 0;

        this.searchTimeout = null;

        this.init();
    }

    // ============================================================
    // INIT
    // ============================================================
    init() {
        this.bindEvents();
        this.loadLocations();
        this.loadStocks();
        this.refreshReceiveBadge();

        // Auto-refresh the badge every 60 seconds
        setInterval(() => this.refreshReceiveBadge(), 60000);
    }

    // ============================================================
    // EVENTS
    // ============================================================
    bindEvents() {
        // -------- Search --------
        $('#searchBox').on('input', (e) => {
            const val = $(e.target).val().trim();
            $('.clear-search').toggle(val.length > 0);

            clearTimeout(this.searchTimeout);
            if (val.length > 0) $('.search-loading').show();

            this.searchTimeout = setTimeout(() => {
                this.filters.search = val;
                this.pagination.current_page = 1;
                this.loadStocks();
            }, 450);
        });

        $('.clear-search').on('click', () => {
            $('#searchBox').val('').focus();
            $('.clear-search').hide();
            this.filters.search = '';
            this.pagination.current_page = 1;
            this.loadStocks();
        });

        // -------- Branch filter --------
        $(document).on('click', '.filter-branch', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const id = $el.data('id');

            $('.filter-branch').removeClass('active');
            $el.addClass('active');

            this.filters.location_id = id === 'all' ? 'all' : id;
            $('#branchFilterText').text(
                id === 'all' ? 'All Branches' : $el.data('name') || 'Branch'
            );
            this._updateBadge('branchFilterBadge', id !== 'all' ? 1 : 0);

            this.pagination.current_page = 1;
            this.loadStocks();
        });

        $('#branchSearch').on('input', (e) => {
            const s = $(e.target).val().toLowerCase();
            $('.filter-branch').each(function () {
                $(this).toggle($(this).text().toLowerCase().includes(s));
            });
        });

        // -------- Type filter --------
        $(document).on('click', '.filter-type', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const type = $el.data('type') || '';

            $('.filter-type').removeClass('active');
            $el.addClass('active');

            this.filters.location_type = type;
            $('#typeFilterText').text(
                type === '' ? 'All Types'
                : type.charAt(0).toUpperCase() + type.slice(1)
            );
            this._updateBadge('typeFilterBadge', type !== '' ? 1 : 0);

            this.pagination.current_page = 1;
            this.loadStocks();
        });

        // -------- Stock status --------
        $(document).on('click', '.filter-stock-status', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const s = $el.data('status') || '';

            $('.filter-stock-status').removeClass('active');
            $el.addClass('active');

            this.filters.stock_status = s;
            const labels = {
                '': 'Stock Status',
                in_stock: 'In Stock',
                low_stock: 'Low Stock',
                out_of_stock: 'Out of Stock'
            };
            $('#stockStatusFilterText').text(labels[s] || 'Stock Status');
            this._updateBadge('stockStatusFilterBadge', s !== '' ? 1 : 0);

            this.pagination.current_page = 1;
            this.loadStocks();
        });

        // -------- Sort --------
        $(document).on('click', '.filter-sort', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const [by, dir] = String($el.data('sort')).split('|');

            $('.filter-sort').removeClass('active');
            $el.addClass('active');

            this.filters.sort_by = by;
            this.filters.sort_dir = dir;
            $('#sortFilterText').text($el.text().trim());

            this.pagination.current_page = 1;
            this.loadStocks();
        });

        // -------- Clear filters --------
        $('#clearFiltersBtn, #clearAllFilters').on('click', () => this.clearFilters());

        // -------- Page size --------
        $('#pageSize').on('change', (e) => {
            this.pagination.per_page = parseInt($(e.target).val());
            this.pagination.current_page = 1;
            this.loadStocks();
        });

        // -------- Pagination --------
        $(document).on('click', '#pagination .page-link', (e) => {
            e.preventDefault();
            const page = parseInt($(e.currentTarget).data('page'));
            if (!page || page === this.pagination.current_page) return;
            if (page < 1 || page > this.pagination.total_pages) return;
            this.pagination.current_page = page;
            this.loadStocks();
            $('html, body').animate({ scrollTop: 0 }, 200);
        });

        // -------- Row selection --------
        $('#selectAll').on('change', (e) => {
            const checked = $(e.target).is(':checked');
            $('.stock-checkbox').prop('checked', checked);
            this.selectedRows.clear();
            if (checked) {
                $('.stock-checkbox').each((_, el) => this.selectedRows.add(String($(el).val())));
            }
            this._updateBulkActions();
        });

        $(document).on('change', '.stock-checkbox', (e) => {
            const id = String($(e.target).val());
            if ($(e.target).is(':checked')) this.selectedRows.add(id);
            else this.selectedRows.delete(id);
            this._updateBulkActions();
            this._syncSelectAll();
        });

        $('#clearSelectionBtn').on('click', () => this._clearSelection());

        // -------- Row actions --------
        $(document).on('click', '.btn-edit-price', (e) => {
            const id = $(e.currentTarget).data('id');
            this.openEditPrice(id);
        });

        $(document).on('click', '.btn-view-stock', (e) => {
            const id = $(e.currentTarget).data('id');
            this.openViewStock(id);
        });

        $(document).on('click', '.btn-delete-stock', (e) => {
            const id = $(e.currentTarget).data('id');
            const productName = $(e.currentTarget).data('product');
            const locationName = $(e.currentTarget).data('location');
            this.openDelete(id, productName, locationName);
        });

        // -------- Edit price form --------
        $('#editPriceForm').on('submit', (e) => this.submitEditPrice(e));

        // -------- Delete --------
        $('#confirmDeleteStockBtn').on('click', () => this.confirmDelete());

        // -------- Export --------
        $(document).on('click', '.export-option', (e) => {
            e.preventDefault();
            this.exportData($(e.currentTarget).data('format'));
        });

        // -------- Transfer modal --------
        $('#transferStockModal').on('show.bs.modal', () => this.resetTransferForm());
        $('#transferStockForm').on('submit', (e) => {
            e.preventDefault();
            this.submitTransfer();
        });


        // -------- Combobox: source branch --------
        let fromBranchTimer = null;
        $(document).on('focus', '#transferFromSearch', (e) => {
            const val = $(e.target).val();
            // If a branch is already chosen, clear it so search starts fresh
            if ($('#transferFromId').val()) {
                $(e.target).val('').removeClass('has-selection');
                $('#transferFromId').val('');
                $('#transferProductSearch').val('').prop('disabled', true)
                    .attr('placeholder', 'Select a source branch first…');
                $('#transferProductId').val('');
                $('#transferAvailability').hide();
            }
            this._searchBranches('#transferFromSearch', '#transferFromResults', '#transferFromId', val);
        });

        $(document).on('input', '#transferFromSearch', (e) => {
            clearTimeout(fromBranchTimer);
            const q = $(e.target).val();
            fromBranchTimer = setTimeout(() => {
                $('#transferFromId').val('');
                $(e.target).removeClass('has-selection');
                $('#transferProductSearch').val('').prop('disabled', !q.trim() && !$('#transferFromId').val());
                this._searchBranches('#transferFromSearch', '#transferFromResults', '#transferFromId', q);
            }, 250);
        });

        // -------- Combobox: destination branch --------
        let toBranchTimer = null;
        $(document).on('focus', '#transferToSearch', (e) => {
            if ($('#transferToId').val()) {
                $(e.target).val('').removeClass('has-selection');
                $('#transferToId').val('');
            }
            this._searchBranches('#transferToSearch', '#transferToResults', '#transferToId', '');
        });

        $(document).on('input', '#transferToSearch', (e) => {
            clearTimeout(toBranchTimer);
            const q = $(e.target).val();
            toBranchTimer = setTimeout(() => {
                $('#transferToId').val('');
                $(e.target).removeClass('has-selection');
                this._searchBranches('#transferToSearch', '#transferToResults', '#transferToId', q);
            }, 250);
        });

        // -------- Combobox: product --------
        let productTimer = null;
        $(document).on('focus', '#transferProductSearch', (e) => {
            if ($(e.target).prop('disabled')) return;
            if ($('#transferProductId').val()) {
                // keep current selection on focus; only re-open results on typing
            } else {
                this._searchProducts('');
            }
        });

        $(document).on('input', '#transferProductSearch', (e) => {
            if ($(e.target).prop('disabled')) return;
            clearTimeout(productTimer);
            const q = $(e.target).val();
            productTimer = setTimeout(() => {
                $('#transferProductId').val('');
                $(e.target).removeClass('has-selection');
                $('#transferAvailability').hide();
                this._searchProducts(q);
            }, 250);
        });

        // -------- Click outside closes results --------
        $(document).on('click', (e) => {
            if (!$(e.target).closest('.combo-wrap').length) {
                $('.combo-results').hide();
            }
            // Restore selected label if user typed garbage
            const $from = $('#transferFromSearch');
            if (!$('#transferFromId').val() && $from.val() === '') $from.removeClass('has-selection');
        });

        // -------- Qty live validation --------
        $(document).on('input', '#transfer_qty', () => this._validateTransferQty());

        // -------- Receive Transfers --------
        $(document).on('click', '#openReceiveModalBtn', () => this.openReceiveModal());
        $(document).on('click', '.btn-receive-transfer', (e) => {
            e.preventDefault();
            const id = $(e.currentTarget).data('id');
            this.receiveTransfer(id);
        });

        // -------- Reject Transfers --------
        $(document).on('click', '.btn-reject-transfer', (e) => {
            e.preventDefault();
            const $btn = $(e.currentTarget);
            this.openRejectModal({
                id: $btn.data('id'),
                transfer_no: $btn.data('no'),
                route: $btn.data('route'),
            });
        });

        $('#rejectTransferForm').on('submit', (e) => {
            e.preventDefault();
            this.submitRejectTransfer();
        });

        // Prefill reason textarea when preset chosen
        $(document).on('change', '#rj_preset_reason', function () {
            const v = $(this).val();
            if (v && v !== 'Other') {
                $('#rj_reason').val(v);
            } else if (v === 'Other') {
                $('#rj_reason').val('').focus();
            }
        });

        $('#receiveStockModal').on('hidden.bs.modal', () => this._cleanupModals());
        $('#transferStockModal').on('hidden.bs.modal', () => this._cleanupModals());
        $('#editPriceModal').on('hidden.bs.modal', () => this._cleanupModals());
        $('#viewStockModal').on('hidden.bs.modal', () => this._cleanupModals());
        $('#deleteStockModal').on('hidden.bs.modal', () => this._cleanupModals());
        $('#rejectTransferModal').on('hidden.bs.modal', () => this._cleanupModals());
    }



    // ============================================================
    // LOCATIONS
    // ============================================================
    async loadLocations() {
        try {
            const res = await fetch('api/locations/get_locations.php', { cache: 'no-store' });
            const data = await res.json();
            if (!data.success) return;

            this.allLocations = data.locations || [];

            // Render branch filter dropdown
            const $list = $('.branch-list');
            $list.find('.filter-branch:not([data-id="all"])').remove();

            this.allLocations.forEach(loc => {
                const icon = loc.type === 'warehouse' ? 'ti ti-building-warehouse'
                           : loc.type === 'branch'    ? 'ti ti-building'
                           : loc.type === 'depot'     ? 'ti ti-package'
                           : 'ti ti-map-pin';

                $list.append(`
                    <a href="javascript:void(0);"
                       class="dropdown-item rounded-1 filter-branch"
                       data-id="${loc.id}"
                       data-name="${this.escapeHtml(loc.name)}">
                        <i class="${icon} me-2"></i> ${this.escapeHtml(loc.name)}
                    </a>
                `);
            });
        } catch (e) {
            console.error('Failed to load locations', e);
        }
    }

    // ============================================================
    // LOAD STOCKS (race-safe)
    // ============================================================
    async loadStocks() {
        const myReqId = ++this._reqSeq;
        this._currentReqId = myReqId;

        this._showLoading();

        try {
            const params = new URLSearchParams({
                page: this.pagination.current_page,
                per_page: this.pagination.per_page,
                search: this.filters.search,
                location_id: this.filters.location_id !== 'all' ? this.filters.location_id : '',
                location_type: this.filters.location_type,
                stock_status: this.filters.stock_status,
                sort_by: this.filters.sort_by,
                sort_dir: this.filters.sort_dir,
                _t: Date.now()
            });

            const res = await fetch(`api/product_stocks/get_stocks.php?${params}`, {
                cache: 'no-store'
            });
            const data = await res.json();

            // Stale?
            if (myReqId !== this._currentReqId) return;

            if (data.status !== 'success') {
                this._showError(data.message || 'Failed to load stocks');
                return;
            }

            this.pagination = {
                current_page: data.page,
                per_page: data.limit,
                total_items: data.total,
                total_pages: data.pages
            };

            this.renderTable(data.data, data.totals);
            this.renderPagination();
            this.updatePaginationInfo();
            this.updateActiveFilters();
        } catch (err) {
            if (myReqId !== this._currentReqId) return;
            console.error('loadStocks error', err);
            this._showError('Network error while loading stocks');
        } finally {
            if (myReqId === this._currentReqId) {
                $('.search-loading').hide();
            }
        }
    }

    // ============================================================
    // RENDER
    // ============================================================
    renderTable(rows, totals) {
        const $body = $('#stockBody');
        $body.empty();

        if (!rows || rows.length === 0) {
            $body.html(`
                <tr>
                    <td colspan="16" class="text-center py-5">
                        <i class="ti ti-package-off fs-1 text-muted mb-3 d-block"></i>
                        <h5>No Stock Records Found</h5>
                        <p class="text-muted">Try adjusting your search or filters</p>
                        <button class="btn btn-primary" onclick="window.manageStocks.clearFilters()">
                            <i class="ti ti-filter-off me-2"></i> Clear Filters
                        </button>
                    </td>
                </tr>
            `);
            $('#stockSummary').empty();
            return;
        }

        const fragment = document.createDocumentFragment();

        rows.forEach(row => {
            const currentStock = parseFloat(row.current_stock || 0);
            const reorder = parseFloat(row.reorder_level || 0);
            const branchPrice = parseFloat(row.branch_price || 0);
            const basePrice = parseFloat(row.base_price || 0);
            const effectivePrice = branchPrice > 0 ? branchPrice : basePrice;
            const usingFallback = branchPrice <= 0;
            const lastCost = parseFloat(row.last_cost || 0);
            const stockValue = effectivePrice * currentStock;

            // Stock status
            let stockBadge = '';
            if (currentStock <= 0) {
                stockBadge = '<span class="badge bg-danger stock-badge">Out</span>';
            } else if (currentStock <= reorder) {
                stockBadge = '<span class="badge bg-warning text-dark stock-badge">Low</span>';
            } else {
                stockBadge = '<span class="badge bg-success stock-badge">OK</span>';
            }

            const typeBadgeClass = {
                warehouse: 'bg-primary',
                branch: 'bg-success',
                depot: 'bg-warning text-dark'
            }[row.location_type] || 'bg-secondary';

            const isSelected = this.selectedRows.has(String(row.id));

            const $tr = $(`
                <tr data-id="${row.id}">
                    <td>
                        <input type="checkbox"
                               class="stock-checkbox"
                               value="${row.id}"
                               ${isSelected ? 'checked' : ''}>
                    </td>
                    <td>
                        <span class="fw-semibold">${this.escapeHtml(row.product_name || '-')}</span>
                    </td>
                    <td><code>${this.escapeHtml(row.sku || '-')}</code></td>
                    <td>
                        <span class="d-inline-flex align-items-center">
                            <i class="ti ti-map-pin me-1 text-muted"></i>
                            ${this.escapeHtml(row.location_name || '-')}
                        </span>
                    </td>
                    <td>
                        <span class="badge ${typeBadgeClass}">
                            ${this.escapeHtml(row.location_type || '-')}
                        </span>
                    </td>
                    <td class="text-end">${this._num(row.opening_stock)}</td>
                    <td class="text-end text-success">${this._num(row.stock_in)}</td>
                    <td class="text-end text-danger">${this._num(row.stock_out)}</td>
                    <td class="text-end fw-bold">
                        ${this._num(currentStock)} ${stockBadge}
                    </td>
                    <td class="text-end text-muted">${this._num(reorder)}</td>
                    <td class="text-end price-cell ${usingFallback ? 'fallback' : ''}">
                        ${this._money(effectivePrice)}
                        ${usingFallback ? '<small class="d-block text-muted">(base)</small>' : ''}
                    </td>
                    <td class="text-end text-muted">${this._money(basePrice)}</td>
                    <td class="text-end">${this._money(lastCost)}</td>
                    <td class="text-end fw-bold">${this._money(stockValue)}</td>
                    <td>
                        <small class="text-muted">
                            ${row.last_updated ? this._date(row.last_updated) : '—'}
                            ${row.updated_by_name ? `<br><span class="text-secondary">by ${this.escapeHtml(row.updated_by_name)}</span>` : ''}
                        </small>
                    </td>
                    <td class="text-end action-buttons">
                        <div class="btn-group btn-group-sm" role="group">
                            <button class="btn btn-outline-info btn-view-stock"
                                    data-id="${row.id}" title="View">
                                <i class="ti ti-eye"></i>
                            </button>
                            <button class="btn btn-outline-warning btn-edit-price"
                                    data-id="${row.id}" title="Edit Price">
                                <i class="ti ti-tag"></i>
                            </button>
                            <button class="btn btn-outline-danger btn-delete-stock"
                                    data-id="${row.id}"
                                    data-product="${this.escapeHtml(row.product_name || '')}"
                                    data-location="${this.escapeHtml(row.location_name || '')}"
                                    title="Delete">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `);

            fragment.appendChild($tr[0]);
        });

        $body.append(fragment);

        // Summary row
        if (totals) {
            $('#stockSummary').html(`
                <tr class="table-active fw-bold">
                    <td colspan="8" class="text-end">Totals for this page:</td>
                    <td class="text-end">${this._num(totals.total_qty)}</td>
                    <td colspan="3"></td>
                    <td class="text-end">${this._money(totals.total_value)}</td>
                    <td colspan="2"></td>
                </tr>
            `);
        } else {
            $('#stockSummary').empty();
        }

        this._syncSelectAll();
    }

    renderPagination() {
        const $p = $('#pagination').empty();
        const { current_page, total_pages } = this.pagination;
        if (total_pages <= 1) return;

        const mkItem = (page, label, disabled, active) => `
            <li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" data-page="${page}">${label}</a>
            </li>`;

        $p.append(mkItem(current_page - 1, '&laquo;', current_page === 1, false));

        const maxVisible = 5;
        let start = Math.max(1, current_page - Math.floor(maxVisible / 2));
        let end = Math.min(total_pages, start + maxVisible - 1);
        if (end - start + 1 < maxVisible) start = Math.max(1, end - maxVisible + 1);

        if (start > 1) {
            $p.append(mkItem(1, '1', false, false));
            if (start > 2) $p.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
        }
        for (let i = start; i <= end; i++) {
            $p.append(mkItem(i, i, false, i === current_page));
        }
        if (end < total_pages) {
            if (end < total_pages - 1) $p.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
            $p.append(mkItem(total_pages, total_pages, false, false));
        }

        $p.append(mkItem(current_page + 1, '&raquo;', current_page === total_pages, false));
    }

    updatePaginationInfo() {
        const { current_page, per_page, total_items } = this.pagination;
        const start = total_items > 0 ? ((current_page - 1) * per_page) + 1 : 0;
        const end = Math.min(current_page * per_page, total_items);
        $('#startRow').text(start);
        $('#endRow').text(end);
        $('#totalRows').text(total_items.toLocaleString());
    }

    updateActiveFilters() {
        const tags = [];

        if (this.filters.search) {
            tags.push(`<span class="badge bg-info me-2 mb-1">Search: "${this.escapeHtml(this.filters.search)}"</span>`);
        }
        if (this.filters.location_id !== 'all') {
            const loc = this.allLocations.find(l => String(l.id) === String(this.filters.location_id));
            if (loc) tags.push(`<span class="badge bg-primary me-2 mb-1">Branch: ${this.escapeHtml(loc.name)}</span>`);
        }
        if (this.filters.location_type) {
            tags.push(`<span class="badge bg-secondary me-2 mb-1">Type: ${this.filters.location_type}</span>`);
        }
        if (this.filters.stock_status) {
            const labels = { in_stock: 'In Stock', low_stock: 'Low Stock', out_of_stock: 'Out of Stock' };
            tags.push(`<span class="badge bg-warning text-dark me-2 mb-1">${labels[this.filters.stock_status]}</span>`);
        }

        if (tags.length > 0) {
            $('#filterTags').html(tags.join(''));
            $('#activeFilters').removeClass('d-none');
        } else {
            $('#activeFilters').addClass('d-none');
        }
    }

    clearFilters() {
        this.filters = {
            search: '',
            location_id: 'all',
            location_type: '',
            stock_status: '',
            sort_by: 'last_updated',
            sort_dir: 'DESC'
        };

        $('#searchBox').val('');
        $('.clear-search').hide();
        $('#branchFilterText').text('All Branches');
        $('#typeFilterText').text('All Types');
        $('#stockStatusFilterText').text('Stock Status');
        $('#sortFilterText').text('Sort');
        this._updateBadge('branchFilterBadge', 0);
        this._updateBadge('typeFilterBadge', 0);
        this._updateBadge('stockStatusFilterBadge', 0);

        $('.filter-branch').removeClass('active').first().addClass('active');
        $('.filter-type').removeClass('active').first().addClass('active');
        $('.filter-stock-status').removeClass('active').first().addClass('active');
        $('.filter-sort').removeClass('active').first().addClass('active');

        this.pagination.current_page = 1;
        this.loadStocks();
    }

    // ============================================================
    // EDIT PRICE
    // ============================================================
    async openEditPrice(id) {
        try {
            const res = await fetch(`api/product_stocks/get_stock_by_id.php?id=${id}`, { cache: 'no-store' });
            const data = await res.json();
            if (data.status !== 'success') {
                this.toast(data.message || 'Failed to load', 'error');
                return;
            }
            const s = data.data;
            $('#ep_stock_id').val(s.id);
            $('#ep_product_id').val(s.product_id);
            $('#ep_location_id').val(s.location_id);
            $('#ep_product_name').val(s.product_name || '');
            $('#ep_location_name').val(s.location_name || '');
            $('#ep_price').val(s.branch_price ?? s.price ?? 0);
            $('#ep_cost').val(s.last_cost ?? 0);
            new bootstrap.Modal(document.getElementById('editPriceModal')).show();
        } catch (e) {
            this.toast('Network error', 'error');
        }
    }

    async submitEditPrice(e) {
        e.preventDefault();

        const payload = {
            product_id: $('#ep_product_id').val(),
            location_id: $('#ep_location_id').val(),
            price: parseFloat($('#ep_price').val()),
            cost_per_unit: $('#ep_cost').val() !== '' ? parseFloat($('#ep_cost').val()) : ''
        };

        if (!payload.product_id || !payload.location_id) {
            this.toast('Missing product or location', 'error');
            return;
        }
        if (isNaN(payload.price) || payload.price < 0) {
            this.toast('Invalid price', 'error');
            return;
        }

        $('#ep_saveBtn').prop('disabled', true);
        $('#ep_spinner').removeClass('d-none');
        $('#ep_btnText').text('Saving...');

        try {
            const res = await fetch('api/product_stocks/set_branch_price.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(payload)
            });
            const data = await res.json();

            if (data.status === 'success') {
                $('#editPriceModal').modal('hide');
                this.toast(data.message || 'Price updated', 'success');
                this.loadStocks();
            } else {
                this.toast(data.message || 'Failed', 'error');
            }
        } catch (err) {
            this.toast('Network error', 'error');
        } finally {
            $('#ep_saveBtn').prop('disabled', false);
            $('#ep_spinner').addClass('d-none');
            $('#ep_btnText').text('Save');
        }
    }

    // ============================================================
    // VIEW
    // ============================================================
    async openViewStock(id) {
        const $body = $('#viewStockBody').html(
            '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>'
        );
        $('#vs_subtitle').text('Loading…');
        new bootstrap.Modal(document.getElementById('viewStockModal')).show();

        try {
            const res = await fetch(`api/product_stocks/get_stock_by_id.php?id=${id}`, { cache: 'no-store' });
            const data = await res.json();
            if (data.status !== 'success') {
                $body.html(`<div class="text-center text-danger py-5">${data.message || 'Not found'}</div>`);
                return;
            }

            const s = data.data;

            const current = parseFloat(s.current_stock || 0);
            const opening = parseFloat(s.opening_stock || 0);
            const stockIn = parseFloat(s.stock_in || 0);
            const stockOut = parseFloat(s.stock_out || 0);
            const reorder = parseFloat(s.reorder_level || 0);
            const branchPrice = parseFloat(s.branch_price || 0);
            const basePrice = parseFloat(s.base_price || 0);
            const effectivePrice = branchPrice > 0 ? branchPrice : basePrice;
            const lastCost = parseFloat(s.last_cost || 0);
            const usingFallback = branchPrice <= 0;
            const stockValue = effectivePrice * current;

            // Profit per unit and margin %
            const profit = effectivePrice - lastCost;
            const marginPct = effectivePrice > 0 ? (profit / effectivePrice) * 100 : 0;
            const profitClass = profit > 0 ? 'positive' : profit < 0 ? 'negative' : 'neutral';

            // Stock status
            let statusBadge, statusColor;
            if (current <= 0) {
                statusBadge = 'Out of Stock'; statusColor = 'danger';
            } else if (current <= reorder) {
                statusBadge = 'Low Stock'; statusColor = 'warning';
            } else {
                statusBadge = 'In Stock'; statusColor = 'success';
            }

            // Breakdown widths (percent)
            const totalFlow = opening + stockIn + stockOut || 1;
            const pctOpening = (opening / totalFlow) * 100;
            const pctIn = (stockIn / totalFlow) * 100;
            const pctOut = (stockOut / totalFlow) * 100;

            $('#vs_subtitle').text(`${s.product_name || ''} • ${s.location_name || ''}`);

            $body.html(`
                <!-- HERO -->
                <div class="vs-hero">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <div class="vs-product">${this.escapeHtml(s.product_name || '-')}</div>
                            <div class="vs-meta">
                                <i class="ti ti-barcode me-1"></i>${this.escapeHtml(s.sku || '-')}
                                <span class="mx-2">•</span>
                                <i class="ti ti-building-store me-1"></i>${this.escapeHtml(s.location_name || '-')}
                                <span class="mx-2">•</span>
                                <i class="ti ti-tag me-1"></i>${this.escapeHtml(s.location_type || '-')}
                            </div>
                        </div>
                        <span class="badge bg-${statusColor} px-3 py-2">${statusBadge}</span>
                    </div>
                </div>

                <!-- OVERVIEW STATS -->
                <div class="vs-section">
                    <div class="vs-section-title">Overview</div>
                    <div class="vs-stat-grid">
                        <div class="vs-stat primary">
                            <span class="vs-stat-label">Current Stock</span>
                            <span class="vs-stat-value">${this._num(current)}</span>
                            <span class="vs-stat-sub">${this.escapeHtml(s.unit || 'pcs')}</span>
                        </div>
                        <div class="vs-stat">
                            <span class="vs-stat-label">Stock Value</span>
                            <span class="vs-stat-value">${this._money(stockValue)}</span>
                            <span class="vs-stat-sub">At selling price</span>
                        </div>
                        <div class="vs-stat ${usingFallback ? '' : 'success'}">
                            <span class="vs-stat-label">Branch Price</span>
                            <span class="vs-stat-value">${this._money(effectivePrice)}</span>
                            <span class="vs-stat-sub">${usingFallback ? 'Using base price' : 'Branch-specific'}</span>
                        </div>
                        <div class="vs-stat">
                            <span class="vs-stat-label">Last Cost</span>
                            <span class="vs-stat-value">${this._money(lastCost)}</span>
                            <span class="vs-stat-sub">Wholesale</span>
                        </div>
                    </div>
                </div>

                <!-- PROFIT -->
                <div class="vs-section">
                    <div class="vs-section-title">Profitability</div>
                    <div class="d-flex flex-wrap gap-3 align-items-center">
                        <span class="vs-profit-badge ${profitClass}">
                            <i class="ti ti-${profit >= 0 ? 'trending-up' : 'trending-down'}"></i>
                            ${profit >= 0 ? '+' : ''}${this._money(profit)} per unit
                        </span>
                        <span class="vs-profit-badge ${profitClass}">
                            <i class="ti ti-percentage"></i>
                            ${marginPct.toFixed(1)}% margin
                        </span>
                        <span class="text-muted small">
                            Total potential profit: <strong>${this._money(profit * current)}</strong>
                        </span>
                    </div>
                </div>

                <!-- STOCK BREAKDOWN -->
                <div class="vs-section">
                    <div class="vs-section-title">Stock Movement Breakdown</div>

                    <div class="vs-breakdown mb-3">
                        ${opening > 0 ? `<div class="vs-breakdown-segment opening" style="width:${pctOpening}%">Opening ${this._num(opening)}</div>` : ''}
                        ${stockIn > 0 ? `<div class="vs-breakdown-segment in" style="width:${pctIn}%">+${this._num(stockIn)}</div>` : ''}
                        ${stockOut > 0 ? `<div class="vs-breakdown-segment out" style="width:${pctOut}%">-${this._num(stockOut)}</div>` : ''}
                    </div>

                    <div class="vs-stat-grid">
                        <div class="vs-stat">
                            <span class="vs-stat-label">Opening Stock</span>
                            <span class="vs-stat-value">${this._num(opening)}</span>
                        </div>
                        <div class="vs-stat success">
                            <span class="vs-stat-label">Stock In</span>
                            <span class="vs-stat-value">+${this._num(stockIn)}</span>
                        </div>
                        <div class="vs-stat danger">
                            <span class="vs-stat-label">Stock Out</span>
                            <span class="vs-stat-value">-${this._num(stockOut)}</span>
                        </div>
                        <div class="vs-stat primary">
                            <span class="vs-stat-label">Current</span>
                            <span class="vs-stat-value">${this._num(current)}</span>
                        </div>
                    </div>
                </div>

                <!-- REORDER -->
                <div class="vs-section">
                    <div class="vs-section-title">Reorder Alert</div>
                    <div class="vs-stat-grid">
                        <div class="vs-stat ${current <= reorder ? 'danger' : 'success'}">
                            <span class="vs-stat-label">Reorder Level</span>
                            <span class="vs-stat-value">${this._num(reorder)}</span>
                        </div>
                        <div class="vs-stat ${current <= reorder ? 'danger' : ''}">
                            <span class="vs-stat-label">Buffer</span>
                            <span class="vs-stat-value">${this._num(current - reorder)}</span>
                            <span class="vs-stat-sub">${current <= reorder ? 'Below reorder level!' : 'Above reorder level'}</span>
                        </div>
                    </div>
                </div>

                <!-- META -->
                <div class="vs-section bg-light">
                    <div class="vs-footer-meta">
                        <span><i class="ti ti-clock"></i>Last updated: <strong>${s.last_updated ? this._date(s.last_updated) : '—'}</strong></span>
                        ${s.updated_by_name ? `<span><i class="ti ti-user"></i>By: <strong>${this.escapeHtml(s.updated_by_name)}</strong></span>` : ''}
                    </div>
                </div>
            `);
        } catch (e) {
            console.error(e);
            $body.html('<div class="text-center text-danger py-5">Failed to load details</div>');
        }
    }

    // ============================================================
    // DELETE
    // ============================================================
    openDelete(id, productName, locationName) {
        $('#deleteStockId').val(id);
        $('#deleteProductName').text(productName || 'this product');
        $('#deleteLocationName').text(locationName || 'this branch');
        $('#deletePassword').val('');
        new bootstrap.Modal(document.getElementById('deleteStockModal')).show();
    }

    async confirmDelete() {
        const id = $('#deleteStockId').val();
        const password = $('#deletePassword').val().trim();

        if (!password) {
            this.toast('Password is required', 'warning');
            return;
        }

        const $btn = $('#confirmDeleteStockBtn').prop('disabled', true).text('Deleting...');

        try {
            const res = await fetch('api/product_stocks/delete_stock.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ id, password })
            });
            const data = await res.json();

            if (data.status === 'success') {
                $('#deleteStockModal').modal('hide');
                this.toast(data.message || 'Deleted', 'success');
                this.loadStocks();
            } else {
                this.toast(data.message || 'Failed to delete', 'error');
            }
        } catch (e) {
            this.toast('Network error', 'error');
        } finally {
            $btn.prop('disabled', false).text('Delete');
        }
    }

    // ============================================================
    // EXPORT
    // ============================================================
    exportData(format) {
        const params = new URLSearchParams({
            export: format,
            search: this.filters.search,
            location_id: this.filters.location_id !== 'all' ? this.filters.location_id : '',
            location_type: this.filters.location_type,
            stock_status: this.filters.stock_status,
            sort_by: this.filters.sort_by,
            sort_dir: this.filters.sort_dir,
            all: 'true',
            limit: 10000
        });

        this.toast('Preparing export...', 'info');
        const link = document.createElement('a');
        link.href = `api/product_stocks/export_stocks.php?${params}`;
        link.download = `branch_stocks_${new Date().toISOString().split('T')[0]}.${format}`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // ============================================================
    // TRANSFER MODAL — with searchable comboboxes
    // ============================================================

    resetTransferForm() {
        // Clear all fields
        $('#transferFromSearch').val('').removeClass('has-selection');
        $('#transferFromId').val('');
        $('#transferProductSearch').val('').addClass('has-selection').prop('disabled', true)
            .attr('placeholder', 'Select a source branch first…');
        $('#transferProductId').val('');
        $('#transferToSearch').val('').removeClass('has-selection');
        $('#transferToId').val('');
        $('#transfer_qty').val('');
        $('#transfer_notes').val('');
        $('#transferAvailability').hide();
        $('#transferQtyError').addClass('d-none');
        $('#transferFromResults, #transferProductResults, #transferToResults').hide().empty();

        // Preload a few branches so the user sees something right away
        this._searchBranches('#transferFromSearch', '#transferFromResults', '#transferFromId', '');
        this._searchBranches('#transferToSearch',   '#transferToResults',   '#transferToId',   '');
    }

    // ---------- Branch search ----------
    _searchBranches($inputSel, $resultsSel, $hiddenSel, q) {
        const $input = $($inputSel);
        const $results = $($resultsSel);

        $results.html(`<div class="combo-loading">
            <span class="spinner-border spinner-border-sm me-2"></span>Loading branches…
        </div>`).show();

        // Exclude the other dropdown's selection
        const exclude = ($hiddenSel === '#transferFromId')
            ? ($('#transferToId').val() || 0)
            : ($('#transferFromId').val() || 0);

        fetch(`api/locations/search_locations.php?q=${encodeURIComponent(q)}&exclude=${exclude}&limit=20`,
            { cache: 'no-store' })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    $results.html('<div class="combo-empty">Failed to load</div>');
                    return;
                }
                this._renderBranchResults($results, data.data || [], $input, $hiddenSel);
            })
            .catch(() => {
                $results.html('<div class="combo-empty">Network error</div>');
            });
    }

    _renderBranchResults($results, list, $input, $hiddenSel) {
        if (!list.length) {
            $results.html('<div class="combo-empty">No branches found</div>');
            return;
        }

        const html = list.map(b => `
            <div class="combo-item" data-id="${b.id}" data-name="${this.escapeHtml(b.name)}">
                <div class="combo-main">
                    <div class="combo-title">${this.escapeHtml(b.label)}</div>
                    <div class="combo-sub">
                        ${b.code ? 'Code: ' + this.escapeHtml(b.code) : ''}
                        ${b.code ? ' • ' : ''}${this.escapeHtml(b.type_badge)}
                    </div>
                </div>
            </div>
        `).join('');

        $results.html(html).show();

        const self = this;
        $results.find('.combo-item').off('click').on('click', function () {
            const id = $(this).data('id');
            const name = $(this).data('name');

            $input.val(name).addClass('has-selection');
            $($hiddenSel).val(id);
            $results.hide().empty();

            self._onBranchSelected($hiddenSel);
        });
    }

    _onBranchSelected($hiddenSel) {
        const fromId = $('#transferFromId').val();
        const toId = $('#transferToId').val();

        // If source changed → reset product, enable product search, reload availability
        if ($hiddenSel === '#transferFromId') {
            $('#transferProductSearch')
                .val('')
                .prop('disabled', !fromId)
                .attr('placeholder', fromId ? 'Search products available here…' : 'Select a source branch first…');
            $('#transferProductId').val('');
            $('#transferAvailability').hide();
            $('#transferFromSearch').toggleClass('has-selection', !!fromId);
        }

        if ($hiddenSel === '#transferToId') {
            $('#transferToSearch').toggleClass('has-selection', !!toId);
        }

        // Validate: source ≠ destination
        if (fromId && toId && fromId === toId) {
            this.toast('Source and destination must be different', 'warning');
            if ($hiddenSel === '#transferToId') {
                $('#transferToSearch').val('').removeClass('has-selection');
                $('#transferToId').val('');
            } else {
                $('#transferFromSearch').val('').removeClass('has-selection');
                $('#transferFromId').val('');
            }
        }
    }

    // ---------- Product search ----------
    _searchProducts(q) {
        const locationId = $('#transferFromId').val();
        if (!locationId) return;

        const $results = $('#transferProductResults');
        $results.html(`<div class="combo-loading">
            <span class="spinner-border spinner-border-sm me-2"></span>Searching products…
        </div>`).show();

        fetch(`api/product_stocks/search_transfer_products.php?q=${encodeURIComponent(q)}&location_id=${locationId}&limit=20`,
            { cache: 'no-store' })
            .then(r => r.json())
            .then(data => {
                if (!data.success) {
                    $results.html('<div class="combo-empty">Failed to load</div>');
                    return;
                }
                this._renderProductResults($results, data.data || []);
            })
            .catch(() => {
                $results.html('<div class="combo-empty">Network error</div>');
            });
    }

    _renderProductResults($results, list) {
        if (!list.length) {
            $results.html('<div class="combo-empty">No products with stock at this branch</div>');
            return;
        }

        const html = list.map(p => {
            const avail = p.available !== null ? parseFloat(p.available) : null;
            const pillClass = avail === null ? ''
                : avail <= 0 ? 'out'
                : avail < 10 ? 'low' : 'ok';
            const pillLabel = avail === null ? '' : `${this._num(avail)} ${this.escapeHtml(p.unit || '')}`;

            return `
                <div class="combo-item"
                    data-id="${p.id}"
                    data-name="${this.escapeHtml(p.name)}"
                    data-sku="${this.escapeHtml(p.sku || '')}"
                    data-available="${avail ?? ''}"
                    data-price="${p.branch_price}"
                    data-cost="${p.branch_cost}">
                    <div class="combo-main">
                        <div class="combo-title">
                            ${p.sku ? `<code class="me-1">${this.escapeHtml(p.sku)}</code>` : ''}
                            ${this.escapeHtml(p.name)}
                        </div>
                        <div class="combo-sub">${this.escapeHtml(p.unit || 'pcs')}</div>
                    </div>
                    ${avail !== null ? `
                        <div class="combo-meta">
                            <span class="stock-pill ${pillClass}">${pillLabel}</span>
                        </div>
                    ` : ''}
                </div>
            `;
        }).join('');

        $results.html(html).show();

        const self = this;
        $results.find('.combo-item').off('click').on('click', function () {
            const $el = $(this);
            const label = ($el.data('sku') ? '[' + $el.data('sku') + '] ' : '') + $el.data('name');

            $('#transferProductSearch').val(label).addClass('has-selection');
            $('#transferProductId').val($el.data('id'));
            $results.hide().empty();

            // Show availability
            const avail = parseFloat($el.data('available'));
            const price = parseFloat($el.data('price')) || 0;
            const cost = parseFloat($el.data('cost')) || 0;

            $('#ta_available').text(self._num(avail));
            $('#ta_price').text(self._money(price));
            $('#ta_cost').text(self._money(cost));

            const $avail = $('#ta_available').removeClass('text-danger text-success');
            if (avail <= 0) $avail.addClass('text-danger');
            else $avail.addClass('text-success');

            $('#transferAvailability').show();
            self._validateTransferQty();
        });
    }

    // ---------- Validation ----------
    _validateTransferQty() {
        const qty = parseFloat($('#transfer_qty').val()) || 0;
        const available = parseFloat($('#ta_available').text().replace(/,/g, '')) || 0;
        const hasProduct = !!$('#transferProductId').val();

        const $err = $('#transferQtyError');
        const $btn = $('#initiateTransferBtn');

        if (!hasProduct) {
            $err.addClass('d-none');
            $btn.prop('disabled', false);
            return true;
        }

        if (qty > available) {
            $err.removeClass('d-none');
            $btn.prop('disabled', true);
            return false;
        }
        $err.addClass('d-none');
        $btn.prop('disabled', false);
        return true;
    }

    // ---------- Submit ----------
    async submitTransfer() {
        const payload = {
            action: 'initiate_transfer',
            product_id: $('#transferProductId').val(),
            from_location_id: $('#transferFromId').val(),
            to_location_id: $('#transferToId').val(),
            qty: $('#transfer_qty').val(),
            notes: $('#transfer_notes').val()
        };

        if (!payload.product_id || !payload.from_location_id ||
            !payload.to_location_id || !payload.qty) {
            this.toast('Please fill all required fields', 'warning');
            return;
        }
        if (payload.from_location_id === payload.to_location_id) {
            this.toast('Source and destination must be different', 'warning');
            return;
        }
        if (!this._validateTransferQty()) {
            this.toast('Quantity exceeds available stock', 'warning');
            return;
        }

        const $btn = $('#initiateTransferBtn').prop('disabled', true);
        $('#transferSpinner').removeClass('d-none');
        $('#transferBtnText').text('Transferring…');

        try {
            const res = await fetch('api/product_stocks/transfer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams(payload)
            });
            const data = await res.json();

            if (data.success) {
                this.toast(data.message || 'Transfer initiated', 'success');
                $('#transferStockModal').modal('hide');
                this.loadStocks();
                this.refreshReceiveBadge();
            } else {
                this.toast(data.message || 'Failed to initiate transfer', 'error');
            }
        } catch (e) {
            this.toast('Network error', 'error');
        } finally {
            $btn.prop('disabled', false);
            $('#transferSpinner').addClass('d-none');
            $('#transferBtnText').text('Initiate Transfer');
        }
    }



    // ============================================================
    // RECEIVE TRANSFERS
    // ============================================================
    async openReceiveModal() {
        // Clean up any orphan backdrops from prior close/open cycles
        this._cleanupModals();

        // Show spinner immediately
        $('#receiveStockBody').html(
            '<div class="text-center py-4"><div class="spinner-border text-success"></div></div>'
        );

        // Show (or re-show) the modal. `getOrCreateInstance` is idempotent and safe.
        const modalEl = document.getElementById('receiveStockModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        // Wait a tick for the modal to be fully in DOM + visible
        // then fetch the list
        await this._refreshReceiveList();
    }

    async receiveTransfer(id) {
        if (!confirm('Confirm receipt of this transfer? Stock will be added to the destination branch.')) return;

        const $btn = $(`.btn-receive-transfer[data-id="${id}"]`).prop('disabled', true);
        const orig = $btn.html();
        $btn.html('<span class="spinner-border spinner-border-sm"></span>');

        try {
            const res = await fetch('api/product_stocks/transfer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'receive_transfer', transfer_id: id })
            });
            const data = await res.json();
            this.toast(data.message || 'Done', data.success ? 'success' : 'error');

            if (data.success) {
                this.loadStocks();
                this.refreshReceiveBadge();
                // Refresh list INSIDE the already-open modal — don't reopen it
                this._refreshReceiveList();
            }
        } catch (e) {
            this.toast('Network error', 'error');
        } finally {
            $btn.prop('disabled', false).html(orig);
        }
    }

    // ============================================================
    // REFRESH LIST INSIDE THE ALREADY-OPEN RECEIVE MODAL
    // ============================================================
    async _refreshReceiveList() {
    const $body = $('#receiveStockBody');

    try {
        const res = await fetch('api/product_stocks/transfer.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action: 'pending_transfers' }),
            cache: 'no-store'
        });
        const data = await res.json();

        if (!data.success) {
            $body.html(`
                <div class="text-center py-5">
                    <i class="ti ti-alert-circle fs-1 text-danger mb-3 d-block"></i>
                    <h6>Failed to load transfers</h6>
                    <p class="text-muted small">${this.escapeHtml(data.message || 'Unknown error')}</p>
                    <button class="btn btn-sm btn-outline-primary" onclick="window.manageStocks._refreshReceiveList()">
                        <i class="ti ti-refresh me-1"></i> Try Again
                    </button>
                </div>
            `);
            return;
        }

        if (!data.data || !data.data.length) {
            $body.html(`
                <div class="text-center py-5">
                    <i class="ti ti-inbox fs-1 text-muted mb-3 d-block"></i>
                    <h6>No pending transfers</h6>
                    <p class="text-muted small">All transfers have been received or rejected</p>
                </div>
            `);
            return;
        }

        const cards = data.data.map(t => `
            <div class="pending-transfer-card">
                <div>
                    <div class="fw-bold">
                        <i class="ti ti-transfer me-1 text-info"></i>${this.escapeHtml(t.transfer_no)}
                    </div>
                    <div class="small text-muted mt-1">
                        <i class="ti ti-arrow-right me-1"></i>
                        ${this.escapeHtml(t.from_name || '?')} → ${this.escapeHtml(t.to_name || '?')}
                    </div>
                    <div class="small text-muted">
                        ${this._num(t.total_qty)} units • ${t.item_count} item(s) •
                        by ${this.escapeHtml(t.requested_by_name || 'Unknown')}
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-sm btn-outline-danger btn-reject-transfer"
                            data-id="${t.id}"
                            data-no="${this.escapeHtml(t.transfer_no)}"
                            data-route="${this.escapeHtml((t.from_name || '?') + ' → ' + (t.to_name || '?'))}">
                        <i class="ti ti-x me-1"></i>Reject
                    </button>
                    <button class="btn btn-sm btn-success btn-receive-transfer" data-id="${t.id}">
                        <i class="ti ti-package-import me-1"></i>Receive
                    </button>
                </div>
            </div>
        `).join('');

        $body.html(`
                <div class="mb-3">
                    <p class="text-muted small mb-0">
                        <i class="ti ti-info-circle me-1"></i>
                        These transfers are in transit. Confirm receipt to add stock to the destination branch.
                    </p>
                </div>
                ${cards}
            `);
        } catch (e) {
            console.error('_refreshReceiveList error', e);
            $body.html(`
                <div class="text-center py-5">
                    <i class="ti ti-wifi-off fs-1 text-danger mb-3 d-block"></i>
                    <h6>Network error</h6>
                    <p class="text-muted small">Could not reach the server</p>
                    <button class="btn btn-sm btn-outline-primary" onclick="window.manageStocks._refreshReceiveList()">
                        <i class="ti ti-refresh me-1"></i> Retry
                    </button>
                </div>
            `);
        }
    }

    // ============================================================
    // REJECT TRANSFER
    // ============================================================
    openRejectModal({ id, transfer_no, route }) {
        $('#rj_transfer_id').val(id);
        $('#rj_transfer_no').val(transfer_no || '');
        $('#rj_transfer_route').val(route || '');
        $('#rj_reason').val('');
        $('#rj_preset_reason').val('');

        new bootstrap.Modal(document.getElementById('rejectTransferModal')).show();
    }

    async submitRejectTransfer() {
        const id     = $('#rj_transfer_id').val();
        const reason = $('#rj_reason').val().trim();

        if (!reason) {
            this.toast('Please enter a rejection reason', 'warning');
            $('#rj_reason').focus();
            return;
        }

        const $btn = $('#rj_submitBtn').prop('disabled', true);
        $('#rj_spinner').removeClass('d-none');
        $('#rj_btnText').text('Rejecting…');

        try {
            const res = await fetch('api/product_stocks/transfer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'reject_transfer',
                    transfer_id: id,
                    reason: reason,
                })
            });
            const data = await res.json();

            if (data.success) {
                this.toast(data.message || 'Transfer rejected', 'success');
                $('#rejectTransferModal').modal('hide');

                // Refresh list, badge, and table — do NOT reopen receive modal
                this.loadStocks();
                this.refreshReceiveBadge();
                this._refreshReceiveList();
            } else {
                this.toast(data.message || 'Failed to reject transfer', 'error');
            }
        } catch (e) {
            this.toast('Network error', 'error');
        } finally {
            $btn.prop('disabled', false);
            $('#rj_spinner').addClass('d-none');
            $('#rj_btnText').text('Reject Transfer');
        }
    }

    // ============================================================
    // HELPERS
    // ============================================================
    _cleanupModals() {
        // If no modal is actually visible, remove orphan backdrops and reset body
        const $visibleModals = $('.modal.show');
        if ($visibleModals.length === 0) {
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css({
                overflow: '',
                paddingRight: ''
            });
        }
    }

    _showLoading() {
        $('#stockBody').html(`
            <tr>
                <td colspan="16" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Loading branch stocks...</p>
                </td>
            </tr>
        `);
        $('#stockSummary').empty();
    }

    _showError(message) {
        $('#stockBody').html(`
            <tr>
                <td colspan="16" class="text-center py-5">
                    <i class="ti ti-alert-circle fs-1 text-danger mb-3 d-block"></i>
                    <h5>Error Loading Data</h5>
                    <p class="text-muted">${this.escapeHtml(message)}</p>
                    <button class="btn btn-primary" onclick="window.manageStocks.loadStocks()">
                        <i class="ti ti-refresh me-2"></i> Try Again
                    </button>
                </td>
            </tr>
        `);
        $('#stockSummary').empty();
    }

    _updateBadge(id, count) {
        const $b = $('#' + id);
        if (count > 0) $b.text(count).removeClass('d-none');
        else $b.addClass('d-none');
    }

    _updateBulkActions() {
        const count = this.selectedRows.size;
        if (count > 0) {
            $('#selectedCount').text(`${count} ${count === 1 ? 'item' : 'items'} selected`);
            $('#bulkActions').removeClass('d-none');
        } else {
            $('#bulkActions').addClass('d-none');
        }
    }

    _syncSelectAll() {
        const total = $('.stock-checkbox').length;
        const checked = $('.stock-checkbox:checked').length;
        $('#selectAll').prop('checked', total > 0 && checked === total);
        $('#selectAll').prop('indeterminate', checked > 0 && checked < total);
    }

    _clearSelection() {
        this.selectedRows.clear();
        $('.stock-checkbox').prop('checked', false);
        $('#selectAll').prop('checked', false).prop('indeterminate', false);
        this._updateBulkActions();
    }

    _num(n) {
        const v = parseFloat(n || 0);
        return v.toLocaleString(undefined, { maximumFractionDigits: 2 });
    }

    _money(n) {
        const v = parseFloat(n || 0);
        return v.toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    _date(s) {
        if (!s) return '—';
        const d = new Date(s);
        return d.toLocaleString('en-US', {
            year: 'numeric', month: 'short', day: 'numeric',
            hour: '2-digit', minute: '2-digit'
        });
    }

    escapeHtml(text) {
        if (text === null || text === undefined) return '';
        const div = document.createElement('div');
        div.textContent = String(text);
        return div.innerHTML;
    }

    toast(message, type = 'info') {
        if (!message) return;
        const colors = {
            success: 'bg-success',
            error: 'bg-danger',
            warning: 'bg-warning text-dark',
            info: 'bg-info text-dark'
        };

        if (!$('#toastContainer').length) {
            $('body').append('<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index:9999"></div>');
        }

        const $t = $(`
            <div class="toast align-items-center text-white ${colors[type] || 'bg-secondary'} border-0" role="alert">
                <div class="d-flex">
                    <div class="toast-body">${this.escapeHtml(message)}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        `);
        $('#toastContainer').append($t);
        new bootstrap.Toast($t[0], { delay: 3000 }).show();
        $t.on('hidden.bs.toast', () => $t.remove());
    }

    // ============================================================
    // PENDING TRANSFERS BADGE
    // ============================================================
    async refreshReceiveBadge() {
        try {
            const res = await fetch('api/product_stocks/transfer.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action: 'pending_transfers_count' })
            });
            const data = await res.json();

            const $badge = $('#receiveBadge');
            const count = parseInt(data.count || 0);

            if (count > 0) {
                $badge.text(count).removeClass('d-none');
            } else {
                $badge.addClass('d-none').text('0');
            }
        } catch (e) {
            // Silent — don't bother the user with a network blip on the badge
        }
    }
}

// ============================================================
// Keyboard navigation for comboboxes
// ============================================================
$(document).on('keydown', '.combo-wrap input', function (e) {
    const $wrap = $(this).closest('.combo-wrap');
    const $results = $wrap.find('.combo-results');
    if (!$results.is(':visible')) return;

    const $items = $results.find('.combo-item');
    if (!$items.length) return;

    let $active = $items.filter('.active');
    let idx = $items.index($active);

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        idx = Math.min(idx + 1, $items.length - 1);
        $items.removeClass('active').eq(idx).addClass('active');
        $items.eq(idx)[0].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        idx = Math.max(idx - 1, 0);
        $items.removeClass('active').eq(idx).addClass('active');
        $items.eq(idx)[0].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter') {
        if (idx >= 0) {
            e.preventDefault();
            $items.eq(idx).trigger('click');
        }
    } else if (e.key === 'Escape') {
        $results.hide();
    }
});

// ============================================================
// BOOT
// ============================================================
$(function () {
    window.manageStocks = new ManageStocks();
});