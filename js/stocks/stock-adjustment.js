// ============================================================
// Stock Adjustment — Branch-specific stock & pricing
// ============================================================

function debounce(fn, wait) {
    let t;
    return function () {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, arguments), wait);
    };
}

// ---------- State ----------
let currentPage = 1;
let pageSize = 50;
let filters = {
    search: '',
    location_id: 'all',
    status: 'all',
    date_from: '',
    date_to: ''
};
let totalRecords = 0;
let selectedMovements = new Set();
let allLocations = [];

$(function () {
    loadLocations();
    loadPendingStocks();
    setupEventListeners();
    setupAddStockModal();
    setupEditModal();
    setupDeleteModal();

    // Auto-open Add Stock modal immediately if coming from another page or via action=add_stock
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('action') === 'add_stock' || urlParams.get('open') === 'add-stock' || window.location.hash === '#add-stock') {
        setTimeout(function () {
            $('#add-stock').modal('show');
            if (window.history && window.history.replaceState) {
                const cleanUrl = window.location.pathname;
                window.history.replaceState({}, document.title, cleanUrl);
            }
        }, 150);
    }
});

document.addEventListener('DOMContentLoaded', function () {
    loadPendingStocks(1);
});

// ============================================================
// LOCATIONS
// ============================================================
function loadLocations() {
    $.getJSON('api/locations/get_locations.php')
        .done(function (res) {
            if (!res.success) {
                console.warn('Locations API error:', res.error);
                return;
            }
            allLocations = res.locations || [];
            renderLocationFilter(res.locations || []);
            renderLocationSelect(res.locations || [], res.links || []);
        })
        .fail(function () {
            console.error('Failed to fetch locations');
        });
}

function renderLocationFilter(locations) {
    const $list = $('.location-list');
    $list.empty();

    $list.append(`
        <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-location" data-id="all">
            <i class="ti ti-building-warehouse me-2"></i> All Locations
        </a>
    `);

    locations.forEach(loc => {
        const icon = loc.type === 'warehouse' ? 'ti ti-building-warehouse'
                   : loc.type === 'branch'    ? 'ti ti-building'
                   : loc.type === 'depot'     ? 'ti ti-package'
                   : 'ti ti-map-pin';
        $list.append(`
            <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-location"
               data-id="${loc.id}" data-name="${escapeHtml(loc.name)}">
                <i class="${icon} me-2"></i> ${escapeHtml(loc.name)}
            </a>
        `);
    });
}

/**
 * Fill the "Add Stock" location <select>.
 * If the tenant has warehouses with linked branches → show grouped.
 * Otherwise → flat list of all locations.
 */
function renderLocationSelect(locations, links) {
    const $select = $('#warehouseSelect');
    $select.html('<option value="">Select Branch / Store</option>');

    if (!locations.length) {
        $select.html('<option value="">No locations found — please create one</option>');
        return;
    }

    const warehouses = locations.filter(l => l.type === 'warehouse');
    const branches    = locations.filter(l => l.type === 'branch');
    const depots      = locations.filter(l => l.type === 'depot');

    // Build warehouse → branch map
    const warehouseMap = {};
    links.forEach(link => {
        if (!warehouseMap[link.warehouse_id]) warehouseMap[link.warehouse_id] = [];
        warehouseMap[link.warehouse_id].push(parseInt(link.branch_id));
    });

    const linkedBranchIds = new Set(
        Object.values(warehouseMap).flat().map(Number)
    );

    if (warehouses.length > 0) {
        warehouses.forEach(wh => {
            $select.append(`<option value="${wh.id}" class="fw-bold">🏭 ${escapeHtml(wh.name)} (Warehouse)</option>`);
            const linked = branches.filter(b => (warehouseMap[wh.id] || []).includes(parseInt(b.id)));
            linked.forEach(b => {
                $select.append(`<option value="${b.id}">&nbsp;&nbsp;&nbsp;↳ 🏪 ${escapeHtml(b.name)}</option>`);
            });
        });
    }

    // Branches not linked to any warehouse
    const unlinked = branches.filter(b => !linkedBranchIds.has(parseInt(b.id)));
    if (unlinked.length > 0) {
        if (warehouses.length > 0) {
            $select.append(`<option disabled class="fw-bold text-uppercase text-secondary">Other Branches</option>`);
        }
        unlinked.forEach(b => {
            $select.append(`<option value="${b.id}">🏪 ${escapeHtml(b.name)}</option>`);
        });
    }

    if (depots.length > 0) {
        if (warehouses.length > 0 || branches.length > 0) {
            $select.append(`<option disabled class="fw-bold text-uppercase text-secondary">Depots</option>`);
        }
        depots.forEach(d => {
            $select.append(`<option value="${d.id}">📦 ${escapeHtml(d.name)}</option>`);
        });
    }
}

