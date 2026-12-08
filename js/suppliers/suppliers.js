// Add Supplier Form Handler
document.addEventListener('DOMContentLoaded', function() {
    const addSupplierForm = document.getElementById('addSupplierForm');
    const submitBtn = document.getElementById('submitBtn');
    const formMessage = document.getElementById('formMessage');
    
    // Initialize Feather Icons
    if (typeof feather !== 'undefined') {
        feather.replace();
    }
    
    addSupplierForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Validate form
        if (!validateForm()) {
            return;
        }
        
        // Show loading state
        showLoadingState(true);
        clearMessages();
        
        // Create FormData object
        const formData = new FormData(this);
        
        // Add action type
        formData.append('action', 'add_supplier');
        
        // AJAX request
        fetch('api/suppliers/add-suppliers.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                showSuccessMessage(data.message || 'Supplier added successfully!');
                addSupplierForm.reset();
                
                // Close modal after 2 seconds
                setTimeout(() => {
                    const modal = bootstrap.Modal.getInstance(document.getElementById('add-supplier'));
                    modal.hide();
                    location.reload();
                    
                    // Refresh suppliers list if needed
                    if (typeof refreshSuppliersTable === 'function') {
                        refreshSuppliersTable();
                    }
                }, 2000);

            } else {
                throw new Error(data.message || 'Failed to add supplier');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showErrorMessage(error.message || 'An error occurred while adding supplier. Please try again.');
        })
        .finally(() => {
            showLoadingState(false);
        });
    });
    
    function isValidPhone(phone) {
        const cleanPhone = phone.replace(/[\s\-]/g, '');
        
        const kenyanRegex = /^(\+?254|0)?[17]\d{8}$/;
        return kenyanRegex.test(cleanPhone);
    }

    function validateForm() {
        const requiredFields = addSupplierForm.querySelectorAll('[required]');
        let isValid = true;
        
        clearMessages();
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('is-invalid');
            } else {
                field.classList.remove('is-invalid');
            }
        });
        
        // Email validation
        const emailField = document.getElementById('supplierEmail');
        if (emailField.value && !isValidEmail(emailField.value)) {
            isValid = false;
            emailField.classList.add('is-invalid');
            showErrorMessage('Please enter a valid email address.');
        }
        
        // Phone validation - check if country is Kenya for specific validation
        const phoneField = document.getElementById('supplierPhone');
        const countryField = document.getElementById('supplierCountry');
        
        if (phoneField.value) {
            if (countryField.value === 'Kenya') {
                if (!isValidPhone(phoneField.value)) {
                    isValid = false;
                    phoneField.classList.add('is-invalid');
                    showErrorMessage('Please enter a valid Kenyan phone number (e.g., 0712345678 or +254712345678)');
                }
            } else {
                // General international phone validation
                const generalPhoneRegex = /^[\+]?[0-9\s\-\(\)]{8,15}$/;
                if (!generalPhoneRegex.test(phoneField.value)) {
                    isValid = false;
                    phoneField.classList.add('is-invalid');
                    showErrorMessage('Please enter a valid phone number (8-15 digits)');
                }
            }
        }
        
        if (!isValid) {
            showErrorMessage('Please fill in all required fields correctly.');
        }
        
        return isValid;
    }
    
    function isValidEmail(email) {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return emailRegex.test(email);
    }
    
    function showLoadingState(show) {
        const btnText = submitBtn.querySelector('.btn-text');
        const spinner = submitBtn.querySelector('.spinner-border');
        
        if (show) {
            btnText.textContent = 'Adding...';
            spinner.classList.remove('d-none');
            submitBtn.disabled = true;
        } else {
            btnText.textContent = 'Add Supplier';
            spinner.classList.add('d-none');
            submitBtn.disabled = false;
        }
    }
    
    function showSuccessMessage(message) {
        formMessage.innerHTML = `
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }
    
    function showErrorMessage(message) {
        formMessage.innerHTML = `
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
    }
    
    function clearMessages() {
        formMessage.innerHTML = '';
        
        // Clear field validation styles
        const invalidFields = addSupplierForm.querySelectorAll('.is-invalid');
        invalidFields.forEach(field => {
            field.classList.remove('is-invalid');
        });
    }
    
    // Real-time validation
    const formFields = addSupplierForm.querySelectorAll('input, select');
    formFields.forEach(field => {
        field.addEventListener('blur', function() {
            if (this.hasAttribute('required') && !this.value.trim()) {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
            
            // Email validation on blur
            if (this.type === 'email' && this.value && !isValidEmail(this.value)) {
                this.classList.add('is-invalid');
            }
            
            // Phone validation on blur
            if (this.name === 'phone' && this.value && !isValidPhone(this.value)) {
                this.classList.add('is-invalid');
            }
        });
        
        field.addEventListener('input', function() {
            if (this.classList.contains('is-invalid')) {
                this.classList.remove('is-invalid');
            }
        });
    });
    
    // Reset form when modal is closed
    const supplierModal = document.getElementById('add-supplier');
    supplierModal.addEventListener('hidden.bs.modal', function () {
        addSupplierForm.reset();
        clearMessages();
    });
});

