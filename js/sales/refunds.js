// Refunds Custom Data Table Management
let currentPage = 1;
let pageSize = 50;
let canApprove = false;
let searchTimeout = null;

// 🔹 Initialize on page load
document.addEventListener("DOMContentLoaded", async function () {
    canApprove = await checkApprovePermission();
    loadRefunds();

    // 🔹 Form submission
    document.getElementById("refundForm").addEventListener("submit", function (e) {
        e.preventDefault();
        submitRefund();
    });

    // 🔹 Search with debounce for performance
    const searchInput = document.getElementById('searchRefunds');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                loadRefunds();
            }, 300); // 300ms debounce
        });
    }

    // 🔹 Status filter
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        statusFilter.addEventListener('change', function() {
            currentPage = 1;
            loadRefunds();
        });
    }

    // 🔹 Method filter
    const methodFilter = document.getElementById('methodFilter');
    if (methodFilter) {
        methodFilter.addEventListener('change', function() {
            currentPage = 1;
            loadRefunds();
        });
    }

    // 🔹 Date sort
    const dateSortFilter = document.getElementById('dateSortFilter');
    if (dateSortFilter) {
        dateSortFilter.addEventListener('change', function() {
            currentPage = 1;
            loadRefunds();
        });
    }

    // 🔹 Date range filters
    const dateFrom = document.getElementById('dateFrom');
    const dateTo = document.getElementById('dateTo');
    if (dateFrom) {
        dateFrom.addEventListener('change', function() {
            currentPage = 1;
            loadRefunds();
        });
    }
    if (dateTo) {
        dateTo.addEventListener('change', function() {
            currentPage = 1;
            loadRefunds();
        });
    }

    // 🔹 Refresh button
    const refreshBtn = document.getElementById('refreshRefunds');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function() {
            loadRefunds();
        });
    }


    document.querySelectorAll('.export-option').forEach(option => {
        option.addEventListener('click', function(e) {
            e.preventDefault();
            const format = this.getAttribute('data-format');
            
            if (format === 'pdf') {
                showToast('PDF export coming soon!', 'warning');
                return;
            }
            
            exportRefunds(format);
            
            // Close dropdown
            const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('exportBtn'));
            if (dropdown) dropdown.hide();
        });
    });
});

