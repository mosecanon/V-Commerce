// Global variables
var currentPage = 1;
var itemsPerPage = 10;
var currentSearch = '';
var currentStatusFilter = 'all';

$(document).ready(function() {
    // Load initial data
    loadUsers();
    
    // Search functionality
    $('#searchInput').on('keyup', debounce(function() {
        currentSearch = $(this).val();
        currentPage = 1;
        loadUsers();
    }, 500));
    
    // Status filter
    $(document).on('click', '.filter-status', function(e) {
        e.preventDefault();
        currentStatusFilter = $(this).data('status');
        $('.filter-status').removeClass('active');
        $(this).addClass('active');
        currentPage = 1;
        loadUsers();
    });
    
    // Items per page
    $(document).on('click', '.per-page-option', function(e) {
        e.preventDefault();
        itemsPerPage = $(this).data('per-page');
        $('#perPageLabel').text(itemsPerPage);
        currentPage = 1;
        loadUsers();
    });
    
    // Export functionality
    $(document).on('click', '.export-btn', function(e) {
        e.preventDefault();
        var format = $(this).data('format');
        exportUsers(format);
    });
    
    // Select all checkbox
    $(document).on('change', '#select-all', function() {
        var isChecked = $(this).prop('checked');
        $('.row-select').prop('checked', isChecked);
    });
    
    // Edit user button (delegated)
    $(document).on('click', '.edit-user-btn', function(e) {
        e.preventDefault();
        var userId = $(this).data('id');
        editUser(userId);
    });
    
    // Delete user button (delegated)
    $(document).on('click', '.delete-user', function(e) {
        e.preventDefault();
        var userId = $(this).data('id');
        deleteUser(userId);
    });
    
    // Add user button
    $('#addUserBtn').on('click', function() {
        $('#addUserModal').modal('show');
    });
});