// Global variables
var currentPage = 1;
var itemsPerPage = 10;
var currentSearch = '';
var currentStatus = 'all';
var suppliersTable = null;

$(document).ready(function() {
    // Load initial data
    loadSuppliers();
    
    // Search functionality
    $('#searchInput').on('keyup', debounce(function() {
        currentSearch = $(this).val();
        currentPage = 1;
        loadSuppliers();
    }, 300));
    
    // Status filter
    $(document).on('click', '.filter-status', function(e) {
        e.preventDefault();
        $('.filter-status').removeClass('active');
        $(this).addClass('active');
        currentStatus = $(this).data('status');
        currentPage = 1;
        loadSuppliers();
    });
    
    // Export functionality
    $(document).on('click', '.export-btn', function(e) {
        e.preventDefault();
        var exportType = $(this).data('type');
        exportSuppliers(exportType);
    });
});

// Load suppliers with custom pagination
function loadSuppliers() {
    // Show loading
    $('#suppliersTableBody').html(`
        <tr>
            <td colspan="8" class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading suppliers...</p>
            </td>
        </tr>
    `);
    
    $.ajax({
        url: 'api/suppliers/suppliers-fetch.php', 
        type: 'POST',
        data: {
            page: currentPage,
            per_page: itemsPerPage,
            search: currentSearch,
            status: currentStatus
        },
        success: function(response) {
            if (response.success) {
                renderSuppliersTable(response);
                updatePagination(response.pagination);
            } else {
                $('#suppliersTableBody').html(`
                    <tr>
                        <td colspan="8" class="text-center text-danger">
                            ${response.message || 'Error loading suppliers'}
                        </td>
                    </tr>
                `);
            }
        },
        error: function() {
            $('#suppliersTableBody').html(`
                <tr>
                    <td colspan="8" class="text-center text-danger">
                        Failed to load suppliers. Please try again.
                    </td>
                </tr>
            `);
        }
    });
}

