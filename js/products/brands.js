$(document).ready(function() {
    $('#addBrandForm').on('submit', function(e) {
        e.preventDefault();

        let formData = $(this).serialize(); // Serialize form data

        $.ajax({
            url: 'add_brand.php',  // Backend file
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    showToast("Brand added successfully!", 'success');
                    $('#addBrandForm')[0].reset();
                    $('#addBrandModal').modal('hide');
                    loadBrands();
                } else {
                    showToast("Error: " + res.message, 'error');
                }
            },
            error: function(xhr, status, error) {
                showToast("AJAX error: " + error, 'error');
            }
        });
    });
});

let currentPage = 1;
let pageSize = 10;
let filters = {
    search: '',
    status: 'all',
    sort: 'latest'
};
let totalRecords = 0;
let selectedBrands = new Set();

// Initialize
$(document).ready(function() {
    loadBrands();
    setupEventListeners();
});

function setupEventListeners() {
    // Search with debounce
    let searchTimeout;
    $('#brandSearch').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            filters.search = $(this).val();
            currentPage = 1;
            loadBrands();
            $('.clear-search').toggle(!!$(this).val());
        }, 500);
    });

    // Clear search
    $('.clear-search').on('click', function() {
        $('#brandSearch').val('');
        filters.search = '';
        loadBrands();
        $(this).hide();
    });

    // Status filter
    $(document).on('click', '.filter-status', function() {
        const status = $(this).data('status');
        filters.status = status;
        updateFilterBadge('statusFilterBadge', status !== 'all' ? 1 : 0);
        currentPage = 1;
        loadBrands();
    });

    // Sort filter
    $(document).on('click', '.filter-sort', function() {
        const sort = $(this).data('sort');
        filters.sort = sort;
        $('#sortText').text(capitalizeFirstLetter(sort));
        currentPage = 1;
        loadBrands();
    });

    // Page size change
    $('#pageSize').on('change', function() {
        pageSize = $(this).val();
        currentPage = 1;
        loadBrands();
    });

    // Clear all filters
    $('#clearFiltersBtn, #clearAllFilters').on('click', function() {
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
                selectedBrands.add(id);
            });
        } else {
            selectedBrands.clear();
        }
        
        updateBulkActions();
    });

    // Individual checkbox selection
    $(document).on('change', 'tbody input[type="checkbox"]', function() {
        const id = $(this).data('id');
        
        if ($(this).is(':checked')) {
            selectedBrands.add(id);
        } else {
            selectedBrands.delete(id);
        }
        
        updateBulkActions();
        updateSelectAllCheckbox();
    });

    // Bulk actions
    $('#bulkActivateBtn').on('click', function() {
        bulkUpdateStatus(1);
    });

    $('#bulkDeactivateBtn').on('click', function() {
        bulkUpdateStatus(0);
    });

    $('#bulkDeleteBtn').on('click', function() {
        bulkDeleteBrands();
    });

    $('#clearSelectionBtn').on('click', function() {
        clearSelection();
    });
}

function loadBrands() {
    showLoading();
    
    const params = new URLSearchParams({
        page: currentPage,
        limit: pageSize,
        ...filters
    });

    $.getJSON(`api/products/get_brands.php?${params}`, function(res) {
        hideLoading();
        
        if (res.success) {
            totalRecords = res.total;
            
            renderTable(res.data);
            renderPagination(res.total_pages);
            updatePaginationInfo();
            updateActiveFiltersDisplay();
            feather.replace();
        } else {
            showToast("Failed to load brands: " + res.message, "error");
            renderEmptyTable();
        }
    }).fail(function() {
        hideLoading();
        showToast("Failed to load brands", "error");
        renderEmptyTable();
    });
}