// Load users with custom pagination
function loadUsers() {
    // Show loading state
    $('#usersTableBody').html(`
        <tr>
            <td colspan="7" class="text-center py-4">
                <div class="spinner-border" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2 mb-0">Loading users...</p>
            </td>
        </tr>
    `);
    
    $.ajax({
        url: 'api/users/fetch-users.php',
        type: 'GET',
        data: {
            page: currentPage,
            per_page: itemsPerPage,
            search: currentSearch,
            status: currentStatusFilter
        },
        success: function(response) {
            console.log(response)
            if (response.success) {
                renderUsersTable(response.data);
                updatePagination(response.pagination);
            } else {
                $('#usersTableBody').html(`
                    <tr>
                        <td colspan="7" class="text-center text-danger">
                            <i class="ti ti-alert-circle me-2"></i>
                            ${response.message || 'Failed to load users'}
                        </td>
                    </tr>
                `);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            $('#usersTableBody').html(`
                <tr>
                    <td colspan="7" class="text-center text-danger">
                        <i class="ti ti-alert-circle me-2"></i>
                        Failed to load users. Please try again.
                    </td>
                </tr>
            `);
        }
    });
}

// Render users table
function renderUsersTable(users) {
    var html = '';
    
    if (users.length === 0) {
        html = `
            <tr>
                <td colspan="7" class="text-center">
                    <div class="text-muted py-4">
                        <i class="ti ti-users-off fs-1"></i>
                        <p class="mt-2 mb-0">No users found</p>
                        <small class="text-muted">Try changing your search or filters</small>
                    </div>
                </td>
            </tr>
        `;
    } else {
        users.forEach(function(user) {
            // Status badge
            var statusBadge = user.status == 1 
                ? '<span class="d-inline-flex align-items-center p-1 pe-2 rounded-1 text-white bg-success fs-10"><i class="ti ti-point-filled me-1 fs-11"></i>Active</span>'
                : '<span class="d-inline-flex align-items-center p-1 pe-2 rounded-1 text-white bg-danger fs-10"><i class="ti ti-point-filled me-1 fs-11"></i>Inactive</span>';
            
            // Action buttons based on status
            var actionButtons = `
                <div class="edit-delete-action">
                    <a class="me-2 p-2 mb-0" href="view_user.php?id=${user.id}">
                        <i class="ti ti-eye action-eye"></i>
                    </a>
                    <a class="me-2 p-2 mb-0 edit-user-btn" href="#" data-id="${user.id}">
                        <i class="ti ti-edit"></i>
                    </a>`;
            
            if (user.status == 1) {
                // Active user - show deactivate button
                actionButtons += `
                    <a href="#" class="p-2 mb-0 deactivate-user" data-id="${user.id}" title="Deactivate">
                        <i class="ti ti-user-off text-danger"></i>
                    </a>`;
            } else {
                // Inactive user - show activate button
                actionButtons += `
                    <a href="#" class="p-2 mb-0 activate-user" data-id="${user.id}" title="Activate">
                        <i class="ti ti-user-check text-success"></i>
                    </a>`;
            }
            
            actionButtons += `</div>`;
            
            // Rest of your row HTML...
            html += `
            <tr>
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" class="row-select" value="${user.id}">
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td>${escapeHtml(user.username)}</td>
                <td>${user.phone || '-'}</td>
                <td>${escapeHtml(user.email)}</td>
                <td>${escapeHtml(user.role_name)}</td>
                <td>${statusBadge}</td>
                <td>${actionButtons}</td>
            </tr>
            `;
        })
    }
    
    $('#usersTableBody').html(html);
}

// Update pagination controls
function updatePagination(pagination) {
    $('#showingFrom').text(pagination.from);
    $('#showingTo').text(pagination.to);
    $('#totalRecords').text(pagination.total_records);
    
    var html = '';
    var totalPages = pagination.total_pages;
    var current = pagination.current_page;
    
    // Previous button
    if (current > 1) {
        html += `
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${current - 1})" aria-label="Previous">
                    <i class="ti ti-chevron-left"></i>
                </a>
            </li>
        `;
    } else {
        html += `
            <li class="page-item disabled">
                <span class="page-link"><i class="ti ti-chevron-left"></i></span>
            </li>
        `;
    }
    
    // Always show first page
    html += `
        <li class="page-item ${current === 1 ? 'active' : ''}">
            <a class="page-link" href="javascript:void(0);" onclick="changePage(1)">1</a>
        </li>
    `;
    
    // Calculate page range
    var startPage = Math.max(2, current - 2);
    var endPage = Math.min(totalPages - 1, current + 2);
    
    // Add ellipsis if needed before
    if (startPage > 2) {
        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
    }
    
    // Add middle pages
    for (var i = startPage; i <= endPage; i++) {
        if (i > 1 && i < totalPages) {
            html += `
                <li class="page-item ${current === i ? 'active' : ''}">
                    <a class="page-link" href="javascript:void(0);" onclick="changePage(${i})">${i}</a>
                </li>
            `;
        }
    }
    
    // Add ellipsis if needed after
    if (endPage < totalPages - 1) {
        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
    }
    
    // Always show last page if there is more than 1 page
    if (totalPages > 1) {
        html += `
            <li class="page-item ${current === totalPages ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${totalPages})">${totalPages}</a>
            </li>
        `;
    }
    
    // Next button
    if (current < totalPages) {
        html += `
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${current + 1})" aria-label="Next">
                    <i class="ti ti-chevron-right"></i>
                </a>
            </li>
        `;
    } else {
        html += `
            <li class="page-item disabled">
                <span class="page-link"><i class="ti ti-chevron-right"></i></span>
            </li>
        `;
    }
    
    $('#pagination').html(html);
}

// Change page function
function changePage(page) {
    currentPage = page;
    loadUsers();
    // Scroll to top of table
    $('.card-body').get(0)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Export function
function exportUsers(format) {
    var searchValue = currentSearch;
    var statusFilter = currentStatusFilter !== 'all' ? currentStatusFilter : '';
    
    var exportUrl = `api/users/export.php?type=${format}`;
    
    if (searchValue) {
        exportUrl += `&search=${encodeURIComponent(searchValue)}`;
    }
    
    if (statusFilter) {
        exportUrl += `&status=${statusFilter}`;
    }
    
    console.log('Export URL:', exportUrl);
    window.location.href = exportUrl;
    
    // Show notification
    showNotification(`Exporting users as ${format.toUpperCase()}...`, 'info');
}

// Edit user function
function editUser(userId) {
    console.log('Editing user ID:', userId);
    
    $.ajax({
        url: 'api/users/get-user.php',
        type: 'GET',
        data: { id: userId },
        success: function(response) {
            if (response.success) {
                $('#editUserId').val(response.data.id);
                $('#editUserName').val(response.data.name);
                $('#editUserEmail').val(response.data.email);
                $('#editUserPhone').val(response.data.phone);
                $('#editUserRole').val(response.data.role);
                
                // Set checkbox status
                if (response.data.status == 1) {
                    $('#editUserStatus').prop('checked', true);
                } else {
                    $('#editUserStatus').prop('checked', false);
                }
                
                // Clear password fields
                $('#editUserPassword').val('');
                $('#editUserConfirmPassword').val('');
                
                // Show edit modal
                $('#editUserModal').modal('show');
            } else {
                showNotification(response.message || 'Failed to load user', 'danger');
            }
        },
        error: function(xhr, status, error) {
            //console.error('AJAX Error:', status, error);
            //console.error('Response:', xhr.responseText);
            showNotification('Failed to load user. Please try again.', 'danger');
        }
    });
}

// Handle form submission with AJAX
$(document).ready(function() {
    // Toggle password visibility
    $(document).on('click', '.toggle-password', function() {
        var input = $(this).parent().find('.pass-input');
        var icon = $(this).find('.toggle-password-icon');
        
        if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            icon.removeClass('ti-eye-off').addClass('ti-eye');
        } else {
            input.attr('type', 'password');
            icon.removeClass('ti-eye').addClass('ti-eye-off');
        }
    });
    
    // Handle edit form submission
    $('#editUserForm').on('submit', function(e) {
        e.preventDefault();
        
        var formData = $(this).serialize();
        
        // Password validation
        var password = $('#editUserPassword').val();
        var confirmPassword = $('#editUserConfirmPassword').val();
        
        if (password && password !== confirmPassword) {
            showNotification('Passwords do not match', 'danger');
            return;
        }
        
        $.ajax({
            url: 'api/users/update-user.php',
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    showNotification(response.message || 'User updated successfully', 'success');
                    $('#editUserModal').modal('hide');
                    loadUsers(); // Reload the users table
                } else {
                    showNotification(response.message || 'Failed to update user', 'danger');
                }
            },
            error: function(xhr, status, error) {
                //console.error('Update error:', error);
                showNotification('Failed to update user. Please try again.', 'danger');
            }
        });
    });
});