// Render suppliers table WITHOUT DataTables initialization
function renderSuppliersTable(response) {
    var html = '';
    
    if (response.suppliers.length === 0) {
        html = `
            <tr>
                <td colspan="8" class="text-center">
                    No suppliers found
                </td>
            </tr>
        `;
    } else {
        response.suppliers.forEach(function(supplier) {
            html += `
            <tr>
                <td>
                    <label class="checkboxs">
                        <input type="checkbox" class="row-select" value="${supplier.id}">
                        <span class="checkmarks"></span>
                    </label>
                </td>
                <td>${supplier.code || ''}</td>
                <td>${supplier.name || ''}</td>
                <td>${supplier.email || ''}</td>
                <td>${supplier.phone || ''}</td>
                <td>${supplier.country || ''}</td>
                <td>
                    ${supplier.status == 1 
                        ? '<span class="badge bg-success">Active</span>' 
                        : '<span class="badge bg-danger">Inactive</span>'}
                </td>
                <td>
                    <div class="dropdown">
                        <a class="dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="ti ti-dots-vertical"></i>
                        </a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item edit-supplier" href="#" data-id="${supplier.id}">
                                <i class="ti ti-edit me-2"></i>Edit
                            </a>
                            <a class="dropdown-item delete-supplier" href="#" data-id="${supplier.id}">
                                <i class="ti ti-trash me-2"></i>Delete
                            </a>
                        </div>
                    </div>
                </td>
            </tr>
            `;
        });
    }
    
    $('#suppliersTableBody').html(html);
    
    // Initialize DataTables only for display features (sorting, etc.)
    // Destroy existing instance if it exists
    if ($.fn.DataTable.isDataTable('#suppliersTable')) {
        suppliersTable.destroy();
        $('#suppliersTable').removeAttr('style'); // Remove DataTables inline styles
    }
    
    // Initialize DataTables with minimal configuration
    suppliersTable = $('#suppliersTable').DataTable({
        "paging": false,           // Disable DataTables pagination
        "searching": false,        // Disable DataTables search
        "info": false,            // Disable DataTables info
        "ordering": true,         // Enable sorting
        "retrieve": true,         // Allow re-initialization
        "destroy": true,          // Allow destroy
        "columns": [
            { "orderable": false }, // Checkbox
            null, // Code
            null, // Supplier
            null, // Email
            null, // Phone
            null, // Country
            null, // Status
            { "orderable": false }  // Actions
        ],
        "language": {
            "emptyTable": "" // Override default message
        }
    });
    
    // Re-initialize Bootstrap dropdowns
    $('.dropdown-toggle').dropdown();
}

// Update pagination controls
function updatePagination(pagination) {
    $('#showingFrom').text(pagination.from);
    $('#showingTo').text(pagination.to);
    $('#totalRecords').text(pagination.total);
    
    var html = '';
    var totalPages = pagination.total_pages;
    
    // Previous button
    if (currentPage > 1) {
        html += `
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${currentPage - 1})">
                    Previous
                </a>
            </li>
        `;
    } else {
        html += `
            <li class="page-item disabled">
                <span class="page-link">Previous</span>
            </li>
        `;
    }
    
    // Page numbers
    var startPage = Math.max(1, currentPage - 2);
    var endPage = Math.min(totalPages, startPage + 4);
    
    if (endPage - startPage < 4) {
        startPage = Math.max(1, endPage - 4);
    }
    
    for (var i = startPage; i <= endPage; i++) {
        if (i === currentPage) {
            html += `
                <li class="page-item active">
                    <span class="page-link">${i}</span>
                </li>
            `;
        } else {
            html += `
                <li class="page-item">
                    <a class="page-link" href="javascript:void(0);" onclick="changePage(${i})">
                        ${i}
                    </a>
                </li>
            `;
        }
    }
    
    // Next button
    if (currentPage < totalPages) {
        html += `
            <li class="page-item">
                <a class="page-link" href="javascript:void(0);" onclick="changePage(${currentPage + 1})">
                    Next
                </a>
            </li>
        `;
    } else {
        html += `
            <li class="page-item disabled">
                <span class="page-link">Next</span>
            </li>
        `;
    }
    
    $('#pagination').html(html);
}

// Change page function
function changePage(page) {
    currentPage = page;
    loadSuppliers();
    // Scroll to top of table
    $('.card-body').get(0)?.scrollIntoView({ behavior: 'smooth' });
}

// Export function (same as before)
function exportSuppliers(type) {
    var exportUrl = `api/suppliers/export_suppliers.php?type=${type}`;
    
    if (currentSearch) {
        exportUrl += `&search=${encodeURIComponent(currentSearch)}`;
    }
    
    if (currentStatus !== 'all') {
        exportUrl += `&status=${currentStatus}`;
    }
    
    window.location.href = exportUrl;
}

