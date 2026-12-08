/**
 * Stock Alerts — Low / Out of Stock per branch
 * Features:
 *   - Redis-backed server pagination
 *   - Race-safe fetches
 *   - Location / Type / Category / Status / Sort filters
 *   - No DataTables
 *   - Summary strip
 *   - Export to CSV
 */
class StockAlertsManager {
    constructor() {
        this.currentPage = 1;
        this.perPage = 50;
        this.filters = {
            search: '',
            location_id: 'all',
            location_type: '',
            category_id: 'all',
            status: '',
            sort_by: 'current_stock',
            sort_dir: 'ASC',
        };
        this.isLoading = false;
        this._reqSeq = 0;
        this._currentReqId = 0;
        this._searchTimer = null;

        this.init();
    }

    init() {
        this.bindEvents();
        this.loadFilterOptions();
        this.loadSummary();
        this.loadStockAlerts();
    }

    // ============================================================
    // EVENTS
    // ============================================================
    bindEvents() {
        // -------- Search (debounced) --------
        $(document).on('input', '.stock-search', (e) => {
            clearTimeout(this._searchTimer);
            this._searchTimer = setTimeout(() => {
                this.filters.search = $(e.target).val().trim();
                this.currentPage = 1;
                this.loadStockAlerts();
            }, 400);
        });

        // -------- Location --------
        $(document).on('click', '.location-dropdown .dropdown-item', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const id = $el.data('id');
            const name = $el.text().trim();

            $('.location-dropdown .dropdown-item').removeClass('active');
            $el.addClass('active');
            this._setDropdownLabel('.location-dropdown', id === '' ? 'All Locations' : name);

            this.filters.location_id = id === '' ? 'all' : id;
            this.currentPage = 1;
            this.loadStockAlerts();
        });

