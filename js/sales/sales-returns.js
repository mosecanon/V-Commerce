$(document).ready(function() {
    const table = $('.datatable').DataTable({
        paging: false,          // disable default paging
        info: false,            // disable "Showing X of Y entries"
        searching: false,       // optional: disable global search
        ordering: true,         // keep ordering if needed
        columnDefs: [
            { orderable: false, targets: "no-sort" } // keep your non-sortable columns
        ]
    });
});


document.addEventListener("DOMContentLoaded", function () {
    checkApprovePermission().then(granted => {
        //loadReturns(granted);
    });
});

// 🔹 Permission checker
async function checkApprovePermission() {
    try {
        const res = await fetch("api/auth/check_permission.php?permission=approve_returns");
        const data = await res.json();
        return data.status === "success" && data.granted;
    } catch (err) {
        console.error("Permission check failed:", err);
        return false;
    }
}

// debounce helper
function debounce(fn, wait){ 
    let t; 
    return function(){ 
        clearTimeout(t); 
        t = setTimeout(() => fn.apply(this, arguments), wait); 
    } 
}

// Main Returns Management Script
$(document).ready(function() {
    // Global variables
    let currentPage = 1;
    let pageSize = 25;
    let filters = {
        search: '',
        status: 'all',
        refund_status: 'all',
        customer_id: 'all',
        date_from: '',
        date_to: ''
    };
    let totalRecords = 0;
    let selectedReturns = new Set();
    let allCustomers = [];

    // Initialize
    loadReturns();
    //loadCustomers();
    setupEventListeners();

    // Load returns data
    async function loadReturns() {
        try {
            showLoading();
            
            const params = new URLSearchParams({
                page: currentPage,
                limit: pageSize,
                search: filters.search,
                status: filters.status !== 'all' ? filters.status : '',
                refund_status: filters.refund_status !== 'all' ? filters.refund_status : '',
                customer_id: filters.customer_id !== 'all' ? filters.customer_id : '',
                date_from: filters.date_from,
                date_to: filters.date_to
            });

            const res = await fetch(`api/sales/fetch_returns.php?${params}`);
            const data = await res.json();
            console.log(data)

            if (data.status !== 'success') {
                showError('Failed to load returns: ' + (data.message || 'Unknown error'));
                return;
            }

            totalRecords = data.pagination.total;
            renderTable(data.data);
            renderPagination(data.pagination.total_pages);
            updateActiveFiltersDisplay();
            
        } catch (error) {
            console.error('Error loading returns:', error);
            showError('Network error while loading data');
        } finally {
            hideLoading();
        }
    }

    // Render table rows
    function renderTable(rows) {
        const tbody = $('#returnsTable tbody');
        tbody.empty();

        if (!rows || rows.length === 0) {
            showEmptyState();
            return;
        }

        rows.forEach(row => {
            const statusColor = getStatusColor(row.status);
            const refundStatusColor = getRefundStatusColor(row.refund_status);
            const isSelected = selectedReturns.has(row.id.toString());
            
            tbody.append(`
                <tr>
                    <td>
                        <label class="checkboxs">
                            <input type="checkbox" data-id="${row.id}" ${isSelected ? 'checked' : ''}>
                            <span class="checkmarks"></span>
                        </label>
                    </td>
                    <td>
                        <span class="fw-bold">${escapeHtml(row.return_no || '-')}</span>
                        ${row.order_no ? `<div class="small text-muted">Order: ${escapeHtml(row.order_no)}</div>` : ''}
                    </td>
                    <td>
                        <div class="d-flex flex-column">
                            <span class="fw-medium">${escapeHtml(row.product_name || '-')}</span>
                            <div class="small text-muted">
                                Qty: ${escapeHtml(row.return_qty || 0)}
                                ${row.return_condition ? ` • Condition: ${escapeHtml(row.return_condition)}` : ''}
                            </div>
                        </div>
                    </td>
                    <td>${formatDateTime(row.created_at)}</td>
                    <td>
                        ${row.customer_name ? `
                            <div class="d-flex align-items-center">
                                ${row.profile_image ? `
                                    <img src="${escapeHtml(row.profile_image)}" class="rounded-circle me-2" width="24" height="24">
                                ` : `
                                    <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center me-2" style="width: 24px; height: 24px;">
                                        <i class="ti ti-user fs-12"></i>
                                    </div>
                                `}
                                <div>
                                    <div class="fw-medium">${escapeHtml(row.customer_name)}</div>
                                    ${row.email ? `<div class="small text-muted">${escapeHtml(row.email)}</div>` : ''}
                                </div>
                            </div>
                        ` : '—'}
                    </td>
                    <td>
                        <span class="badge bg-${statusColor}">
                            ${escapeHtml(row.status || '-')}
                        </span>
                    </td>
                    <td class="fw-bold">
                        ${formatCurrency(row.total || 0)}
                    </td>
                    <td>
                        ${row.refund_method ? `
                            <span class="badge bg-light text-dark border">
                                ${escapeHtml(row.refund_method)}
                            </span>
                        ` : '—'}
                    </td>
                    <td>
                        ${row.due_amount ? `
                            <span class="text-danger fw-bold">
                                ${formatCurrency(row.due_amount)}
                            </span>
                        ` : '<span class="text-success">Paid</span>'}
                    </td>
                    <td>
                        <span class="badge bg-${refundStatusColor}">
                            ${escapeHtml(row.refund_status || '-')}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm" role="group">
                            <button class="btn btn-outline-info" onclick="viewReturn(${row.id})" title="View Details">
                                <i class="ti ti-eye"></i>
                            </button>
                            <button class="btn btn-outline-warning" onclick="editReturn(${row.id})" title="Edit">
                                <i class="ti ti-edit"></i>
                            </button>
                            <button class="btn btn-outline-danger" onclick="deleteReturn(${row.id})" title="Delete">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `);
        });
    }

    // Setup event listeners
    function setupEventListeners() {
        // Search with debounce
        let searchTimeout;
        $('#searchReturns').on('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                filters.search = $(this).val();
                currentPage = 1;
                loadReturns();
                $('.clear-search').toggle(!!$(this).val());
            }, 500);
        });

        // Clear search
        $('.clear-search').on('click', function() {
            $('#searchReturns').val('');
            filters.search = '';
            loadReturns();
            $(this).hide();
        });

        // Customer filter
        $(document).on('click', '.filter-customer', function() {
            const customerId = $(this).data('id');
            const customerName = $(this).data('name') || 'Customer';
            
            filters.customer_id = customerId;
            updateFilterBadge('customerFilterBadge', customerId !== 'all' ? 1 : 0);
            currentPage = 1;
            loadReturns();
        });

        // Status filter
        $(document).on('click', '.filter-status', function() {
            const status = $(this).data('status');
            filters.status = status;
            updateFilterBadge('statusFilterBadge', status !== 'all' ? 1 : 0);
            currentPage = 1;
            loadReturns();
        });

        // Refund status filter
        $(document).on('click', '.filter-refund-status', function() {
            const status = $(this).data('status');
            filters.refund_status = status;
            updateFilterBadge('refundStatusFilterBadge', status !== 'all' ? 1 : 0);
            currentPage = 1;
            loadReturns();
        });

        // Date range filter
        $('#applyDateRange').on('click', function() {
            const dateFrom = $('#dateFrom').val();
            const dateTo = $('#dateTo').val();
            
            filters.date_from = dateFrom;
            filters.date_to = dateTo;
            
            const hasDateFilter = dateFrom || dateTo;
            updateFilterBadge('dateFilterBadge', hasDateFilter ? 1 : 0);
            
            // Update date filter text
            if (dateFrom && dateTo) {
                $('#dateFilterText').text(`${dateFrom} to ${dateTo}`);
            } else if (dateFrom) {
                $('#dateFilterText').text(`From ${dateFrom}`);
            } else if (dateTo) {
                $('#dateFilterText').text(`Until ${dateTo}`);
            } else {
                $('#dateFilterText').text('Date Range');
            }
            
            currentPage = 1;
            loadReturns();
        });

        // Clear date range
        $('#clearDateRange').on('click', function() {
            $('#dateFrom').val('');
            $('#dateTo').val('');
            filters.date_from = '';
            filters.date_to = '';
            updateFilterBadge('dateFilterBadge', 0);
            $('#dateFilterText').text('Date Range');
            currentPage = 1;
            loadReturns();
        });

        // Page size change
        $('#pageSize').on('change', function() {
            pageSize = $(this).val();
            currentPage = 1;
            loadReturns();
        });

        // Clear all filters
        $('#clearAllFilters').on('click', function() {
            clearAllFilters();
        });

        // Export functionality
        $(document).on('click', '.export-option', function(e) {
            e.preventDefault();
            const format = $(this).data('format');
            exportData(format);
            
            // Close dropdown
            const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('exportBtn'));
            if (dropdown) dropdown.hide();
        });

        // Bulk selection
        $('#select-all').on('change', function() {
            const isChecked = $(this).is(':checked');
            $('tbody input[type="checkbox"]').prop('checked', isChecked);
            
            if (isChecked) {
                $('tbody input[type="checkbox"]').each(function() {
                    const id = $(this).data('id');
                    if (id) selectedReturns.add(id);
                });
            } else {
                selectedReturns.clear();
            }
            
            updateBulkActions();
        });

        // Individual checkbox selection
        $(document).on('change', 'tbody input[type="checkbox"]', function() {
            const id = $(this).data('id');
            
            if ($(this).is(':checked')) {
                selectedReturns.add(id);
            } else {
                selectedReturns.delete(id);
            }
            
            updateBulkActions();
            updateSelectAllCheckbox();
        });

        // Bulk actions
        $('#bulkApproveBtn').on('click', function() {
            bulkUpdateStatus('approved');
        });

        $('#bulkRejectBtn').on('click', function() {
            bulkUpdateStatus('rejected');
        });

        $('#clearSelectionBtn').on('click', function() {
            clearSelection();
        });

        // Search in customer dropdown
        $('#customerSearch').on('input', function() {
            const searchTerm = $(this).val().toLowerCase();
            $('.filter-customer').each(function() {
                const text = $(this).text().toLowerCase();
                $(this).toggle(text.includes(searchTerm));
            });
        });
    }

    // Load customers for filter
    async function loadCustomers() {
        try {
            const response = await fetch('api/customers/get_customers.php');
            const data = await response.json();
            
            if (data.success) {
                allCustomers = data.data;
                const $customerList = $('.customer-list');
                $customerList.empty();
                
                $customerList.append(`
                    <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-customer" data-id="all">
                        <i class="ti ti-users me-2"></i> All Customers
                    </a>
                `);
                
                data.data.forEach(customer => {
                    $customerList.append(`
                        <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-customer" 
                           data-id="${customer.id}" data-name="${customer.first_name} ${customer.last_name}">
                            <div class="d-flex align-items-center">
                                ${customer.profile_image ? `
                                    <img src="${escapeHtml(customer.profile_image)}" class="rounded-circle me-2" width="24" height="24">
                                ` : `
                                    <div class="rounded-circle bg-light text-primary d-flex align-items-center justify-content-center me-2" style="width: 24px; height: 24px;">
                                        <i class="ti ti-user fs-12"></i>
                                    </div>
                                `}
                                <div>
                                    <div class="fw-medium">${escapeHtml(customer.first_name)} ${escapeHtml(customer.last_name)}</div>
                                    ${customer.email ? `<div class="small text-muted">${escapeHtml(customer.email)}</div>` : ''}
                                </div>
                            </div>
                        </a>
                    `);
                });
            }
        } catch (error) {
            console.error('Error loading customers:', error);
        }
    }

    // Export data
    function exportData(format) {
        const params = new URLSearchParams({
            ...filters,
            export: format,
            all: 'true',
            limit: 10000
        });

        showToast('Preparing export...', 'info');
        
        const link = document.createElement('a');
        link.href = `api/sales/fetch_returns.php?${params}`;
        link.download = `returns_export_${new Date().toISOString().split('T')[0]}.${format}`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // Bulk update status
    async function bulkUpdateStatus(status) {
        if (selectedReturns.size === 0) return;
        
        const ids = Array.from(selectedReturns);
        const action = status === 'approved' ? 'approve' : 'reject';
        
        if (!(await window.AppConfirm(`Are you sure you want to ${action} ${ids.length} return(s)?`))) return;
        
        try {
            showLoading();
            
            const response = await fetch('api/returns/bulk_update.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ids: ids,
                    status: status
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast(`Successfully ${action}d ${ids.length} return(s)`, 'success');
                clearSelection();
                loadReturns();
            } else {
                showToast(result.message || `Failed to ${action} returns`, 'error');
            }
        } catch (error) {
            showToast('Network error', 'error');
        } finally {
            hideLoading();
        }
    }

    // Helper functions
    function clearAllFilters() {
        filters = {
            search: '',
            status: 'all',
            refund_status: 'all',
            customer_id: 'all',
            date_from: '',
            date_to: ''
        };
        
        $('#searchReturns').val('');
        $('.clear-search').hide();
        $('#dateFrom').val('');
        $('#dateTo').val('');
        $('#dateFilterText').text('Date Range');
        
        updateFilterBadge('customerFilterBadge', 0);
        updateFilterBadge('statusFilterBadge', 0);
        updateFilterBadge('refundStatusFilterBadge', 0);
        updateFilterBadge('dateFilterBadge', 0);
        
        currentPage = 1;
        pageSize = 25;
        $('#pageSize').val('25');
        
        loadReturns();
    }

    function updateFilterBadge(badgeId, count) {
        const $badge = $('#' + badgeId);
        if (count > 0) {
            $badge.removeClass('d-none');
        } else {
            $badge.addClass('d-none');
        }
    }

    function updateActiveFiltersDisplay() {
        const activeFilters = [];
        
        if (filters.search) {
            activeFilters.push(`<span class="badge bg-info me-2 mb-1">Search: "${escapeHtml(filters.search)}"</span>`);
        }
        
        if (filters.customer_id !== 'all') {
            const customer = allCustomers.find(c => c.id == filters.customer_id);
            const customerName = customer ? `${customer.first_name} ${customer.last_name}` : 'Selected Customer';
            activeFilters.push(`<span class="badge bg-primary me-2 mb-1">Customer: ${escapeHtml(customerName)}</span>`);
        }
        
        if (filters.status !== 'all') {
            const statusText = filters.status.charAt(0).toUpperCase() + filters.status.slice(1);
            const statusColor = getStatusColor(filters.status);
            activeFilters.push(`<span class="badge bg-${statusColor} me-2 mb-1">Status: ${statusText}</span>`);
        }
        
        if (filters.refund_status !== 'all') {
            const statusText = filters.refund_status.charAt(0).toUpperCase() + filters.refund_status.slice(1);
            const statusColor = getRefundStatusColor(filters.refund_status);
            activeFilters.push(`<span class="badge bg-${statusColor} me-2 mb-1">Refund: ${statusText}</span>`);
        }
        
        if (filters.date_from || filters.date_to) {
            let dateText = '';
            if (filters.date_from && filters.date_to) {
                dateText = `${filters.date_from} to ${filters.date_to}`;
            } else if (filters.date_from) {
                dateText = `From ${filters.date_from}`;
            } else {
                dateText = `Until ${filters.date_to}`;
            }
            activeFilters.push(`<span class="badge bg-secondary me-2 mb-1">Date: ${dateText}</span>`);
        }

        if (activeFilters.length > 0) {
            $('#filterTags').html(activeFilters.join(''));
            $('#activeFilters').removeClass('d-none');
        } else {
            $('#activeFilters').addClass('d-none');
        }
    }

    function getStatusColor(status) {
        switch(status) {
            case 'pending': return 'warning';
            case 'approved': return 'success';
            case 'rejected': return 'danger';
            case 'completed': return 'info';
            default: return 'secondary';
        }
    }

    function getRefundStatusColor(status) {
        switch(status) {
            case 'pending': return 'warning';
            case 'refunded': return 'success';
            case 'failed': return 'danger';
            case 'partial': return 'info';
            default: return 'secondary';
        }
    }

    function formatCurrency(amount) {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD'
        }).format(amount);
    }

    function formatDateTime(dateString) {
        if (!dateString) return '—';
        const date = new Date(dateString);
        return date.toLocaleString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function showLoading() {
        $('#returnsTable tbody').html(`
            <tr>
                <td colspan="11" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading returns...</p>
                </td>
            </tr>
        `);
        $('#pagination').html('');
    }

    function hideLoading() {
        // Loading state is cleared in renderTable
    }

    function showError(message) {
        $('#returnsTable tbody').html(`
            <tr>
                <td colspan="11" class="text-center py-5">
                    <div class="empty-state">
                        <i class="ti ti-alert-circle fs-1 text-danger mb-3"></i>
                        <h5>Error Loading Data</h5>
                        <p class="text-muted">${escapeHtml(message)}</p>
                        <button class="btn btn-primary" onclick="loadReturns()">
                            <i class="ti ti-refresh me-2"></i>
                            Try Again
                        </button>
                    </div>
                </td>
            </tr>
        `);
        $('#pagination').html('');
    }

    function showEmptyState() {
        $('#returnsTable tbody').html(`
            <tr>
                <td colspan="11" class="text-center py-5">
                    <div class="empty-state">
                        <i class="ti ti-package-return fs-1 text-muted mb-3"></i>
                        <h5>No Returns Found</h5>
                        <p class="text-muted">Try adjusting your search or filters</p>
                        <button class="btn btn-primary" onclick="clearAllFilters()">
                            <i class="ti ti-filter-off me-2"></i>
                            Clear All Filters
                        </button>
                    </div>
                </td>
            </tr>
        `);
        $('#pagination').html('');
    }


});