function renderTable(data) {
    let tbody = $('#brandsTable tbody, .datatable tbody, table.table tbody').first();
    tbody.empty();

    if (data.length === 0) {
        renderEmptyTable();
        return;
    }

    data.forEach(brand => {
        let statusBadge = brand.status == 1 
            ? '<span class="badge table-badge bg-success fw-medium fs-10">Active</span>' 
            : '<span class="badge table-badge bg-danger fw-medium fs-10">Inactive</span>';

        const isSelected = selectedBrands.has(brand.id.toString());
        
        tbody.append(`
            <tr>
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" data-id="${brand.id}" ${isSelected ? 'checked' : ''}>
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td>
                    <div class="d-flex align-items-center">
                        <a href="javascript:void(0);" class="view-brand-btn" data-id="${brand.id}">
                            <span class="brand-name">${escapeHtml(brand.name)}</span>
                        </a>
                    </div>
                </td>
                <td><span class="text-muted">${escapeHtml(brand.slug)}</span></td>
                <td>
                    <div class="text-truncate" style="max-width: 250px;" 
                         title="${escapeHtml(brand.description || '')}">
                        ${brand.description ? escapeHtml(brand.description) : '<span class="text-muted">No description</span>'}
                    </div>
                </td>
                <td>${formatDate(brand.created_at)}</td>
                <td>${statusBadge}</td>
                <td class="action-table-data">
                    <div class="edit-delete-action">
                        <a class="me-2 p-2 edit-brand-btn" href="javascript:void(0);" 
                           data-id="${brand.id}" data-bs-toggle="modal" data-bs-target="#edit-brand">
                            <i data-feather="edit" class="feather-edit"></i>
                        </a>
                        <a class="p-2 delete-brand-btn" href="javascript:void(0);" 
                           data-id="${brand.id}" data-bs-toggle="modal" data-bs-target="#delete-brand-modal">
                            <i data-feather="trash-2" class="feather-trash-2"></i>
                        </a>
                    </div>
                </td>
            </tr>
        `);
    });
}

function renderEmptyTable() {
    let tbody = $('#brandsTable tbody, .datatable tbody, table.table tbody').first();
    tbody.empty();
    
    tbody.append(`
        <tr>
            <td colspan="7" class="text-center py-5">
                <div class="empty-state">
                    <i class="ti ti-package-off fs-1 text-muted mb-3"></i>
                    <h5>No brands found</h5>
                    <p class="text-muted mb-4">Try adjusting your search or filters</p>
                    <button class="btn btn-primary" id="clearFiltersEmpty">
                        <i class="ti ti-filter-off me-2"></i>
                        Clear All Filters
                    </button>
                </div>
            </td>
        </tr>
    `);
    
    // Add event listener for clear filters button in empty state
    $('#clearFiltersEmpty').off('click').on('click', clearAllFilters);
}