// Debounce function for search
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

// Export functionality
document.addEventListener('DOMContentLoaded', function() {
    // Export button click handler
    document.addEventListener('click', function(e) {
        if (e.target.closest('.export-btn')) {
            e.preventDefault();
            const exportType = e.target.closest('.export-btn').dataset.type;
            exportSuppliers(exportType);
        }
    });
});

function exportSuppliers(type) {
    // Get current search and filter values
    const searchTerm = document.getElementById('searchInput').value;
    const statusFilter = document.querySelector('.filter-status.active')?.dataset.status || 'all';
    
    // Build export URL
    let exportUrl = `api/suppliers/export_suppliers.php?type=${type}`;
    
    if (searchTerm) {
        exportUrl += `&search=${encodeURIComponent(searchTerm)}`;
    }
    
    if (statusFilter !== 'all') {
        exportUrl += `&status=${statusFilter}`;
    }
    
    // Trigger download
    window.location.href = exportUrl;
    
    // Optional: Show loading/notification
    showNotification('Exporting suppliers data...', 'info');
}

// Optional: Notification function
function showNotification(message, type = 'info') {
    // You can use your existing notification system or create a simple one
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 1050;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 3000);
}

// Update status filter to track active status
document.querySelectorAll('.filter-status').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-status').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
    });
});

// Fix modal backdrop issue
document.addEventListener('DOMContentLoaded', function() {
    // Listen for hidden modal event
    document.addEventListener('hidden.bs.modal', function(event) {
        // Remove all modal backdrops
        var backdrops = document.getElementsByClassName('modal-backdrop');
        while (backdrops.length > 0) {
            backdrops[0].parentNode.removeChild(backdrops[0]);
        }
        
        // Remove modal-open class from body
        document.body.classList.remove('modal-open');
        
        // Reset inline styles
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
    });
    
    // Also fix on modal show
    document.addEventListener('show.bs.modal', function(event) {
        // Remove any existing backdrops first
        var existingBackdrops = document.getElementsByClassName('modal-backdrop');
        while (existingBackdrops.length > 0) {
            existingBackdrops[0].parentNode.removeChild(existingBackdrops[0]);
        }
    });
});

// Delete Supplier Functionality
function setupDeleteSupplier() {
    document.addEventListener('click', function(e) {
        if (e.target.closest('.delete-supplier')) {
            e.preventDefault();
            const deleteBtn = e.target.closest('.delete-supplier');
            const supplierId = deleteBtn.dataset.id;
            const supplierName = deleteBtn.dataset.name;
            openDeleteModal(supplierId, supplierName);
        }
    });
}

// Open delete confirmation modal
function openDeleteModal(supplierId, supplierName) {
    document.getElementById('deleteSupplierId').value = supplierId;
    document.getElementById('deleteSupplierName').textContent = supplierName;
    
    // Clear previous messages and form
    document.getElementById('deletePassword').value = '';
    clearDeleteFormMessages();
    
    // Show the modal
    const deleteModal = new bootstrap.Modal(document.getElementById('delete-supplier-modal'));
    deleteModal.show();
}

// Setup delete form submission
function setupDeleteFormSubmit() {
    const deleteForm = document.getElementById('deleteSupplierForm');
    if (deleteForm) {
        deleteForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitDeleteForm();
        });
    }
}