function deactivateUser(userId) {
    if (confirm('Are you sure you want to deactivate this user?')) {
        $.ajax({
            url: 'api/users/delete.php', // This now deactivates
            type: 'POST',
            data: { id: userId },
            success: function(response) {
                if (response.success) {
                    showNotification(response.message || 'User deactivated successfully', 'success');
                    loadUsers(); // Reload the table
                } else {
                    showNotification(response.message || 'Failed to deactivate user', 'danger');
                }
            },
            error: function(xhr, status, error) {
                console.error('Deactivate error:', error);
                showNotification('Failed to deactivate user. Please try again.', 'danger');
            }
        });
    }
}

function activateUser(userId) {
    if (confirm('Are you sure you want to activate this user?')) {
        $.ajax({
            url: 'api/users/activate.php',
            type: 'POST',
            data: { id: userId },
            success: function(response) {
                if (response.success) {
                    showNotification(response.message || 'User activated successfully', 'success');
                    loadUsers(); // Reload the table
                } else {
                    showNotification(response.message || 'Failed to activate user', 'danger');
                }
            },
            error: function() {
                showNotification('Failed to activate user. Please try again.', 'danger');
            }
        });
    }
}

// Update event handlers
$(document).on('click', '.deactivate-user', function(e) {
    e.preventDefault();
    var userId = $(this).data('id');
    deactivateUser(userId);
});

$(document).on('click', '.activate-user', function(e) {
    e.preventDefault();
    var userId = $(this).data('id');
    activateUser(userId);
});

// Utility functions
function debounce(func, wait) {
    var timeout;
    return function executedFunction() {
        var context = this;
        var args = arguments;
        var later = function() {
            timeout = null;
            func.apply(context, args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function escapeHtml(text) {
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

function showNotification(message, type = 'info') {
    // Create notification element
    var notification = $(`
        <div class="toast align-items-center text-bg-${type} border-0 position-fixed" style="top: 20px; right: 20px; z-index: 9999;">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="ti ${type === 'success' ? 'ti-circle-check' : type === 'danger' ? 'ti-alert-circle' : 'ti-info-circle'} me-2"></i>
                    ${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        </div>
    `);
    
    $('body').append(notification);
    var toast = new bootstrap.Toast(notification[0]);
    toast.show();
    
    // Remove after 3 seconds
    notification.on('hidden.bs.toast', function() {
        $(this).remove();
    });
}