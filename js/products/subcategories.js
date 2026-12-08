$("#addSubCategoryForm").on("submit", function(e) {
    e.preventDefault();

    let categoryId = $(this).find("select[name='category_id']").val();
    let name = $(this).find("input[name='subcategory_name']").val();
    let description = $(this).find("textarea[name='description']").val();
    let status = $(this).find("input[type='checkbox']").is(":checked") ? 1 : 0;

    $.ajax({
        url: "add_subcategory.php",
        method: "POST",
        data: {
            category_id: categoryId,
            name: name,
            description: description,
            status: status
        },
        dataType: "json",
        success: function(response) {
            if (response.success) {
                $("#addSubCategoryForm")[0].reset();
                $("#addSubCategoryModal").modal("hide");

                // Add to subcategory dropdown immediately
                $("select[name='subcategory_id']").append(
                    $("<option>", { value: response.id, text: response.name, selected: true })
                );

                showToast("Subcategory added successfully!", 'success');
                loadSubcategories();
            } else {
                showToast("Error: " + response.message, 'error');
            }
        },
        error: function(err) {
            showToast("Something went wrong. Check console for details.", 'error');
            console.error(err.responseText);
        }
    });
});

function loadCategoriesForDropdown() {
    $.getJSON("get_categories.php", function(res) {
        if (res.success) {
            console.log('tumechukua')
            let select = $("select[name='category_id']");
            select.empty();
            select.append('<option value="">Select Category</option>');

            res.data.forEach(cat => {
                select.append(`<option value="${cat.id}">${cat.name}</option>`);
            });

            // reinitialize plugin if you're using Select2 / Bootstrap select
            if (select.hasClass("select2")) {
                select.trigger("change");
            }
        } else {
            showToast("Failed to load categories", "error");
        }
    });
}

// load categories when modal opens
$('#add-category').on('shown.bs.modal', function () {
    loadCategoriesForDropdown();
});

let currentPage = 1;
let pageSize = 10;
let filters = {
    search: '',
    category_id: 'all',
    status: 'all'
};
let currentData = [];
let totalRecords = 0;

// Initialize
$(document).ready(function() {
    loadSubcategories();
    loadCategoryFilters();
    setupEventListeners();
});

function setupEventListeners() {
    // Search with debounce
    let searchTimeout;
    $('#globalSearch').on('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            filters.search = $(this).val();
            currentPage = 1;
            loadSubcategories();
        }, 500);
    });

    // Clear search
    $('.clear-search').on('click', function() {
        $('#globalSearch').val('');
        filters.search = '';
        loadSubcategories();
        $(this).hide();
    });

    // Category filter
    $(document).on('click', '.filter-category', function() {
        const categoryId = $(this).data('id');
        filters.category_id = categoryId;
        updateFilterBadge('categoryFilterBadge', categoryId !== 'all' ? 1 : 0);
        currentPage = 1;
        loadSubcategories();
    });

    // Status filter
    $(document).on('click', '.filter-status', function() {
        const status = $(this).data('status');
        filters.status = status;
        updateFilterBadge('statusFilterBadge', status !== 'all' ? 1 : 0);
        currentPage = 1;
        loadSubcategories();
    });

    // Page size change
    $('#pageSize').on('change', function() {
        pageSize = $(this).val();
        currentPage = 1;
        loadSubcategories();
    });

    // Clear all filters
    $('#clearFiltersBtn, #clearAllFilters').on('click', function() {
        clearAllFilters();
    });

    // Export functionality
    $(document).on('click', '.export-option', function() {
        const format = $(this).data('format');
        exportData(format);
    });

    // Category search in filter dropdown
    $('#categorySearch').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        $('.filter-category').each(function() {
            const text = $(this).text().toLowerCase();
            $(this).toggle(text.includes(searchTerm));
        });
    });
}

function loadCategoryFilters() {
    $.getJSON("api/products/get_categories.php", function(res) {
        if (res.success) {
            const $categoryList = $('.category-list');
            $categoryList.empty();
            $categoryList.append('<a href="javascript:void(0);" class="dropdown-item rounded-1 filter-category" data-id="all">All Categories</a>');
            
            res.data.forEach(category => {
                $categoryList.append(`
                    <a href="javascript:void(0);" class="dropdown-item rounded-1 filter-category" 
                       data-id="${category.id}">${category.name}</a>
                `);
            });
        }
    });
}

function loadSubcategories() {
    const params = new URLSearchParams({
        page: currentPage,
        limit: pageSize,
        ...filters
    });

    $.getJSON(`api/products/get_subcategories.php?${params}`, function(res) {
        if (res.success) {
            currentData = res.data;
            totalRecords = res.total;
            
            renderTable(res.data);
            renderPagination(res.total_pages);
            updatePaginationInfo();
            updateActiveFiltersDisplay();
            feather.replace();
        } else {
            showToast("Failed to load subcategories", "error");
        }
    });
}