        // -------- Type --------
        $(document).on('click', '.type-dropdown .dropdown-item', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const type = $el.data('type') || '';

            $('.type-dropdown .dropdown-item').removeClass('active');
            $el.addClass('active');
            const label = type ? type.charAt(0).toUpperCase() + type.slice(1) + 's' : 'All Types';
            this._setDropdownLabel('.type-dropdown', label);

            this.filters.location_type = type;
            this.currentPage = 1;
            this.loadStockAlerts();
        });

        // -------- Category --------
        $(document).on('click', '.category-dropdown .dropdown-item', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const id = $el.data('id');
            const name = $el.text().trim();

            $('.category-dropdown .dropdown-item').removeClass('active');
            $el.addClass('active');
            this._setDropdownLabel('.category-dropdown', id === '' ? 'Category' : name);

            this.filters.category_id = id === '' ? 'all' : id;
            this.currentPage = 1;
            this.loadStockAlerts();
        });

        // -------- Status --------
        $(document).on('click', '.status-dropdown .dropdown-item', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const status = $el.data('status') || '';

            $('.status-dropdown .dropdown-item').removeClass('active');
            $el.addClass('active');
            const labels = { '': 'Status', low: 'Low Stock', out: 'Out of Stock' };
            this._setDropdownLabel('.status-dropdown', labels[status] || 'Status');

            this.filters.status = status;
            this.currentPage = 1;
            this.loadStockAlerts();
        });

        // -------- Sort --------
        $(document).on('click', '.sort-dropdown .dropdown-item', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const [by, dir] = String($el.data('sort') || '').split('|');

            $('.sort-dropdown .dropdown-item').removeClass('active');
            $el.addClass('active');
            this._setDropdownLabel('.sort-dropdown', $el.text().trim());

            this.filters.sort_by = by;
            this.filters.sort_dir = dir;
            this.currentPage = 1;
            this.loadStockAlerts();
        });

        // -------- Clear --------
        $(document).on('click', '.clear-filters', () => this.clearFilters());

        // -------- Pagination --------
        $(document).on('click', '#alertsPagination .page-link', (e) => {
            e.preventDefault();
            const $el = $(e.currentTarget);
            const page = parseInt($el.data('page'));
            if (!page || page === this.currentPage) return;
            if (page < 1) return;
            this.currentPage = page;
            this.loadStockAlerts();
            $('html, body').animate({ scrollTop: 0 }, 200);
        });

        // -------- Page size --------
        $(document).on('change', '#alertsPageSize', (e) => {
            this.perPage = parseInt($(e.target).val()) || 50;
            this.currentPage = 1;
            this.loadStockAlerts();
        });

        // -------- Row actions --------
        $(document).on('click', '.btn-view-alert', (e) => {
            const data = $(e.currentTarget).data('alert');
            this.viewAlert(data);
        });

        $(document).on('click', '.btn-adjust-alert', (e) => {
            const data = $(e.currentTarget).data('alert');
            const params = new URLSearchParams({
                product_id:   data.product_id,
                location_id:  data.location_id,
                stock_id:     data.id,
                product_name: data.product_name,
                sku:          data.sku,
            });
            window.location.href = `stock-adjustment?${params}`;
        });

        // -------- Export --------
        $(document).on('click', '.export-excel-btn', (e) => {
            e.preventDefault();
            this.exportToExcel();
        });

        // -------- Select-all --------
        $(document).on('change', '#select-all', (e) => {
            $('.stock-checkbox').prop('checked', $(e.target).is(':checked'));
        });
    }

    _setDropdownLabel(selector, text) {
        const $btn = $(selector + ' .btn');
        // Replace only text nodes, keep the icon
        $btn.contents().filter((_, n) => n.nodeType === 3).first().replaceWith(' ' + text + ' ');
    }

    clearFilters() {
        this.filters = {
            search: '',
            location_id: 'all',
            location_type: '',
            category_id: 'all',
            status: '',
            sort_by: 'current_stock',
            sort_dir: 'ASC',
        };
        this.currentPage = 1;
        this.perPage = 50;

        $('.stock-search').val('');
        $('#alertsPageSize').val('50');

        $('.dropdown-item').removeClass('active');
        $('.location-dropdown .dropdown-item[data-id=""]').addClass('active');
        $('.type-dropdown .dropdown-item[data-type=""]').addClass('active');
        $('.category-dropdown .dropdown-item[data-id=""]').addClass('active');
        $('.status-dropdown .dropdown-item[data-status=""]').addClass('active');
        $('.sort-dropdown .dropdown-item[data-sort="current_stock|ASC"]').addClass('active');

        this._setDropdownLabel('.location-dropdown', 'All Locations');
        this._setDropdownLabel('.type-dropdown', 'All Types');
        this._setDropdownLabel('.category-dropdown', 'Category');
        this._setDropdownLabel('.status-dropdown', 'Status');
        this._setDropdownLabel('.sort-dropdown', 'Sort');

        this.loadStockAlerts();
    }

    // ============================================================
    // FILTER OPTIONS
    // ============================================================
    async loadFilterOptions() {
        try {
            const res = await fetch('api/product_stocks/stock_alerts.php?action=get_filters', { cache: 'no-store' });
            const data = await res.json();
            if (!data.success) return;

            const $loc = $('.location-dropdown .dropdown-menu').empty();
            $loc.append(`<li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Locations</a></li>`);
            (data.data.locations || []).forEach(l => {
                const icon = l.type === 'warehouse' ? '🏭' : l.type === 'depot' ? '📦' : '🏪';
                $loc.append(`<li><a href="javascript:void(0);" class="dropdown-item" data-id="${l.id}">${icon} ${this.escapeHtml(l.name)}</a></li>`);
            });

            const $cat = $('.category-dropdown .dropdown-menu').empty();
            $cat.append(`<li><a href="javascript:void(0);" class="dropdown-item active" data-id="">All Categories</a></li>`);
            (data.data.categories || []).forEach(c => {
                $cat.append(`<li><a href="javascript:void(0);" class="dropdown-item" data-id="${c.id}">${this.escapeHtml(c.name)}</a></li>`);
            });
        } catch (e) {
            console.warn('loadFilterOptions failed', e);
        }
    }

    // ============================================================
    // LOAD ALERTS
    // ============================================================
    async loadStockAlerts() {
        const myReqId = ++this._reqSeq;
        this._currentReqId = myReqId;
        this.isLoading = true;
        this.showLoading();

        try {
            const params = new URLSearchParams({
                action: 'get_alerts',
                page: this.currentPage,
                per_page: this.perPage,
            });
            if (this.filters.search) params.set('search', this.filters.search);
            if (this.filters.location_id !== 'all') params.set('location_id', this.filters.location_id);
            if (this.filters.location_type) params.set('location_type', this.filters.location_type);
            if (this.filters.category_id !== 'all') params.set('category_id', this.filters.category_id);
            if (this.filters.status) params.set('status', this.filters.status);
            params.set('sort_by', this.filters.sort_by);
            params.set('sort_dir', this.filters.sort_dir);

            const res = await fetch(`api/product_stocks/stock_alerts.php?${params}`, { cache: 'no-store' });
            const text = await res.text();
            let data;
            try { data = JSON.parse(text); }
            catch (e) { throw new Error('Server returned invalid JSON'); }

            if (myReqId !== this._currentReqId) return;

            if (!data.success) {
                this.showError(data.error || 'Failed to load stock alerts');
                return;
            }

            this.renderRows(data.data);
            this.renderPagination(data.pagination);
        } catch (e) {
            if (myReqId !== this._currentReqId) return;
            console.error('loadStockAlerts', e);
            this.showError(e.message || 'Network error');
        } finally {
            if (myReqId === this._currentReqId) {
                this.isLoading = false;
                this.hideLoading();
            }
        }
    }

    // ============================================================
    // RENDER
    // ============================================================
    renderRows(items) {
        const $tbody = $('#alertsBody').empty();

        if (!items || items.length === 0) {
            $tbody.html(`
                <tr>
                    <td colspan="11" class="text-center py-5">
                        <i class="ti ti-package-off fs-1 text-muted mb-3 d-block"></i>
                        <h5>No Low Stock Items</h5>
                        <p class="text-muted">Everything looks healthy.</p>
                    </td>
                </tr>
            `);
            return;
        }

        const frag = document.createDocumentFragment();

        items.forEach(item => {
            const isOut = item.current_stock <= 0;
            const stock = parseFloat(item.current_stock);
            const reorder = parseFloat(item.reorder_level);
            const gap = stock - reorder;
            const price = parseFloat(item.effective_price || 0);

            const rowClass = isOut ? 'stock-critical' : 'stock-warning';
            const statusBadge = isOut
                ? `<span class="badge bg-danger">Out of Stock</span>`
                : `<span class="badge bg-warning text-dark">Low Stock</span>`;

            const typeBadgeClass = {
                warehouse: 'bg-primary',
                branch:    'bg-success',
                depot:     'bg-warning text-dark',
            }[item.location_type] || 'bg-secondary';

            const alertData = {
                id: item.id,
                product_id: item.product_id,
                location_id: item.location_id,
                product_name: item.product_name,
                sku: item.sku,
                location_name: item.location_name,
                location_type: item.location_type,
                current_stock: stock,
                reorder_level: reorder,
                category_name: item.category_name,
                price: price,
            };

            const tr = document.createElement('tr');
            tr.className = rowClass;
            tr.innerHTML = `
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" class="stock-checkbox" data-id="${item.id}">
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td>
                    <i class="ti ti-map-pin me-1 text-muted"></i>${this.escapeHtml(item.location_name)}
                </td>
                <td><span class="badge ${typeBadgeClass}">${this.escapeHtml(item.location_type)}</span></td>
                <td>
                    <div class="d-flex flex-column">
                        <span class="fw-semibold">${this.escapeHtml(item.product_name)}</span>
                        ${item.sku ? `<small class="text-muted"><code>${this.escapeHtml(item.sku)}</code></small>` : ''}
                    </div>
                </td>
                <td>${this.escapeHtml(item.category_name || 'Uncategorized')}</td>
                <td class="text-end fw-bold ${isOut ? 'text-danger' : 'text-warning'}">${this.fmtNum(stock)}</td>
                <td class="text-end text-muted">${this.fmtNum(reorder)}</td>
                <td class="text-end ${gap < 0 ? 'text-danger fw-bold' : ''}">${this.fmtNum(gap)}</td>
                <td class="text-end">${this.fmtMoney(price)}</td>
                <td>${statusBadge}</td>
                <td class="text-end">
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info btn-view-alert"
                                data-alert='${this.jsonAttr(alertData)}' title="View">
                            <i class="ti ti-eye"></i>
                        </button>
                        <button class="btn btn-outline-warning btn-adjust-alert"
                                data-alert='${this.jsonAttr(alertData)}' title="Adjust Stock">
                            <i class="ti ti-edit"></i>
                        </button>
                    </div>
                </td>
            `;
            frag.appendChild(tr);
        });

        $tbody[0].appendChild(frag);
    }

    renderPagination(p) {
        const $c = $('#alertsPagination').empty();
        if (!p || p.total_items === 0) {
            $('#alertsPaginationInfo').text('No items');
            return;
        }

        const start = ((p.current_page - 1) * p.per_page) + 1;
        const end = Math.min(p.current_page * p.per_page, p.total_items);

        $('#alertsPaginationInfo').html(
            `Showing <strong>${start}</strong> to <strong>${end}</strong> of <strong>${p.total_items.toLocaleString()}</strong>`
        );

        if (p.total_pages <= 1) return;

        const mkItem = (page, label, disabled, active) => `
            <li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" data-page="${page}">${label}</a>
            </li>`;

        const html = [];
        html.push(mkItem(p.current_page - 1, '&laquo;', p.current_page === 1, false));

        const maxVisible = 7;
        let s = Math.max(1, p.current_page - Math.floor(maxVisible / 2));
        let e = Math.min(p.total_pages, s + maxVisible - 1);
        if (e - s + 1 < maxVisible) s = Math.max(1, e - maxVisible + 1);

        if (s > 1) {
            html.push(mkItem(1, '1', false, false));
            if (s > 2) html.push(`<li class="page-item disabled"><span class="page-link">…</span></li>`);
        }
        for (let i = s; i <= e; i++) {
            html.push(mkItem(i, i, false, i === p.current_page));
        }
        if (e < p.total_pages) {
            if (e < p.total_pages - 1) html.push(`<li class="page-item disabled"><span class="page-link">…</span></li>`);
            html.push(mkItem(p.total_pages, p.total_pages, false, false));
        }

        html.push(mkItem(p.current_page + 1, '&raquo;', p.current_page === p.total_pages, false));

        $c.html(html.join(''));
    }

    // ============================================================
    // SUMMARY
    // ============================================================
    async loadSummary() {
        try {
            const res = await fetch('api/product_stocks/stock_alerts.php?action=get_summary', { cache: 'no-store' });
            const data = await res.json();
            if (!data.success) return;
            $('#summaryOut').text(data.data.out_of_stock.toLocaleString());
            $('#summaryLow').text(data.data.low_stock.toLocaleString());
            $('#summaryTotal').text(data.data.total_alerts.toLocaleString());
        } catch (e) { /* silent */ }
    }

    // ============================================================
    // VIEW MODAL
    // ============================================================
    viewAlert(data) {
        const stock = parseFloat(data.current_stock || 0);
        const reorder = parseFloat(data.reorder_level || 0);
        const price = parseFloat(data.price || 0);
        const isOut = stock <= 0;

        const body = `
            <div class="p-3">
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div>
                        <h5 class="fw-bold mb-1">${this.escapeHtml(data.product_name)}</h5>
                        <div class="text-muted small">
                            ${data.sku ? `<code>${this.escapeHtml(data.sku)}</code> • ` : ''}
                            ${this.escapeHtml(data.location_name)} • ${this.escapeHtml(data.location_type)}
                        </div>
                    </div>
                    <span class="badge ${isOut ? 'bg-danger' : 'bg-warning text-dark'}">
                        ${isOut ? 'Out of Stock' : 'Low Stock'}
                    </span>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="border rounded p-3">
                            <small class="text-muted d-block">Current Stock</small>
                            <span class="fs-3 fw-bold ${isOut ? 'text-danger' : 'text-warning'}">${this.fmtNum(stock)}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3">
                            <small class="text-muted d-block">Reorder Level</small>
                            <span class="fs-3">${this.fmtNum(reorder)}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3">
                            <small class="text-muted d-block">Gap</small>
                            <span class="fs-5 ${stock - reorder < 0 ? 'text-danger' : ''}">${this.fmtNum(stock - reorder)}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="border rounded p-3">
                            <small class="text-muted d-block">Branch Price</small>
                            <span class="fs-5">${this.fmtMoney(price)}</span>
                        </div>
                    </div>
                </div>
            </div>
        `;

        if ($('#viewAlertModal').length === 0) {
            $('body').append(`
                <div class="modal fade" id="viewAlertModal" tabindex="-1">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header bg-info text-white">
                                <h5 class="modal-title"><i class="ti ti-alert-triangle me-2"></i>Stock Alert</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body p-0"></div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            </div>
                        </div>
                    </div>
                </div>
            `);
        }
        $('#viewAlertModal .modal-body').html(body);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('viewAlertModal')).show();
    }

    // ============================================================
    // EXPORT
    // ============================================================
    exportToExcel() {
        const params = new URLSearchParams({ action: 'export_excel' });
        Object.entries(this.filters).forEach(([k, v]) => {
            if (v !== null && v !== '' && v !== 'all') params.set(k, v);
        });

        const iframe = document.createElement('iframe');
        iframe.style.display = 'none';
        iframe.src = `api/product_stocks/export_stock_alerts.php?${params}`;
        document.body.appendChild(iframe);
        setTimeout(() => document.body.removeChild(iframe), 5000);
    }

    // ============================================================
    // UI STATES
    // ============================================================
    showLoading() {
        $('#alertsBody').html(`
            <tr class="loading-row">
                <td colspan="11" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="mt-2 text-muted">Loading low stock items…</p>
                </td>
            </tr>
        `);
    }

    hideLoading() { $('.loading-row').remove(); }

    showError(message) {
        $('#alertsBody').html(`
            <tr>
                <td colspan="11" class="text-center py-5">
                    <i class="ti ti-alert-circle fs-1 text-danger mb-3 d-block"></i>
                    <h5>Error Loading Data</h5>
                    <p class="text-muted">${this.escapeHtml(message)}</p>
                    <button class="btn btn-primary" onclick="window.stockManager.loadStockAlerts()">
                        <i class="ti ti-refresh me-1"></i> Try Again
                    </button>
                </td>
            </tr>
        `);
    }

    // ============================================================
    // HELPERS
    // ============================================================
    fmtNum(n) {
        return parseFloat(n || 0).toLocaleString(undefined, { maximumFractionDigits: 2 });
    }

    fmtMoney(n) {
        return parseFloat(n || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    escapeHtml(s) {
        if (s === null || s === undefined) return '';
        const d = document.createElement('div');
        d.textContent = String(s);
        return d.innerHTML;
    }

    jsonAttr(obj) {
        return this.escapeHtml(JSON.stringify(obj));
    }
}

$(function () {
    window.stockManager = new StockAlertsManager();
});