function renderPagination(totalPages) {
    const $pagination = $('#pagination');
    $pagination.empty();

    if (totalPages <= 1) return;

    // Previous button
    $pagination.append(`
        <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" data-page="${currentPage - 1}">
                <i class="ti ti-chevron-left"></i>
            </a>
        </li>
    `);

    // Page numbers
    const maxVisiblePages = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxVisiblePages / 2));
    let endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

    if (endPage - startPage + 1 < maxVisiblePages) {
        startPage = Math.max(1, endPage - maxVisiblePages + 1);
    }

    if (startPage > 1) {
        $pagination.append(`
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" data-page="1">1</a>
            </li>
            ${startPage > 2 ? '<li class="page-item disabled"><span class="page-link">...</span></li>' : ''}
        `);
    }

    for (let i = startPage; i <= endPage; i++) {
        $pagination.append(`
            <li class="page-item ${i === currentPage ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" data-page="${i}">${i}</a>
            </li>
        `);
    }

    if (endPage < totalPages) {
        $pagination.append(`
            ${endPage < totalPages - 1 ? '<li class="page-item disabled"><span class="page-link">...</span></li>' : ''}
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" data-page="${totalPages}">${totalPages}</a>
            </li>
        `);
    }

    // Next button
    $pagination.append(`
        <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0);" data-page="${currentPage + 1}">
                <i class="ti ti-chevron-right"></i>
            </a>
        </li>
    `);

    // Page click event
    $pagination.find('.page-link').on('click', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        if (page && page >= 1 && page <= totalPages && page !== currentPage) {
            currentPage = page;
            loadBrands();
            // Scroll to top of table
            $('.card-body').animate({ scrollTop: 0 }, 300);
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

function updateFilterBadge(badgeId, count) {
    const $badge = $('#' + badgeId);
    if (count > 0) {
        $badge.text(count).removeClass('d-none');
    } else {
        $badge.addClass('d-none');
    }
}

function updateActiveFiltersDisplay() {
    const activeFilters = [];
    
    if (filters.search) {
        activeFilters.push(`<span class="badge bg-info me-2 mb-1">Search: "${escapeHtml(filters.search)}"</span>`);
    }
    
    if (filters.status !== 'all') {
        const statusText = filters.status === '1' ? 'Active' : 'Inactive';
        const statusColor = filters.status === '1' ? 'success' : 'danger';
        activeFilters.push(`<span class="badge bg-${statusColor} me-2 mb-1">Status: ${statusText}</span>`);
    }
    
    if (filters.sort !== 'latest') {
        const sortText = capitalizeFirstLetter(filters.sort);
        activeFilters.push(`<span class="badge bg-warning me-2 mb-1">Sort: ${sortText}</span>`);
    }

    if (activeFilters.length > 0) {
        $('#filterTags').html(activeFilters.join(''));
        $('#activeFilters').removeClass('d-none');
    } else {
        $('#activeFilters').addClass('d-none');
    }
}

function clearAllFilters() {
    filters = {
        search: '',
        status: 'all',
        sort: 'latest'
    };
    
    $('#brandSearch').val('');
    $('.clear-search').hide();
    $('#sortText').text('Latest');
    updateFilterBadge('statusFilterBadge', 0);
    currentPage = 1;
    pageSize = 10;
    $('#pageSize').val('10');
    
    loadBrands();
}

function updateBulkActions() {
    const count = selectedBrands.size;
    
    if (count > 0) {
        $('#selectedCount').text(`${count} ${count === 1 ? 'item' : 'items'} selected`);
        $('#bulkActions').removeClass('d-none');
    } else {
        $('#bulkActions').addClass('d-none');
    }
}

function updateSelectAllCheckbox() {
    const totalCheckboxes = $('tbody input[type="checkbox"]').length;
    const checkedCheckboxes = $('tbody input[type="checkbox"]:checked').length;
    
    $('#select-all').prop('checked', checkedCheckboxes > 0 && checkedCheckboxes === totalCheckboxes);
    $('#select-all').prop('indeterminate', checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes);
}

function clearSelection() {
    selectedBrands.clear();
    $('input[type="checkbox"]').prop('checked', false);
    $('#select-all').prop('indeterminate', false);
    updateBulkActions();
}

function bulkUpdateStatus(status) {
    if (selectedBrands.size === 0) return;
    
    const ids = Array.from(selectedBrands);
    const statusText = status === 1 ? 'activate' : 'deactivate';
    
    return window.AppConfirm(`Are you sure you want to ${statusText} ${ids.length} brand(s)?`).then(function (ok) { if (!ok) return;
    
    showLoading();
    
    $.ajax({
        url: 'api/products/update_brands_status.php',
        method: 'POST',
        data: {
            ids: ids,
            status: status
        },
        success: function(res) {
            hideLoading();
            if (res.success) {
                showToast(`Successfully ${statusText}d ${ids.length} brand(s)`, 'success');
                clearSelection();
                loadBrands();
            } else {
                showToast(res.message || `Failed to ${statusText} brands`, 'error');
            }
        },
        error: function() {
            hideLoading();
            showToast('Network error', 'error');
        }
    });
    });
}

function bulkDeleteBrands() {
    if (selectedBrands.size === 0) return;
    
    const ids = Array.from(selectedBrands);
    
    // Show password verification modal
    showDeletePasswordModal(ids);
}

// Function to show password verification modal
function showDeletePasswordModal(ids) {
    // Remove existing modal if any
    $('#deletePasswordModal').remove();
    
    const modalHtml = `
        <div class="modal fade" id="deletePasswordModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Confirm Deletion</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger">
                            <i class="ti ti-alert-triangle me-2"></i>
                            <strong>Warning:</strong> You are about to delete ${ids.length} brand(s). This action cannot be undone.
                        </div>
                        <div class="mb-3">
                            <p class="mb-2">Please enter your password to confirm deletion:</p>
                            <input type="password" 
                                   class="form-control" 
                                   id="deletePassword"
                                   placeholder="Enter your password"
                                   autocomplete="current-password">
                            <div class="form-text">Your password is required for security purposes.</div>
                        </div>
                        <div id="deleteError" class="alert alert-danger d-none"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" 
                                class="btn btn-danger" 
                                id="confirmBulkDelete"
                                data-ids='${JSON.stringify(ids)}'
                                disabled>
                            <i class="ti ti-trash me-2"></i>
                            Delete ${ids.length} Brand(s)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `;
    
    $('body').append(modalHtml);
    
    const modal = new bootstrap.Modal(document.getElementById('deletePasswordModal'));
    modal.show();
    
    // Enable/disable delete button based on password input
    $('#deletePassword').on('input', function() {
        const password = $(this).val().trim();
        $('#confirmBulkDelete').prop('disabled', password.length === 0);
    });
    
    // Handle password submission
    $('#deletePassword').on('keypress', function(e) {
        if (e.which === 13 && $(this).val().trim().length > 0) {
            $('#confirmBulkDelete').click();
        }
    });
    
    // Handle delete confirmation
    $('#confirmBulkDelete').off('click').on('click', function() {
        const password = $('#deletePassword').val().trim();
        const ids = $(this).data('ids');
        
        if (!password) {
            $('#deleteError').text('Please enter your password').removeClass('d-none');
            return;
        }
        
        performBulkDelete(ids, password);
    });
    
    // Clear error when typing
    $('#deletePassword').on('input', function() {
        $('#deleteError').addClass('d-none');
    });
    
    // Clear password when modal closes
    $('#deletePasswordModal').on('hidden.bs.modal', function() {
        $(this).remove();
    });
}

function performBulkDelete(ids, password) {
    showLoading();
    $('#deleteError').addClass('d-none');
    
    $.ajax({
        url: 'api/products/delete_brands.php',
        method: 'POST',
        data: {
            ids: ids,
            password: password
        },
        success: function(res) {
            hideLoading();
            
            if (res.success) {
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('deletePasswordModal'));
                modal.hide();
                
                // Show success message
                showToast(`Successfully deleted ${res.deleted} brand(s)`, 'success');
                
                // Clear selection and reload data
                clearSelection();
                loadBrands();
            } else {
                // Show error in modal
                $('#deleteError').text(res.message || 'Failed to delete brands').removeClass('d-none');
                $('#deletePassword').val('').focus();
                $('#confirmBulkDelete').prop('disabled', true);
            }
        },
        error: function(xhr, status, error) {
            hideLoading();
            $('#deleteError').text('Network error. Please try again.').removeClass('d-none');
        }
    });
}

function exportData(format) {
    const params = new URLSearchParams({
        ...filters,
        export: format,
        all: 'true',
        limit: 10000 // Export all (adjust as needed)
    });

    // Create a temporary link to trigger download
    const link = document.createElement('a');
    link.href = `api/products/export_brands.php?${params}`;
    link.download = `brands_export_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

// Helper functions
function formatDate(dateString) {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

function capitalizeFirstLetter(string) {
    return string.charAt(0).toUpperCase() + string.slice(1);
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function showLoading() {
    $('#brandsTable tbody, .datatable tbody, table.table tbody').first().html(`
        <tr>
            <td colspan="7" class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 text-muted">Loading brands...</p>
            </td>
        </tr>
    `);
}

function hideLoading() {
    // Loading state is cleared in renderTable or renderEmptyTable
}


$(document).ready(function() {
    loadBrands();
});


$(document).on('click', '.edit-brand-btn', function () {
    let brandId = $(this).data('id');
    if (!brandId) return;

    $.ajax({
        url: 'get_brand.php', // Endpoint to fetch single brand by id
        type: 'POST',
        data: { id: brandId },
        dataType: 'json',
        success: function(res) {
            if (!res.success) {
                showToast('Brand not found', 'error');
                return;
            }

            let brand = res.data;

            // Populate modal fields
            $('#editBrandForm input[name="id"]').val(brand.id);
            $('#editBrandForm input[name="name"]').val(brand.name);
            $('#editBrandForm input[name="slug"]').val(brand.slug);
            $('#editBrandForm input[name="description"]').val(brand.description ?? '');
            $('#editBrandForm input[name="status"]').prop('checked', brand.status == 1);
        },
        error: function() {
            showToast('Error fetching brand details', 'error');
        }
    });
});

$('#editBrandForm').on('submit', function(e) {
    e.preventDefault();
    let form = $(this);
    
    $.ajax({
        url: 'update_brand.php',
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                showToast(res.message, 'success');
                $('#edit-brand').modal('hide');
                // Optionally reload table or update row dynamically
                loadBrands();
            } else {
                showToast(res.message, 'error');
            }
        },
        error: function(err) {
            showToast('Something went wrong. Try again.', 'error');
        }
    });
})

$(document).on('click', '.delete-brand-btn', function() {
    let brandId = $(this).data('id');
    $('#delete-brand-modal input[name="brand_id"]').val(brandId);
});

// Handle delete form submission
$('#deleteBrandForm').on('submit', function(e) {
    e.preventDefault();

    let brandId = $(this).find("[name='brand_id']").val();
    let password = $(this).find("[name='password']").val();

    $.ajax({
        url: 'delete_brand.php',
        type: 'POST',
        data: { id: brandId, password: password },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                showToast("Brand deleted successfully!", 'success');
                $('#delete-brand-modal').modal('hide');
                $('#deleteBrandForm')[0].reset();
                loadBrands(); // Refresh brand table
            } else {
                showToast(res.message, 'error');
            }
        },
        error: function() {
            showToast("Something went wrong. Try again.", 'error');
        }
    });
});