// ============================================================
// ADD STOCK MODAL
// ============================================================
function setupAddStockModal() {
    // Product search
    $('#productSearch').on('keyup', debounce(function () {
        const q = $(this).val().trim();
        const $box = $('#productResults');
        $('#productId').val('');

        if (q.length < 2) {
            $box.hide().empty();
            return;
        }

        $.getJSON('api/product_stocks/search.php?q=' + encodeURIComponent(q))
            .done(function (res) {
                $box.empty();
                if (!res.success || !res.data || res.data.length === 0) {
                    $box.hide();
                    return;
                }
                res.data.forEach(p => {
                    const label = `${p.sku ? '[' + p.sku + '] ' : ''}${p.name}${p.unit ? ' - ' + p.unit : ''}`;
                    const $item = $(`<button type="button" class="list-group-item list-group-item-action"></button>`)
                        .text(label)
                        .attr('data-id', p.id);

                    $item.on('click', function () {
                        $('#productSearch').val(label);
                        $('#productId').val(p.id);

                        // Try to fetch branch-specific price first; fallback to global
                        loadBranchPriceIfAvailable().then(() => {
                            // Only prefill from global if branch lookup didn't set anything
                            if (!$('#sellingPrice').val() && p.price) {
                                $('#sellingPrice').val(p.price);
                            }
                            if (!$('#costPerUnit').val() && p.cost) {
                                $('#costPerUnit').val(p.cost);
                            }
                            updatePricingPreview();
                        });

                        $box.hide().empty();
                    });

                    $box.append($item);
                });
                $box.show();
            })
            .fail(function () {
                $box.hide().empty();
            });
    }, 300));

    // Hide product results on outside click
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#productResults, #productSearch').length) {
            $('#productResults').hide();
        }
    });

    // Submit
    $('#stockForm').on('submit', function (e) {
        e.preventDefault();
        const form = this;
        const fd = new FormData(form);

        if (!fd.get('product_id')) {
            showToast('Please choose a product from the list.', 'warning');
            return;
        }
        if (!fd.get('location_id')) {
            showToast('Please select a branch/location.', 'warning');
            return;
        }
        if (!fd.get('quantity') || parseFloat(fd.get('quantity')) <= 0) {
            showToast('Quantity must be greater than 0.', 'warning');
            return;
        }

        $('#saveStockBtn').prop('disabled', true);
        $('#stockSpinner').removeClass('d-none');

        $.ajax({
            url: 'api/product_stocks/request.php',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (res) {
                if (res.status === 'pending' || res.status === 'approved') {
                    $('#add-stock').modal('hide');
                    form.reset();
                    $('#productId').val('');
                    showToast(res.message || 'Stock submitted for approval', 'success');
                    loadPendingStocks(1);
                } else {
                    showToast(res.message || 'Failed to save stock', 'error');
                }
            },
            error: function (xhr) {
                let msg = 'Server error';
                try {
                    const json = JSON.parse(xhr.responseText);
                    msg = json.message || msg;
                } catch (e) {
                    msg = xhr.status + ' ' + xhr.statusText;
                }
                showToast(msg, 'error');
            },
            complete: function () {
                $('#saveStockBtn').prop('disabled', false);
                $('#stockSpinner').addClass('d-none');
            }
        });
    });
}