// Submit delete form
async function submitDeleteForm() {
    const form = document.getElementById('deleteSupplierForm');
    const submitBtn = document.getElementById('deleteSubmitBtn');
    const formMessage = document.getElementById('deleteFormMessage');

    try {
        // Show loading state
        showDeleteSubmitLoading(true);
        clearDeleteFormMessages();

        // Validate form
        if (!validateDeleteForm()) {
            return;
        }

        const formData = new FormData(form);
        formData.append('action', 'delete_supplier');

        const response = await fetch('api/suppliers/supplier-delete.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showDeleteFormMessage('success', data.message || 'Supplier deleted successfully!');
            
            // Refresh the suppliers table
            if (window.suppliersTable) {
                window.suppliersTable.loadSuppliers();
            }
            
            // Close modal after 2 seconds
            setTimeout(() => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('delete-supplier-modal'));
                modal.hide();
                
                // Reset form
                form.reset();
                location.reload()
            }, 2000);
        } else {
            throw new Error(data.message || 'Failed to delete supplier');
        }

    } catch (error) {
        console.error('Error deleting supplier:', error);
        showDeleteFormMessage('error', error.message || 'An error occurred while deleting supplier.');
    } finally {
        showDeleteSubmitLoading(false);
    }
}

// Validate delete form
function validateDeleteForm() {
    const form = document.getElementById('deleteSupplierForm');
    const passwordField = document.getElementById('deletePassword');
    let isValid = true;

    clearDeleteFormMessages();

    if (!passwordField.value.trim()) {
        isValid = false;
        passwordField.classList.add('is-invalid');
        showDeleteFormMessage('error', 'Please enter your password to confirm deletion.');
    } else {
        passwordField.classList.remove('is-invalid');
    }

    return isValid;
}

// Show loading state for delete submit
function showDeleteSubmitLoading(show) {
    const submitBtn = document.getElementById('deleteSubmitBtn');
    if (submitBtn) {
        const btnText = submitBtn.querySelector('.btn-text');
        const spinner = submitBtn.querySelector('.spinner-border');
        
        if (show) {
            btnText.textContent = 'Deleting...';
            spinner.classList.remove('d-none');
            submitBtn.disabled = true;
        } else {
            btnText.textContent = 'Delete Supplier';
            spinner.classList.add('d-none');
            submitBtn.disabled = false;
        }
    }
}

// Show messages in delete form
function showDeleteFormMessage(type, message) {
    const formMessage = document.getElementById('deleteFormMessage');
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

    formMessage.innerHTML = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas ${icon} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
}

// Clear delete form messages
function clearDeleteFormMessages() {
    const formMessage = document.getElementById('deleteFormMessage');
    if (formMessage) {
        formMessage.innerHTML = '';
    }
    
    // Clear field validation styles
    const passwordField = document.getElementById('deletePassword');
    if (passwordField) {
        passwordField.classList.remove('is-invalid');
    }
}

// Real-time validation for delete form
function setupDeleteRealTimeValidation() {
    const passwordField = document.getElementById('deletePassword');
    if (passwordField) {
        passwordField.addEventListener('input', function() {
            if (this.classList.contains('is-invalid')) {
                this.classList.remove('is-invalid');
                clearDeleteFormMessages();
            }
        });
    }
}

// Initialize the table when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    new SuppliersTable();
});

// Refresh table after adding new supplier
function refreshSuppliersTable() {
    if (window.suppliersTable) {
        window.suppliersTable.loadSuppliers();
    }
}

// Edit Supplier Functionality
function setupEditSupplier() {
    // Edit supplier click handler
    document.addEventListener('click', function(e) {
        if (e.target.closest('.edit-supplier')) {
            e.preventDefault();
            const editBtn = e.target.closest('.edit-supplier');
            const supplierId = editBtn.dataset.id;
            openEditSupplierModal(supplierId);
        }
    });
}

// Open edit modal and load supplier data
async function openEditSupplierModal(supplierId) {
    try {
        // Show loading state
        showEditModalLoading(true);

        // Fetch supplier data
        const response = await fetch('api/suppliers/supplier-get.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'get_supplier',
                id: supplierId
            })
        });

        const data = await response.json();

        if (data.success) {
            populateEditForm(data.supplier);
            // Show the edit modal
            const editModal = new bootstrap.Modal(document.getElementById('edit-supplier'));
            editModal.show();
        } else {
            throw new Error(data.message || 'Failed to load supplier data');
        }

    } catch (error) {
        console.error('Error loading supplier:', error);
        alert('Failed to load supplier data: ' + error.message);
    } finally {
        showEditModalLoading(false);
    }
}