function renderTable(data) {
    let tbody = $("#subcategoriesTable tbody");
    tbody.empty();

    if (data.length === 0) {
        tbody.append(`
            <tr>
                <td colspan="6" class="text-center py-5">
                    <div class="empty-state">
                        <i class="ti ti-search-off fs-1 text-muted mb-3"></i>
                        <h5>No subcategories found</h5>
                        <p class="text-muted">Try adjusting your search or filters</p>
                    </div>
                </td>
            </tr>
        `);
        return;
    }

    data.forEach(sc => {
        let statusBadge = sc.status == 1 
            ? '<span class="badge bg-success">Active</span>' 
            : '<span class="badge bg-danger">Inactive</span>';

        tbody.append(`
            <tr>
                <td>${sc.category_name}</td>
                <td>
                    <div class="fw-medium">${sc.name}</div>
                    <small class="text-muted">ID: ${sc.id}</small>
                </td>
                <td>
                    <div class="text-truncate" style="max-width: 300px;" 
                         title="${sc.description || ''}">
                        ${sc.description || '<span class="text-muted">No description</span>'}
                    </div>
                </td>
                <td>${formatDate(sc.created_at)}</td>
                <td>${statusBadge}</td>
                <td class="action-table-data">
                    <div class="edit-delete-action">
                        <a class="me-2 p-2 edit-subcategory-btn" 
                           href="javascript:void(0);" 
                           data-id="${sc.id}">
                            <i data-feather="edit" class="feather-edit"></i>
                        </a>
                        <a class="p-2 delete-subcategory-btn" 
                           href="javascript:void(0);" 
                           data-id="${sc.id}">
                            <i data-feather="trash-2" class="feather-trash-2"></i>
                        </a>
                    </div>
                </td>
            </tr>
        `);
    });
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
            loadSubcategories();
        }
    });
}

function updatePaginationInfo() {
    const start = ((currentPage - 1) * pageSize) + 1;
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
        activeFilters.push(`<span class="badge bg-info me-2">Search: "${filters.search}"</span>`);
    }
    
    if (filters.category_id !== 'all') {
        const categoryName = $(`.filter-category[data-id="${filters.category_id}"]`).text();
        activeFilters.push(`<span class="badge bg-primary me-2">Category: ${categoryName}</span>`);
    }
    
    if (filters.status !== 'all') {
        const statusText = filters.status === '1' ? 'Active' : 'Inactive';
        activeFilters.push(`<span class="badge bg-warning me-2">Status: ${statusText}</span>`);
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
        category_id: 'all',
        status: 'all'
    };
    
    $('#globalSearch').val('');
    $('.clear-search').hide();
    updateFilterBadge('categoryFilterBadge', 0);
    updateFilterBadge('statusFilterBadge', 0);
    currentPage = 1;
    pageSize = 10;
    $('#pageSize').val('10');
    
    loadSubcategories();
}

function exportData(format) {
    const params = new URLSearchParams({
        ...filters,
        export: format,
        all: 'true' // Get all data for export
    });

    // Create a temporary link to trigger download
    const link = document.createElement('a');
    link.href = `api/products/export_subcategories.php?${params}`;
    link.download = `subcategories_${new Date().toISOString().split('T')[0]}.${format}`;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
}

// Search input visibility
$('#globalSearch').on('input', function() {
    $('.clear-search').toggle(!!$(this).val());
});

$(document).ready(loadSubcategories);

$(document).on('click', '.edit-subcategory-btn', function() {
    const subcatId = $(this).data('id');
    if (!subcatId) return;

    $.ajax({
        url: 'get_subcategory.php',
        type: 'POST',
        data: { id: subcatId },
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                const sc = res.data;

                // Fill form
                $('#editSubcategoryForm [name="id"]').val(sc.id);
                $('#editSubcategoryForm [name="name"]').val(sc.name);
                $('#editSubcategoryForm [name="description"]').val(sc.description || '');
                $('#editSubcategoryForm [name="status"]').prop('checked', sc.status == 1);

                // Load categories dynamically
                $.getJSON('get_categories.php', function(catRes) {
                    if (catRes.success) {
                        const select = $('#editSubcategoryForm [name="category_id"]');
                        select.empty();
                        catRes.data.forEach(cat => {
                            select.append(
                                $('<option>', { value: cat.id, text: cat.name, selected: cat.id == sc.category_id })
                            );
                        });
                    }
                });

            } else {
                showToast("Subcategory not found", "error");
            }
        },
        error: function() {
            showToast("Error fetching subcategory details", "error");
        }
    });
});


$('#editSubcategoryForm').on('submit', function(e) {
    e.preventDefault();

    const data = $(this).serialize();

    $.ajax({
        url: 'edit_subcategory.php',
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                $('#editSubcategoryForm')[0].reset();
                $('#edit-subcategory').modal('hide');
                showToast("Subcategory updated successfully!", 'success');

                // Refresh table
                loadSubcategories();
            } else {
                showToast(res.message || "Failed to update subcategory", 'error');
            }
        },
        error: function(err) {
            showToast("Something went wrong", 'error');
            console.error(err);
        }
    });
});

$(document).on('click', '.delete-subcategory-btn', function() {
    const subcatId = $(this).data('id');
    $('#deleteSubcategoryForm [name="id"]').val(subcatId);
});

$('#deleteSubcategoryForm').on('submit', function(e) {
    e.preventDefault();

    const data = $(this).serialize();

    $.ajax({
        url: 'delete_subcategory.php',
        type: 'POST',
        data: data,
        dataType: 'json',
        success: function(res) {
            if (res.success) {
                $('#delete-subcategory-modal').modal('hide');
                showToast("Subcategory deleted successfully!", "success");

                // Refresh table
                setTimeout(() => location.reload(), 800);
            } else {
                showToast(res.message || "Failed to delete subcategory", "error");
            }
        },
        error: function(err) {
            showToast("Something went wrong, please try again!", "error");
            console.error(err);
            
        }
    });
});

$(document).ready(function() {
    $('.datatable').DataTable({
        searching: false,      // Disable search box
        paging: false,         // Disable pagination
        info: false,           // Hide "Showing X of Y entries" info
        ordering: true,        // Keep sorting enabled (optional)
        lengthChange: false,   // Disable "Show X entries" dropdown
        // Other options...
    });
});