// ============================================================
// PENDING LIST
// ============================================================
function setupEventListeners() {
    // Search
    let searchTimeout;
    $('#searchPending').on('input', function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            filters.search = $(this).val();
            currentPage = 1;
            loadPendingStocks();
            $('.clear-search').toggle(!!$(this).val());
        }, 500);
    });

    $('.clear-search').on('click', function () {
        $('#searchPending').val('');
        filters.search = '';
        loadPendingStocks();
        $(this).hide();
    });

    // Location filter
    $(document).on('click', '.filter-location', function () {
        const id = $(this).data('id');
        const name = $(this).data('name') || 'All Locations';
        filters.location_id = id;
        $('#locationFilterText').text(id === 'all' ? 'Warehouse' : name);
        updateFilterBadge('locationFilterBadge', id !== 'all' ? 1 : 0);
        currentPage = 1;
        loadPendingStocks();
    });

    // Status filter
    $(document).on('click', '.filter-status', function () {
        filters.status = $(this).data('status');
        updateFilterBadge('statusFilterBadge', filters.status !== 'all' ? 1 : 0);
        currentPage = 1;
        loadPendingStocks();
    });

    // Date range
    $('#applyDateRange').on('click', function () {
        filters.date_from = $('#dateFrom').val();
        filters.date_to   = $('#dateTo').val();
        updateFilterBadge('dateFilterBadge', (filters.date_from || filters.date_to) ? 1 : 0);
        currentPage = 1;
        loadPendingStocks();
    });

    $('#clearDateRange').on('click', function () {
        $('#dateFrom, #dateTo').val('');
        filters.date_from = filters.date_to = '';
        updateFilterBadge('dateFilterBadge', 0);
        currentPage = 1;
        loadPendingStocks();
    });

    // Page size
    $('#pageSize').on('change', function () {
        pageSize = parseInt($(this).val());
        currentPage = 1;
        loadPendingStocks();
    });

    // Clear all filters
    $('#clearFiltersBtn, #clearAllFilters').on('click', clearAllFilters);

    // Export
    $(document).on('click', '.export-option', function (e) {
        e.preventDefault();
        exportData($(this).data('format'));
        const dd = bootstrap.Dropdown.getInstance(document.getElementById('exportBtn'));
        if (dd) dd.hide();
    });

    // Bulk selection
    $('#select-all').on('change', function () {
        const checked = $(this).is(':checked');
        $('tbody input[type="checkbox"]').prop('checked', checked);
        if (checked) {
            $('tbody input[type="checkbox"]').each(function () {
                const id = $(this).data('id');
                if (id) selectedMovements.add(String(id));
            });
        } else {
            selectedMovements.clear();
        }
        updateBulkActions();
    });

    $(document).on('change', 'tbody input[type="checkbox"]', function () {
        const id = String($(this).data('id'));
        if ($(this).is(':checked')) selectedMovements.add(id);
        else selectedMovements.delete(id);
        updateBulkActions();
        updateSelectAllCheckbox();
    });

    $('#bulkApproveBtn').on('click', () => bulkUpdateStatus('approved'));
    $('#bulkRejectBtn').on('click', () => bulkUpdateStatus('rejected'));
    $('#clearSelectionBtn').on('click', clearSelection);

    // Location dropdown search
    $('#locationSearch').on('input', function () {
        const s = $(this).val().toLowerCase();
        $('.filter-location').each(function () {
            $(this).toggle($(this).text().toLowerCase().includes(s));
        });
    });
}

function loadPendingStocks(page) {
    if (page) currentPage = page;

    showLoading();

    const params = new URLSearchParams({
        page: currentPage,
        limit: pageSize,
        search: filters.search,
        location_id: filters.location_id !== 'all' ? filters.location_id : '',
        status: filters.status !== 'all' ? filters.status : '',
        date_from: filters.date_from,
        date_to: filters.date_to
    });

    fetch(`api/product_stocks/pending_list.php?${params}`)
        .then(r => r.json())
        .then(data => {
            if (data.status !== 'success') {
                showError('Failed to load pending stocks: ' + (data.message || 'Unknown error'));
                return;
            }
            totalRecords = data.total;
            renderTable(data.data);
            renderPagination(data.pages);
            updatePaginationInfo();
            updateActiveFiltersDisplay();
        })
        .catch(err => {
            console.error(err);
            showError('Network error while loading data');
        });
}