// Populate edit form with supplier data
function populateEditForm(supplier) {
    document.getElementById('editSupplierId').value = supplier.id;
    document.getElementById('editSupplierName').value = supplier.name || '';
    document.getElementById('editSupplierEmail').value = supplier.email || '';
    document.getElementById('editSupplierPhone').value = supplier.phone || '';
    document.getElementById('editSupplierAddress').value = supplier.address || '';
    document.getElementById('editSupplierCity').value = supplier.city || '';
    document.getElementById('editSupplierCountry').value = supplier.country || '';
    
    // Set status checkbox
    const statusCheckbox = document.getElementById('editSupplierStatus');
    if (statusCheckbox) {
        statusCheckbox.checked = supplier.status == 1;
    }
}

// Show/hide loading state in edit modal
function showEditModalLoading(show) {
    const submitBtn = document.getElementById('editSubmitBtn');
    if (submitBtn) {
        const btnText = submitBtn.querySelector('.btn-text');
        const spinner = submitBtn.querySelector('.spinner-border');
        
        if (show) {
            btnText.textContent = 'Loading...';
            spinner.classList.remove('d-none');
            submitBtn.disabled = true;
        } else {
            btnText.textContent = 'Update Supplier';
            spinner.classList.add('d-none');
            submitBtn.disabled = false;
        }
    }
}


document.addEventListener('DOMContentLoaded', function() {
    setupEditSupplier();
    setupEditFormSubmit();
    //setupRealTimeValidation();
    setupDeleteSupplier(); // Add this
    setupDeleteFormSubmit(); // Add this
    setupDeleteRealTimeValidation(); // Add this
});

// Edit form submission
function setupEditFormSubmit() {
    const editForm = document.getElementById('editSupplierForm');
    if (editForm) {
        editForm.addEventListener('submit', function(e) {
            e.preventDefault();
            submitEditForm();
        });
    }
}

// Submit edit form
async function submitEditForm() {
    const form = document.getElementById('editSupplierForm');
    const submitBtn = document.getElementById('editSubmitBtn');
    const formMessage = document.getElementById('editFormMessage');

    try {
        // Show loading state
        showEditSubmitLoading(true);
        clearEditFormMessages();

        // Validate form
        if (!validateEditForm()) {
            return;
        }

        const formData = new FormData(form);
        formData.append('action', 'update_supplier');

        const response = await fetch('api/suppliers/supplier-update.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showEditFormMessage('success', data.message || 'Supplier updated successfully!');
            
            // Refresh the suppliers table
            if (window.suppliersTable) {
                loadSuppliers();
            }
            
            // Close modal after 2 seconds
            setTimeout(() => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('edit-supplier'));
                modal.hide();
                location.reload()
            }, 2000);
        } else {
            throw new Error(data.message || 'Failed to update supplier');
        }

    } catch (error) {
        console.error('Error updating supplier:', error);
        showEditFormMessage('error', error.message || 'An error occurred while updating supplier.');
    } finally {
        showEditSubmitLoading(false);
    }
}

// Show loading state for edit submit
function showEditSubmitLoading(show) {
    const submitBtn = document.getElementById('editSubmitBtn');
    if (submitBtn) {
        const btnText = submitBtn.querySelector('.btn-text');
        const spinner = submitBtn.querySelector('.spinner-border');
        
        if (show) {
            btnText.textContent = 'Updating...';
            spinner.classList.remove('d-none');
            submitBtn.disabled = true;
        } else {
            btnText.textContent = 'Update Supplier';
            spinner.classList.add('d-none');
            submitBtn.disabled = false;
        }
    }
}

// Email validation function
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