function renderPagination(pagination) {
    const container = document.querySelector('#pagination');
    container.innerHTML = '';

    if (!pagination || pagination.total_pages <= 1) return;

    const { page, total_pages } = pagination;

    for (let i = 1; i <= total_pages; i++) {
        const btn = document.createElement('button');
        btn.textContent = i;
        btn.className = 'btn btn-sm me-1 ' + (i === page ? 'btn-primary' : 'btn-outline-primary');
        btn.onclick = () => {
            currentPage = i;
            loadReturns(true, i);
        };
        container.appendChild(btn);
    }
}


// 🔹 Helpers
function getStatusClass(status) {
    switch (status) {
        case "approved": return "badge-success";
        case "pending": return "badge-warning";
        case "rejected": return "badge-danger";
        default: return "badge-secondary";
    }
}

function getRefundStatusClass(status) {
    switch (status) {
        case "completed": return "badge-soft-success";
        case "pending": return "badge-soft-warning";
        case "rejected": return "badge-soft-danger";
        default: return "badge-soft-secondary";
    }
}

// 🔹 Approve / reject / undo
function approveReturn(id) {
    const password = prompt("Enter your password to approve this return:");
    if (!password) return;
    updateReturnStatus(id, "approved", password);
}

function rejectReturn(id) {
    const password = prompt("Enter your password to reject this return:");
    if (!password) return;
    updateReturnStatus(id, "rejected", password);
}

function undoReturn(id) {
    return window.AppConfirm("Undo approval/rejection and set this return back to pending?").then(function (ok) { if (!ok) return;

    fetch("api/sales/update_return_status.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, status: "pending", password: "" })
    })
        .then(res => res.json())
        .then(d => {
            if (d.status === "success") loadReturns(true);
            else showToast(d.message, 'error');
        })
        .catch(err => showToast("Error: " + err, 'error'));
    });
}

// 🔹 Restock (requires password)
function restockReturn(id) {
    const password = prompt("Enter your password to restock this return:");
    if (!password) return;

    fetch("api/sales/restock_return.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, password })
    })
        .then(res => res.json())
        .then(d => {
            if (d.status === "success") {
                showToast("Item successfully restocked.", 'success');
                loadReturns(true);
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(err => showToast("Error: " + err, 'error'));
}

// 🔹 Generic updater
function updateReturnStatus(id, status, password) {
    fetch("api/sales/update_return_status.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, status, password })
    })
        .then(res => res.json())
        .then(d => {
            if (d.status === "success") loadReturns(true);
            else showToast(d.message, 'error');
        })
        .catch(err => showToast("Error: " + err, 'error'));
}