function renderTable(rows) {
    const $tbody = $('#pendingTable tbody');
    $tbody.empty();

    if (!rows || rows.length === 0) {
        showEmptyState();
        return;
    }

    rows.forEach(row => {
        const statusColor = row.status === 'pending' ? 'warning'
                          : row.status === 'approved' ? 'success'
                          : 'danger';
        const isSelected = selectedMovements.has(String(row.id));

        const $tr = $(`
            <tr>
                <td>
                    <input type="checkbox" data-id="${row.id}" ${isSelected ? 'checked' : ''}>
                </td>
                <td>${escapeHtml(row.location_name || '-')}</td>
                <td>
                    <span class="text-truncate d-inline-block" style="max-width:200px;"
                          title="${escapeHtml(row.product_name || '')}">
                        ${escapeHtml(row.product_name || '-')}
                    </span>
                </td>
                <td class="text-end">${row.selling_price ? parseFloat(row.selling_price).toFixed(2) : '—'}</td>
                <td>${escapeHtml(row.person || '-')}</td>
                <td>${formatDateTime(row.created_at)}</td>
                <td class="text-end fw-bold">${Math.round(row.qty || 0).toLocaleString()}</td>
                <td>
                    <span class="badge status-badge bg-${statusColor}">
                        ${capitalize(row.status)}
                    </span>
                </td>
                <td class="action-buttons text-end">
                    <div class="btn-group btn-group-sm" role="group">
                        <button class="btn btn-outline-info" data-action="view" data-id="${row.id}" title="View">
                            <i class="ti ti-eye"></i>
                        </button>
                        ${row.status === 'pending' ? `
                            <button class="btn btn-outline-success" data-action="approve" data-id="${row.id}" title="Approve">
                                <i class="ti ti-check"></i>
                            </button>
                            <button class="btn btn-outline-danger" data-action="reject" data-id="${row.id}" title="Reject">
                                <i class="ti ti-x"></i>
                            </button>
                            <button class="btn btn-outline-warning" data-action="edit" data-id="${row.id}" title="Edit">
                                <i class="ti ti-edit"></i>
                            </button>
                        ` : `
                            <button class="btn btn-outline-secondary" data-action="undo" data-id="${row.id}" title="Undo">
                                <i class="ti ti-arrow-back"></i>
                            </button>
                        `}
                        <button class="btn btn-outline-danger" data-action="delete" data-id="${row.id}" title="Delete">
                            <i class="ti ti-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `);

        $tbody.append($tr);
    });

    updateSelectAllCheckbox();
}

// Delegated action handler (works for dynamic rows)
$(document).on('click', '[data-action]', function () {
    const action = $(this).data('action');
    const id = $(this).data('id');

    if (action === 'view')    viewDetails(id);
    if (action === 'approve') approveMovement(id);
    if (action === 'reject')  rejectMovement(id);
    if (action === 'undo')    undoMovement(id);
    if (action === 'edit')    editMovement(id);
    if (action === 'delete')  deleteMovement(id);
});

// ============================================================
// APPROVE / REJECT / UNDO
// ============================================================
function approveMovement(id) {
    if (!confirm('Approve this stock movement?')) return;

    fetch(`api/product_stocks/approve.php?id=${id}`)
        .then(r => r.json())
        .then(d => {
            showToast(d.message || 'Done', d.status === 'success' ? 'success' : 'error');
            if (d.status === 'success') loadPendingStocks();
        })
        .catch(() => showToast('Network error', 'error'));
}

function rejectMovement(id) {
    const reason = prompt('Enter rejection reason:');
    if (reason === null) return;

    fetch('api/product_stocks/reject.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ id, reason })
    })
        .then(r => r.json())
        .then(res => {
            showToast(res.message || 'Done', res.status === 'success' ? 'success' : 'error');
            if (res.status === 'success') loadPendingStocks();
        })
        .catch(() => showToast('Network error', 'error'));
}

function undoMovement(id) {
    const password = prompt('Enter your password to undo:');
    if (!password) return;

    fetch('api/product_stocks/undo.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ id, password })
    })
        .then(r => r.json())
        .then(json => {
            showToast(json.message || 'Done', json.status === 'success' ? 'success' : 'error');
            if (json.status === 'success') loadPendingStocks();
        })
        .catch(() => showToast('Network error', 'error'));
}

// ============================================================
// DETAILS MODAL
// ============================================================
function viewDetails(id) {
    fetch(`api/product_stocks/view_details.php?id=${id}`)
        .then(r => r.json())
        .then(json => {
            if (json.status !== 'success') {
                showToast('Failed to load details', 'error');
                return;
            }
            const d = json.data;
            const statusColor = d.status === 'approved' ? 'success'
                              : d.status === 'rejected' ? 'danger'
                              : 'warning';

            document.querySelector('#detailsModal .modal-body').innerHTML = `
                <div class="p-2">
                    <div class="mb-3 text-center">
                        <h5 class="fw-bold mb-1">${escapeHtml(d.product_name || '-')}</h5>
                        <span class="badge rounded-pill bg-${statusColor} px-3 py-2 text-uppercase">${escapeHtml(d.status)}</span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="border rounded p-2">
                                <h6 class="fw-semibold text-secondary mb-1">Requested By</h6>
                                <p class="mb-0">${escapeHtml(d.requested_by_name || '-')}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-2">
                                <h6 class="fw-semibold text-secondary mb-1">Approved By</h6>
                                <p class="mb-0">${escapeHtml(d.approved_by_name || '-')}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-2 bg-light">
                                <h6 class="fw-semibold text-secondary mb-1">Previous Stock</h6>
                                <p class="mb-0 fw-bold text-primary">${d.previous_stock ?? '-'}</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="border rounded p-2 bg-light">
                                <h6 class="fw-semibold text-secondary mb-1">Requested Qty</h6>
                                <p class="mb-0 fw-bold text-success">${d.qty ?? '-'}</p>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="border rounded p-3 mt-2">
                                <h6 class="fw-semibold text-secondary mb-1">Location</h6>
                                <p class="mb-0">${escapeHtml(d.location_name || '-')}</p>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="border rounded p-3">
                                <h6 class="fw-semibold text-secondary mb-1">Notes</h6>
                                <p class="mb-0">${d.notes ? escapeHtml(d.notes) : '-'}</p>
                            </div>
                        </div>
                        ${d.status === 'rejected' && d.rejection_reason ? `
                        <div class="col-12">
                            <div class="border border-danger rounded p-3 bg-light">
                                <h6 class="fw-semibold text-danger mb-1">Rejection Reason</h6>
                                <p class="mb-0">${escapeHtml(d.rejection_reason)}</p>
                            </div>
                        </div>` : ''}
                    </div>
                </div>
            `;

            new bootstrap.Modal(document.getElementById('detailsModal')).show();
        })
        .catch(() => showToast('Network error', 'error'));
}