// Phone validation function
function isValidPhone(phone) {
    // Remove spaces, dashes, and parentheses for validation
    const cleanPhone = phone.replace(/[\s\-\(\)]/g, '');
    // Basic international phone validation
    const phoneRegex = /^[\+]?[0-9]{8,15}$/;
    return phoneRegex.test(cleanPhone);
}

// Validate edit form
function validateEditForm() {
    const form = document.getElementById('editSupplierForm');
    const requiredFields = form.querySelectorAll('[required]');
    let isValid = true;

    clearEditFormMessages();

    // Validate required fields
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            isValid = false;
            field.classList.add('is-invalid');
            
            // Add invalid feedback if it doesn't exist
            if (!field.nextElementSibling || !field.nextElementSibling.classList.contains('invalid-feedback')) {
                const invalidFeedback = document.createElement('div');
                invalidFeedback.className = 'invalid-feedback';
                invalidFeedback.textContent = 'This field is required';
                field.parentNode.appendChild(invalidFeedback);
            }
        } else {
            field.classList.remove('is-invalid');
            // Remove invalid feedback if it exists
            const invalidFeedback = field.nextElementSibling;
            if (invalidFeedback && invalidFeedback.classList.contains('invalid-feedback')) {
                invalidFeedback.remove();
            }
        }
    });

    // Email validation
    const emailField = document.getElementById('editSupplierEmail');
    if (emailField.value) {
        if (!isValidEmail(emailField.value)) {
            isValid = false;
            emailField.classList.add('is-invalid');
            
            // Add email-specific invalid feedback
            if (!emailField.nextElementSibling || !emailField.nextElementSibling.classList.contains('invalid-feedback')) {
                const invalidFeedback = document.createElement('div');
                invalidFeedback.className = 'invalid-feedback';
                invalidFeedback.textContent = 'Please enter a valid email address';
                emailField.parentNode.appendChild(invalidFeedback);
            }
            showEditFormMessage('error', 'Please enter a valid email address.');
        } else {
            emailField.classList.remove('is-invalid');
            const invalidFeedback = emailField.nextElementSibling;
            if (invalidFeedback && invalidFeedback.classList.contains('invalid-feedback')) {
                invalidFeedback.remove();
            }
        }
    }

    // Phone validation (optional enhancement)
    const phoneField = document.getElementById('editSupplierPhone');
    if (phoneField.value && !isValidPhone(phoneField.value)) {
        isValid = false;
        phoneField.classList.add('is-invalid');
        
        if (!phoneField.nextElementSibling || !phoneField.nextElementSibling.classList.contains('invalid-feedback')) {
            const invalidFeedback = document.createElement('div');
            invalidFeedback.className = 'invalid-feedback';
            invalidFeedback.textContent = 'Please enter a valid phone number';
            phoneField.parentNode.appendChild(invalidFeedback);
        }
        showEditFormMessage('error', 'Please enter a valid phone number.');
    } else if (phoneField.value) {
        phoneField.classList.remove('is-invalid');
        const invalidFeedback = phoneField.nextElementSibling;
        if (invalidFeedback && invalidFeedback.classList.contains('invalid-feedback')) {
            invalidFeedback.remove();
        }
    }

    if (!isValid) {
        showEditFormMessage('error', 'Please fill in all required fields correctly.');
    }

    return isValid;
}

// Show messages in edit form
function showEditFormMessage(type, message) {
    const formMessage = document.getElementById('editFormMessage');
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';

    formMessage.innerHTML = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas ${icon} me-2"></i>
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;
}

// Clear edit form messages
function clearEditFormMessages() {
    const formMessage = document.getElementById('editFormMessage');
    if (formMessage) {
        formMessage.innerHTML = '';
    }
    
    // Clear field validation styles
    const form = document.getElementById('editSupplierForm');
    if (form) {
        const invalidFields = form.querySelectorAll('.is-invalid');
        invalidFields.forEach(field => {
            field.classList.remove('is-invalid');
        });
    }
}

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