function exportRefunds(format) {
    // Get all current filter values
    const queryString = buildQueryString(1); // Get filters for page 1
    
    // Show loading message
    showToast(`Preparing ${format.toUpperCase()} export...`, 'info');
    
    // Create download link with all current filters + export parameter
    const params = new URLSearchParams(queryString);
    params.append('export', format);
    params.append('all', 'true'); // Export all records, not just current page
    params.append('limit', '100000'); // Large number for full export
    
    const timestamp = new Date().toISOString().split('T')[0];
    const filename = `refunds_export_${timestamp}.${format}`;
    
    // Create and trigger download
    const link = document.createElement('a');
    link.href = `api/sales/export_refunds.php?${params.toString()}`;
    link.download = filename;
    link.target = '_blank';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// 🔹 Permission checker
async function checkApprovePermission() {
    try {
        const res = await fetch("api/auth/check_permission.php?permission=approve_refunds");
        const data = await res.json();
        return data.status === "success" && data.granted;
    } catch (err) {
        console.error("Permission check failed:", err);
        return false;
    }
}

// 🔹 Build query string from filters
function buildQueryString(page = 1) {
    const params = new URLSearchParams();
    params.append('page', page);
    params.append('limit', pageSize);

    // Search
    const search = document.getElementById('searchRefunds')?.value.trim();
    if (search) params.append('search', search);

    // Status filter
    const status = document.getElementById('statusFilter')?.value;
    if (status) params.append('status', status);

    // Method filter
    const method = document.getElementById('methodFilter')?.value;
    if (method) params.append('method', method);

    // Date sort
    const dateSort = document.getElementById('dateSortFilter')?.value;
    if (dateSort) params.append('date_sort', dateSort);

    // Date range
    const dateFrom = document.getElementById('dateFrom')?.value;
    if (dateFrom) params.append('date_from', dateFrom);

    const dateTo = document.getElementById('dateTo')?.value;
    if (dateTo) params.append('date_to', dateTo);

    return params.toString();
}

// 🔹 Load refunds table with filters
function loadRefunds(page = currentPage) {
    currentPage = page;
    const queryString = buildQueryString(page);

    // Show loading state
    const tbody = document.querySelector('table.datatable tbody');
    tbody.innerHTML = '<tr><td colspan="8" class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</td></tr>';

    fetch(`api/sales/fetch_refunds.php?${queryString}`)
        .then(res => res.json())
        .then(data => {
            console.log(data);

            if (data.status !== 'success') {
                showToast(data.message || 'Error loading refunds', 'error');
                tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Error loading data</td></tr>';
                return;
            }

            tbody.innerHTML = '';

            // Update stats if available
            if (data.stats) {
                updateStats(data.stats);
            }

            data.data.forEach(r => {
                let actions = '';

                // 🔹 Show approve/reject buttons for pending refunds
                if (r.status === 'pending' && canApprove) {
                    actions += `<a class="me-2 p-2 d-flex align-items-center border rounded text-success" href="#"
                                 onclick="approveRefund(${r.id})" title="Approve refund">
                                 <i data-feather="check-circle"></i></a>`;
                    actions += `<a class="me-2 p-2 d-flex align-items-center border rounded text-danger" href="#"
                                 onclick="rejectRefund(${r.id})" title="Reject refund">
                                 <i data-feather="x-circle"></i></a>`;
                }

                // 🔹 Show undo button for approved/rejected refunds
                if ((r.status === 'approved' || r.status === 'rejected') && canApprove) {
                    actions += `<a class="me-2 p-2 d-flex align-items-center border rounded" href="#"
                                 onclick="undoRefund(${r.id})" title="Undo decision">
                                 <i data-feather="rotate-ccw"></i></a>`;
                }

                // 🔹 Show complete button for approved refunds
                if (r.status === 'approved' && canApprove) {
                    // Check if refund method supports Paystack auto-processing
                    const supportsPaystack = ['mpesa', 'paystack', 'card'].includes(r.refund_method.toLowerCase());

                    if (supportsPaystack) {
                        // Show Paystack auto-process button
                        actions += `<a class="me-2 p-2 d-flex align-items-center border rounded text-success" href="#"
                                     onclick="processPaystackRefund(${r.id}, '${r.refund_method}')" title="Process via Paystack">
                                     <i data-feather="zap"></i></a>`;
                    }

                    // Always show manual complete button
                    actions += `<a class="p-2 d-flex align-items-center border rounded text-primary" href="#"
                                 onclick="completeRefund(${r.id})" title="Mark as completed (Manual)">
                                 <i data-feather="check-square"></i></a>`;
                }

                // 🔹 Show completed badge
                if (r.status === 'completed') {
                    actions = `<span class="badge badge-soft-success">Completed</span>`;
                }

                const row = `
                    <tr>
                        <td>
                            <label class="checkboxs">
                                <input type="checkbox">
                                <span class="checkmarks"></span>
                            </label>
                        </td>
                        <td><strong>${r.order_no || 'N/A'}</strong></td>
                        <td>${new Date(r.created_at).toLocaleDateString()}</td>
                        <td><strong>${window.VCOMMERCE_SYMBOL || 'KES'} ${parseFloat(r.refund_amount).toFixed(2)}</strong></td>
                        <td><span class="badge badge-soft-info">${r.refund_method.toUpperCase()}</span></td>
                        <td>${r.reason ? r.reason.substring(0, 50) + '...' : 'N/A'}</td>
                        <td><span class="badge ${getStatusClass(r.status)}">${r.status.toUpperCase()}</span></td>
                        <td>${r.processed_by_name || 'System'}</td>
                        <td>
                            <div class="edit-delete-action d-flex align-items-center">
                                ${actions}
                            </div>
                        </td>
                    </tr>
                `;
                tbody.insertAdjacentHTML('beforeend', row);
            });

            // Re-initialize feather icons
            if (typeof feather !== 'undefined') {
                feather.replace();
            }

            // 🔹 Render pagination
            renderPagination(data.pagination);
        })
        .catch(err => {
            console.error('Error loading refunds:', err);
            showToast('Failed to load refunds', 'error');
        });
}

// 🔹 Render pagination
function renderPagination(pagination) {
    const container = document.getElementById('pagination');
    if (!container) return;

    container.innerHTML = '';

    const totalPages = pagination.total_pages;
    const page = pagination.page;

    if (totalPages <= 1) return;

    container.innerHTML = '';

    // Previous button
    if (page > 1) {
        container.innerHTML += `<button class="btn btn-sm btn-outline-primary me-1" onclick="loadRefunds(${page - 1})">Previous</button>`;
    }

    // Page numbers - show max 10 pages
    const maxPages = 10;
    let startPage = Math.max(1, page - Math.floor(maxPages / 2));
    let endPage = Math.min(totalPages, startPage + maxPages - 1);

    if (endPage - startPage < maxPages - 1) {
        startPage = Math.max(1, endPage - maxPages + 1);
    }

    if (startPage > 1) {
        container.innerHTML += `<button class="btn btn-sm btn-outline-primary me-1" onclick="loadRefunds(1)">1</button>`;
        if (startPage > 2) {
            container.innerHTML += `<span class="px-2">...</span>`;
        }
    }

    for (let i = startPage; i <= endPage; i++) {
        if (i === page) {
            container.innerHTML += `<button class="btn btn-sm btn-primary me-1">${i}</button>`;
        } else {
            container.innerHTML += `<button class="btn btn-sm btn-outline-primary me-1" onclick="loadRefunds(${i})">${i}</button>`;
        }
    }

    if (endPage < totalPages) {
        if (endPage < totalPages - 1) {
            container.innerHTML += `<span class="px-2">...</span>`;
        }
        container.innerHTML += `<button class="btn btn-sm btn-outline-primary me-1" onclick="loadRefunds(${totalPages})">${totalPages}</button>`;
    }

    // Next button
    if (page < totalPages) {
        container.innerHTML += `<button class="btn btn-sm btn-outline-primary" onclick="loadRefunds(${page + 1})">Next</button>`;
    }

    // Show page info
    const pageInfo = document.getElementById('pageInfo');
    if (pageInfo) {
        pageInfo.textContent = `Showing ${((page - 1) * pagination.limit) + 1} to ${Math.min(page * pagination.limit, pagination.total)} of ${pagination.total} refunds`;
    }
}

// 🔹 Update statistics display
function updateStats(stats) {
    // Update stats cards if they exist on the page
    const pendingCount = document.getElementById('pendingCount');
    const approvedCount = document.getElementById('approvedCount');
    const completedCount = document.getElementById('completedCount');
    const rejectedCount = document.getElementById('rejectedCount');
    const totalRefunded = document.getElementById('totalRefunded');
    const totalRequested = document.getElementById('totalRequested');

    if (pendingCount) pendingCount.textContent = stats.pending_count || 0;
    if (approvedCount) approvedCount.textContent = stats.approved_count || 0;
    if (completedCount) completedCount.textContent = stats.completed_count || 0;
    if (rejectedCount) rejectedCount.textContent = stats.rejected_count || 0;
    if (totalRefunded) totalRefunded.textContent = formatCurrency(stats.total_refunded || 0);
    if (totalRequested) totalRequested.textContent = formatCurrency(stats.total_requested || 0);
}

// 🔹 Format currency
function formatCurrency(amount) {
    const sym = window.VCOMMERCE_SYMBOL || window.VCOMMERCE_CURRENCY || 'KES';
    return `${sym} ${parseFloat(amount || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
}

// 🔹 Helpers
function getStatusClass(status) {
    switch (status) {
        case "approved": return "badge-success";
        case "pending": return "badge-warning";
        case "rejected": return "badge-danger";
        case "completed": return "badge-soft-success";
        default: return "badge-secondary";
    }
}

// 🔹 Submit refund form
function submitRefund() {
    const form = document.getElementById('refundForm');
    const formData = new FormData(form);

    fetch('actions/process_refund.php', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showToast('Refund request submitted successfully', 'success');
                form.reset();
                const modal = bootstrap.Modal.getInstance(document.getElementById('add-refund'));
                modal.hide();
                loadRefunds();
            } else {
                showToast(data.message || 'Failed to submit refund', 'error');
            }
        })
        .catch(err => {
            console.error('Error submitting refund:', err);
            showToast('Error submitting refund', 'error');
        });
}

// 🔹 Approve refund
function approveRefund(id) {
    const password = prompt("Enter your password to approve this refund:");
    if (!password) return;
    updateRefundStatus(id, "approved", password);
}

// 🔹 Reject refund
function rejectRefund(id) {
    const password = prompt("Enter your password to reject this refund:");
    if (!password) return;
    updateRefundStatus(id, "rejected", password);
}

// 🔹 Undo refund decision
function undoRefund(id) {
    return window.AppConfirm("Undo approval/rejection and set this refund back to pending?").then(function (ok) { if (!ok) return;

    fetch("api/sales/update_refund_status.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, status: "pending", password: "" })
    })
        .then(res => res.json())
        .then(d => {
            if (d.status === "success") {
                showToast('Refund status reset to pending', 'success');
                loadRefunds();
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(err => showToast("Error: " + err, 'error'));
    });
}

// 🔹 Complete refund (Manual)
function completeRefund(id) {
    const password = prompt("Enter your password to mark this refund as completed (Manual):");
    if (!password) return;
    updateRefundStatus(id, "completed", password);
}

// 🔹 Process Paystack Refund (Automatic)
function processPaystackRefund(id, method) {
    return window.AppConfirm(`Process this refund automatically via Paystack?\n\nMethod: ${method.toUpperCase()}\n\nThis will:\n1. Call Paystack API to process the refund\n2. Update payment and order status\n3. Mark refund as completed\n\nContinue?`).then(function (ok) { if (!ok) return;

    const password = prompt("Enter your password to authorize Paystack refund:");
    if (!password) return;

    // Show loading state
    showToast('Processing Paystack refund...', 'info');

    fetch("api/sales/process_paystack_refund.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
            refund_id: id,
            password: password
        })
    })
        .then(res => res.json())
        .then(data => {
            console.log('Paystack refund response:', data);

            if (data.status === "success") {
                showToast(`Refund processed successfully via Paystack! Refund ID: ${data.data.paystack_refund_id || 'N/A'}`, 'success');
                loadRefunds(); // Reload the table
            } else {
                showToast(`Paystack refund failed: ${data.message}`, 'error');
            }
        })
        .catch(err => {
            console.error('Paystack refund error:', err);
            showToast("Error processing Paystack refund: " + err, 'error');
        });
    });
}

// 🔹 Generic status updater
function updateRefundStatus(id, status, password) {
    fetch("api/sales/update_refund_status.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ id, status, password })
    })
        .then(res => res.json())
        .then(d => {
            console.log(d)
            if (d.status === "success") {
                showToast(`Refund ${status} successfully`, 'success');
                loadRefunds();
            } else {
                showToast(d.message, 'error');
            }
        })
        .catch(err => showToast("Error: " + err, 'error'));
}