// ============================================================
// EDIT MODAL
// ============================================================
function setupEditModal() {
    $('#editProductSearch').on('keyup', debounce(function () {
        const q = $(this).val().trim();
        const $box = $('#editProductResults');
        $('#editProductId').val('');

        if (q.length < 2) { $box.hide().empty(); return; }

        $.getJSON('api/product_stocks/search.php?q=' + encodeURIComponent(q))
            .done(function (res) {
                $box.empty();
                if (!res.success || !res.data || !res.data.length) { $box.hide(); return; }
                res.data.forEach(p => {
                    const label = `${p.sku ? '[' + p.sku + '] ' : ''}${p.name}`;
                    const $item = $(`<button type="button" class="list-group-item list-group-item-action"></button>`)
                        .text(label)
                        .attr('data-id', p.id);
                    $item.on('click', function () {
                        $('#editProductSearch').val(label);
                        $('#editProductId').val(p.id);
                        $box.hide().empty();
                    });
                    $box.append($item);
                });
                $box.show();
            })
            .fail(() => $box.hide().empty());
    }, 300));

    $(document).on('click', function (e) {
        if (!$(e.target).closest('#editProductResults, #editProductSearch').length) {
            $('#editProductResults').hide();
        }
    });

    $('#editStockForm').on('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);

        $('#editStockSpinner').removeClass('d-none');
        $('#editBtnText').text('Saving...');

        $.ajax({
            url: 'api/product_stocks/update_pending.php',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                let response = res;
                if (typeof res === 'string') {
                    try { response = JSON.parse(res); } catch (e) {
                        showToast('Invalid server response', 'error');
                        return;
                    }
                }
                if (response.status === 'success') {
                    $('#editStockModal').modal('hide');
                    showToast(response.message || 'Changes saved', 'success');
                    loadPendingStocks();
                } else {
                    showToast(response.message || 'Failed', 'error');
                }
            },
            error: function (xhr) {
                showToast(xhr.responseText || 'Server error', 'error');
            },
            complete: function () {
                $('#editStockSpinner').addClass('d-none');
                $('#editBtnText').text('Save Changes');
            }
        });
    });
}

function editMovement(id) {
    $.ajax({
        url: `api/product_stocks/get_pending.php?id=${id}`,
        method: 'GET',
        dataType: 'json',
        success: function (json) {
            if (json.status !== 'success') {
                showToast(json.message || 'Failed to fetch record', 'error');
                return;
            }
            const d = json.data;

            if (d.status === 'approved') {
                showToast('Approved stock adjustments cannot be edited.', 'warning');
                return;
            }

            $('#currentEditId').val(id);
            $('#editProductId').val(d.product_id || '');
            $('#editProductSearch').val(d.product_name || '');
            $('#editQuantity').val(d.qty || 0);
            $('#editMovementType').val(d.movement_type || 'adjustment');
            $('#editCostPerUnit').val(d.cost_per_unit || '');
            $('#editSellingPrice').val(d.selling_price || '');
            $('#editReference').val(d.reference || '');
            $('#editNotes').val(d.notes || '');

            // Locations
            const $sel = $('#editStoreSelect').empty();
            if (json.locations && json.locations.length) {
                json.locations.forEach(loc => {
                    const selected = String(loc.id) === String(d.location_id) ? 'selected' : '';
                    $sel.append(`<option value="${loc.id}" ${selected}>${escapeHtml(loc.label || loc.name)}</option>`);
                });
            } else {
                $sel.html('<option value="">No locations found</option>');
            }

            new bootstrap.Modal(document.getElementById('editStockModal')).show();
        },
        error: () => showToast('Error fetching data', 'error')
    });
}

// ============================================================
// DELETE MODAL
// ============================================================
let deleteId = null;

function setupDeleteModal() {
    $('#confirmDeleteBtn').on('click', function () {
        const password = $('#deletePassword').val().trim();
        if (!password) {
            showToast('Password is required.', 'warning');
            return;
        }

        $.ajax({
            url: 'api/product_stocks/delete_pending.php',
            type: 'POST',
            data: { id: deleteId, password },
            success: function (res) {
                let response = res;
                if (typeof res === 'string') {
                    try { response = JSON.parse(res); } catch (e) {
                        showToast('Invalid response from server', 'error');
                        return;
                    }
                }
                if (response.status === 'success') {
                    $('#deleteConfirmModal').modal('hide');
                    showToast(response.message || 'Deleted', 'success');
                    loadPendingStocks();
                } else {
                    showToast(response.message || 'Failed', 'error');
                }
            },
            error: () => showToast('Server error', 'error')
        });
    });
}

function deleteMovement(id) {
    deleteId = id;
    $('#deletePassword').val('');
    new bootstrap.Modal(document.getElementById('deleteConfirmModal')).show();
}

// ============================================================
// BULK ACTIONS
// ============================================================
function bulkUpdateStatus(status) {
    if (selectedMovements.size === 0) return;
    const ids = Array.from(selectedMovements);
    const action = status === 'approved' ? 'approve' : 'reject';

    if (!confirm(`Are you sure you want to ${action} ${ids.length} item(s)?`)) return;

    fetch('api/product_stocks/bulk_update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            ids,
            status,
            reason: status === 'rejected' ? 'Bulk rejection' : ''
        })
    })
        .then(r => r.json())
        .then(result => {
            if (result.success) {
                showToast(`Successfully ${action}d ${ids.length} item(s)`, 'success');
                clearSelection();
                loadPendingStocks();
            } else {
                showToast(result.message || `Failed to ${action}`, 'error');
            }
        })
        .catch(() => showToast('Network error', 'error'));
}

function clearSelection() {
    selectedMovements.clear();
    $('input[type="checkbox"]').prop('checked', false);
    $('#select-all').prop('indeterminate', false);
    updateBulkActions();
}

function updateBulkActions() {
    const count = selectedMovements.size;
    if (count > 0) {
        $('#selectedCount').text(`${count} ${count === 1 ? 'item' : 'items'} selected`);
        $('#bulkActions').removeClass('d-none');
    } else {
        $('#bulkActions').addClass('d-none');
    }
}

function updateSelectAllCheckbox() {
    const total = $('tbody input[type="checkbox"]').length;
    const checked = $('tbody input[type="checkbox"]:checked').length;
    $('#select-all').prop('checked', total > 0 && checked === total);
    $('#select-all').prop('indeterminate', checked > 0 && checked < total);
}

// ============================================================
// EXPORT
// ============================================================
function exportData(format) {
    const params = new URLSearchParams({
        ...filters,
        export: format,
        all: 'true',
        limit: 10000
    });
    showToast('Preparing export...', 'info', 2000);

    const link = document.createElement('a');
    link.href = `api/product_stocks/export_pending.php?${params}`;
    link.download = `pending_stocks_${new Date().toISOString().split('T')[0]}.${format}`;
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// ============================================================
// PAGINATION & UI HELPERS
// ============================================================
function renderPagination(totalPages) {
    const $p = $('#pagination').empty();
    if (totalPages <= 1) return;

    const mkItem = (page, label, disabled, active) => `
        <li class="page-item ${disabled ? 'disabled' : ''} ${active ? 'active' : ''}">
            <a class="page-link" href="javascript:void(0);" data-page="${page}">${label}</a>
        </li>`;

    $p.append(mkItem(currentPage - 1, '<i class="ti ti-chevron-left"></i>', currentPage === 1, false));

    const maxVisible = 5;
    let start = Math.max(1, currentPage - Math.floor(maxVisible / 2));
    let end = Math.min(totalPages, start + maxVisible - 1);
    if (end - start + 1 < maxVisible) start = Math.max(1, end - maxVisible + 1);

    if (start > 1) {
        $p.append(mkItem(1, '1', false, false));
        if (start > 2) $p.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
    }
    for (let i = start; i <= end; i++) {
        $p.append(mkItem(i, i, false, i === currentPage));
    }
    if (end < totalPages) {
        if (end < totalPages - 1) $p.append('<li class="page-item disabled"><span class="page-link">...</span></li>');
        $p.append(mkItem(totalPages, totalPages, false, false));
    }

    $p.append(mkItem(currentPage + 1, '<i class="ti ti-chevron-right"></i>', currentPage === totalPages, false));

    $p.find('.page-link').on('click', function () {
        const page = parseInt($(this).data('page'));
        if (page && page >= 1 && page <= totalPages && page !== currentPage) {
            currentPage = page;
            loadPendingStocks();
            $('html, body').animate({ scrollTop: 0 }, 200);
        }
    });
}

function updatePaginationInfo() {
    const start = totalRecords > 0 ? ((currentPage - 1) * pageSize) + 1 : 0;
    const end = Math.min(currentPage * pageSize, totalRecords);
    $('#startRow').text(start);
    $('#endRow').text(end);
    $('#totalRows').text(totalRecords.toLocaleString());
}

function updateFilterBadge(id, count) {
    const $b = $('#' + id);
    if (count > 0) $b.text(count).removeClass('d-none');
    else $b.addClass('d-none');
}

function updateActiveFiltersDisplay() {
    const tags = [];

    if (filters.search) {
        tags.push(`<span class="badge bg-info me-2 mb-1">Search: "${escapeHtml(filters.search)}"</span>`);
    }
    if (filters.location_id !== 'all') {
        const loc = allLocations.find(l => String(l.id) === String(filters.location_id));
        tags.push(`<span class="badge bg-primary me-2 mb-1">Location: ${escapeHtml(loc ? loc.name : 'Selected')}</span>`);
    }
    if (filters.status !== 'all') {
        const color = filters.status === 'pending' ? 'warning'
                    : filters.status === 'approved' ? 'success' : 'danger';
        tags.push(`<span class="badge bg-${color} me-2 mb-1">Status: ${capitalize(filters.status)}</span>`);
    }
    if (filters.date_from || filters.date_to) {
        const t = filters.date_from && filters.date_to ? `${filters.date_from} → ${filters.date_to}`
                : filters.date_from ? `From ${filters.date_from}`
                : `Until ${filters.date_to}`;
        tags.push(`<span class="badge bg-secondary me-2 mb-1">Date: ${t}</span>`);
    }

    if (tags.length) {
        $('#filterTags').html(tags.join(''));
        $('#activeFilters').removeClass('d-none');
    } else {
        $('#activeFilters').addClass('d-none');
    }
}

function clearAllFilters() {
    filters = { search: '', location_id: 'all', status: 'all', date_from: '', date_to: '' };
    $('#searchPending').val('');
    $('.clear-search').hide();
    $('#locationFilterText').text('Warehouse');
    $('#dateFrom, #dateTo').val('');

    updateFilterBadge('locationFilterBadge', 0);
    updateFilterBadge('statusFilterBadge', 0);
    updateFilterBadge('dateFilterBadge', 0);

    currentPage = 1;
    pageSize = 50;
    $('#pageSize').val('50');
    loadPendingStocks();
}

function showLoading() {
    $('#pendingTable tbody').html(`
        <tr>
            <td colspan="8" class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 text-muted">Loading pending stocks...</p>
            </td>
        </tr>
    `);
    $('#pagination').html('');
}

function showError(msg) {
    $('#pendingTable tbody').html(`
        <tr>
            <td colspan="8" class="text-center py-5">
                <i class="ti ti-alert-circle fs-1 text-danger mb-3 d-block"></i>
                <h5>Error Loading Data</h5>
                <p class="text-muted">${escapeHtml(msg)}</p>
                <button class="btn btn-primary" onclick="loadPendingStocks()">Try Again</button>
            </td>
        </tr>
    `);
    $('#pagination').html('');
}

function showEmptyState() {
    $('#pendingTable tbody').html(`
        <tr>
            <td colspan="8" class="text-center py-5">
                <i class="ti ti-package-off fs-1 text-muted mb-3 d-block"></i>
                <h5>No Pending Stocks Found</h5>
                <p class="text-muted">Try adjusting your search or filters</p>
                <button class="btn btn-primary" onclick="clearAllFilters()">Clear All Filters</button>
            </td>
        </tr>
    `);
    $('#pagination').html('');
}

// ============================================================
// UTILITIES
// ============================================================
function formatDateTime(s) {
    if (!s) return '—';
    const d = new Date(s);
    return d.toLocaleString('en-US', {
        year: 'numeric', month: 'short', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
}

function escapeHtml(text) {
    if (text === null || text === undefined) return '';
    const div = document.createElement('div');
    div.textContent = String(text);
    return div.innerHTML;
}

function capitalize(s) {
    if (!s) return '';
    return s.charAt(0).toUpperCase() + s.slice(1);
}

/**
 * Toast helper — supports both:
 *   showToast(message, type)
 *   showToast(type, message, duration)   (old signature)
 */
function showToast(a, b, c) {
    let message, type, duration;

    if (['success','error','warning','info','danger'].includes(a)) {
        // old signature: (type, message, duration)
        type = a === 'danger' ? 'error' : a;
        message = b;
        duration = c || 3000;
    } else {
        // new signature: (message, type)
        message = a;
        type = b || 'info';
        duration = 3000;
    }

    // Bootstrap-styled toast (Bootstrap 5)
    const id = 'toast_' + Date.now();
    const $t = $(`
        <div id="${id}" class="toast align-items-center text-white bg-${type === 'error' ? 'danger' : type} border-0" role="alert">
            <div class="d-flex">
                <div class="toast-body">${escapeHtml(message)}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `);

    if (!$('#toastContainer').length) {
        $('body').append('<div id="toastContainer" class="toast-container position-fixed top-0 end-0 p-3" style="z-index:9999"></div>');
    }
    $('#toastContainer').append($t);
    const toast = new bootstrap.Toast($t[0], { delay: duration });
    toast.show();
    $t.on('hidden.bs.toast', () => $t.remove());
}

// ============================================================
// LIVE PRICING PREVIEW (Add Stock modal)
// ============================================================
function updatePricingPreview() {
    const qty = parseFloat($('#quantity').val()) || 0;
    const cost = parseFloat($('#costPerUnit').val()) || 0;
    const price = parseFloat($('#sellingPrice').val()) || 0;

    if (qty <= 0 || (cost <= 0 && price <= 0)) {
        $('#pricingPreview').hide();
        return;
    }

    const totalCost = qty * cost;
    const totalRetail = qty * price;
    const margin = price - cost;

    $('#pv_qty').text(qty.toLocaleString());
    $('#pv_cost').text(totalCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#pv_retail').text(totalRetail.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#pv_margin').text(margin.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));

    // Color the margin
    const $margin = $('#pv_margin');
    $margin.removeClass('text-success text-danger');
    if (margin > 0) $margin.addClass('text-success');
    else if (margin < 0) $margin.addClass('text-danger');

    $('#pricingPreview').show();
}

$(document).on('input', '#quantity, #costPerUnit, #sellingPrice', updatePricingPreview);

// Reset preview when modal closes
$('#add-stock').on('hidden.bs.modal', function () {
    $('#pricingPreview').hide();
    $('#productId').val('');
    $('#stockForm')[0].reset();
    $('#warehouseSelect').val('');
    $('#productSearch').val('');
});

// ============================================================
// FETCH BRANCH-SPECIFIC PRICE WHEN PRODUCT + BRANCH ARE SET
// ============================================================
async function loadBranchPriceIfAvailable() {
    const productId = $('#productId').val();
    const locationId = $('#warehouseSelect').val();

    if (!productId || !locationId) return;

    try {
        const res = await fetch(
            `api/product_stocks/get_effective_price.php?product_id=${productId}&location_id=${locationId}`,
            { cache: 'no-store' }
        );
        const data = await res.json();
        if (data.status !== 'success') return;

        // If the branch already has a price, show it as a placeholder
        if (data.branch_price > 0) {
            $('#sellingPrice').attr('placeholder', `Current: ${data.branch_price.toFixed(2)}`);
        } else {
            $('#sellingPrice').attr('placeholder', `Base: ${data.base_price.toFixed(2)}`);
        }

        // Prefill cost if empty
        if (!$('#costPerUnit').val() && data.cost > 0) {
            $('#costPerUnit').val(data.cost);
        }

        // If no branch price set yet, prefill with base price
        if (!$('#sellingPrice').val() && data.branch_price <= 0 && data.base_price > 0) {
            $('#sellingPrice').val(data.base_price);
        }

        updatePricingPreview();
    } catch (e) {
        console.warn('Failed to load branch price', e);
    }
}

// Hook into product selection and branch change
$(document).on('change', '#warehouseSelect', loadBranchPriceIfAvailable);

// Hook into product pick (the existing code sets #productId)
const _origProductPick = window._productPicked;
$(document).on('click', '#productResults .list-group-item', function () {
    setTimeout(loadBranchPriceIfAvailable, 50);
});

// Expose for inline onclick if needed
window.loadPendingStocks = loadPendingStocks;
window.clearAllFilters = clearAllFilters;