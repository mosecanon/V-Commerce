$(document).ready(function() {
    // Load countries when modal is shown
    $('#add-customer').on('show.bs.modal', function() {
        loadCountries();
    });

    // Function to load countries
    function loadCountries() {
        $('#countrySelect').html('<option value="">Loading countries...</option>');
        
        $.ajax({
            url: 'inc/load_countries.php',
            type: 'GET',
            success: function(response) {
				console.log(response)
                // Directly use the HTML response which contains option tags
                $('#countrySelect').html('<option value="">Select Country</option>' + response);
            },
            error: function(xhr, status, error) {
                $('#countrySelect').html('<option value="">Error loading countries</option>');
                console.error('Error loading countries:', error);
                
                // Fallback to essential countries if AJAX fails
                const fallbackCountries = [
                    'Kenya', 'Burkina Faso', 'South Africa', 'Nigeria',
                    'Uganda', 'Congo', 'Niger', 'Mali', 'Benin', 'Ghana',
                    'Tanzania', 'Egypt', 'Ethiopia', '', 'Nigeria', 'South Africa'
                ];
                
                let options = '<option value="">Select Country</option>';
                fallbackCountries.forEach(function(country) {
                    options += `<option value="${country}">${country}</option>`;
                });
                $('#countrySelect').html(options);
            }
        });
    }

    // Form submission handler
    $('#addCustomerForm').on('submit', function(e) {
		e.preventDefault();
		// Basic form validation
		const country = $('#countrySelect').val();
		
		if (!country) {
			$('#formMessage').html(`
				<div class="alert alert-danger alert-dismissible fade show" role="alert">
					<strong>Error!</strong> Please select a country
					<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
				</div>
			`);
			return;
		}
		
		// Get form data and log it
		const formData = new FormData(this);
		formData.append('customer_type', 'individual');
		
		for (let [key, value] of formData.entries()) {
		}
		
		// Show loading state
		$('#submitBtn').prop('disabled', true);
		$('#spinner').removeClass('d-none');
		$('.btn-text').text('Adding Customer...');
		
		// Clear previous messages
		$('#formMessage').html('');
		
		$.ajax({
			url: 'api/customers/add_customer.php',
			type: 'POST',
			data: formData,
			processData: false,
			contentType: false,
			success: function(response) {
				// response is already a JavaScript object, no need to parse
				if (response.success) {
					$('#formMessage').html(`
						<div class="alert alert-success alert-dismissible fade show" role="alert">
							<strong>Success!</strong> ${response.message}
							<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
						</div>
					`);
					
					$('#addCustomerForm')[0].reset();
					
					setTimeout(() => {
						$('#addCustomerModal').modal('hide');
						if (typeof refreshCustomerList === 'function') {
							refreshCustomerList();
						} else {
						}
					}, 2000);
					
				} else {
					$('#formMessage').html(`
						<div class="alert alert-danger alert-dismissible fade show" role="alert">
							<strong>Error!</strong> ${response.message}
							<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
						</div>
					`);
				}
			},
			error: function(xhr, status, error) {
				$('#formMessage').html(`
					<div class="alert alert-danger alert-dismissible fade show" role="alert">
						<strong>Error!</strong> Unable to process request: ${error}
						<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
					</div>
				`);
			},
			complete: function() {
				$('#submitBtn').prop('disabled', false);
				$('#spinner').addClass('d-none');
				$('.btn-text').text('Add Customer');
			}
		});
	});

	// Additional debugging for modal events
	$('#addCustomerModal').on('show.bs.modal', function() {
	});

	$('#addCustomerModal').on('hidden.bs.modal', function() {
		$('#formMessage').html('');
	});

	// Debug form reset
	$('#addCustomerModal').on('hidden.bs.modal', function() {
	});

	// Debug country loading
	function loadCountries() {
		$('#countrySelect').html('<option value="">Loading countries...</option>');
		
		$.ajax({
			url: 'inc/load_countries.php',
			type: 'GET',
			success: function(response) {
				$('#countrySelect').html('<option value="">Select Country</option>' + response);
			},
			error: function(xhr, status, error) {
				$('#countrySelect').html('<option value="">Error loading countries</option>');
			}
		});
	}
    
    // Reset form when modal is closed
    $('#addCustomerModal').on('hidden.bs.modal', function() {
        $('#addCustomerForm')[0].reset();
        $('#formMessage').html('');
        // Keep countries loaded for next time modal opens
    });
});

$(document).ready(function() {
    let currentPage = 1;
    let currentSearch = '';
    let currentStatus = 'all';
    let currentCountry = '';
    let pageSize = 20;
    let isLoading = false;
    let debounceTimer;
    let selectedCustomers = new Set();

    // Initialize filters object
    let filters = {
        search: '',
        status: 'all',
        country: ''
    };

    // Load customers on page load
    $(document).ready(function() {
        loadCustomers();
        setupEventListeners();
    });

    // Setup all event listeners
    function setupEventListeners() {
        // Search with debounce for performance
        $('#searchInput').on('input', function() {
            clearTimeout(debounceTimer);
            const searchTerm = $(this).val();
            
            debounceTimer = setTimeout(() => {
                filters.search = searchTerm;
                currentPage = 1;
                loadCustomers();
                
                // Show/hide clear search button
                $('#clearSearchBtn').toggleClass('d-none', !searchTerm);
                
                // Update active filters display
                updateActiveFiltersDisplay();
            }, 300);
        });

        // Clear search button
        $('#clearSearchBtn').on('click', function() {
            $('#searchInput').val('');
            filters.search = '';
            currentPage = 1;
            loadCustomers();
            $(this).addClass('d-none');
            updateActiveFiltersDisplay();
        });

        // Status filter
        $('.status-filter').on('click', function() {
            const status = $(this).data('status');
            filters.status = status;
            currentPage = 1;
            loadCustomers();
            
            // Update dropdown text
            $('#statusFilterBtn').html(`
                <i class="ti ti-filter me-1"></i>
                ${$(this).text().trim()}
            `);
            
            // Update badge
            updateFilterBadge('statusFilterBadge', status !== 'all' ? 1 : 0);
            updateActiveFiltersDisplay();
        });

        // Page size change
        $('#pageSize').on('change', function() {
            pageSize = $(this).val();
            currentPage = 1;
            loadCustomers();
        });

        // Clear all filters
        $('#clearAllFilters').on('click', function() {
            clearAllFilters();
        });

        // Export functionality
        $(document).on('click', '.export-option', function(e) {
            e.preventDefault();
            const format = $(this).data('format');
            exportCustomers(format);
            
            // Close dropdown
            const dropdown = bootstrap.Dropdown.getInstance(document.getElementById('exportBtn'));
            if (dropdown) dropdown.hide();
        });

        // Bulk selection
        $('#select-all').on('change', function() {
            const isChecked = $(this).is(':checked');
            $('.customer-checkbox').prop('checked', isChecked);
            
            if (isChecked) {
                $('.customer-checkbox').each(function() {
                    const id = $(this).val();
                    if (id) selectedCustomers.add(id);
                });
            } else {
                selectedCustomers.clear();
            }
            
            updateBulkActions();
        });

        // Individual checkbox selection
        $(document).on('change', '.customer-checkbox', function() {
            const id = $(this).val();
            
            if ($(this).is(':checked')) {
                selectedCustomers.add(id);
            } else {
                selectedCustomers.delete(id);
            }
            
            updateBulkActions();
            updateSelectAllCheckbox();
        });

        // Bulk actions
        $('#bulkActivateBtn').on('click', function() {
            bulkUpdateStatus('active');
        });

        $('#bulkDeactivateBtn').on('click', function() {
            bulkUpdateStatus('inactive');
        });

        $('#bulkDeleteBtn').on('click', function() {
            bulkDeleteCustomers();
        });

        $('#clearSelectionBtn').on('click', function() {
            clearSelection();
        });
    }

    // Load customers function
    function loadCustomers() {
        if (isLoading) return;
        
        isLoading = true;
        $('#customersTableBody').html(`
            <tr>
                <td colspan="9" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2 text-muted">Loading customers...</p>
                </td>
            </tr>
        `);

        $.ajax({
            url: 'api/customers/load_customers.php',
            type: 'GET',
            data: {
                page: currentPage,
                search: filters.search,
                status: filters.status,
                country: filters.country,
                limit: pageSize
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    renderCustomers(response.data.customers);
                    renderPagination(response.data.pagination);
                    updatePaginationInfo(response.data.pagination);
                } else {
                    showError(response.message || 'Error loading customers');
                }
            },
            error: function(xhr, status, error) {
                showError('Network error while loading customers');
                console.error('Error loading customers:', error);
            },
            complete: function() {
                isLoading = false;
                feather.replace(); // Refresh icons
            }
        });
    }

    // Render customers table
    function renderCustomers(customers) {
        const tbody = $('#customersTableBody');
        
        if (!customers || customers.length === 0) {
            tbody.html(`
                <tr>
                    <td colspan="9" class="text-center py-5">
                        <div class="empty-state">
                            <i class="ti ti-users-off fs-1 text-muted mb-3"></i>
                            <h5>No Customers Found</h5>
                            <p class="text-muted">Try adjusting your search or filters</p>
                            <button class="btn btn-primary btn-sm" onclick="clearAllFilters()">
                                <i class="ti ti-filter-off me-2"></i>
                                Clear All Filters
                            </button>
                        </div>
                    </td>
                </tr>
            `);
            return;
        }

        let html = '';
        customers.forEach(function(customer) {
            const statusClass = customer.status === 'active' ? 'bg-success' : 'bg-secondary';
            const statusText = customer.status === 'active' ? 'Active' : 'Inactive';
            const isSelected = selectedCustomers.has(customer.id.toString());

            html += `
                <tr>
                    <td>
                        <label class="checkboxs">
                            <input type="checkbox" 
                                class="customer-checkbox" 
                                value="${customer.id}"
                                ${isSelected ? 'checked' : ''}>
                            <span class="checkmarks"></span>
                        </label>
                    </td>    
                    <td>
                        <span class="fw-medium text-primary">${escapeHtml(customer.customer_code || 'N/A')}</span>
                    </td>                                        
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0 me-2">
                                ${getCustomerAvatar(customer)}
                            </div>
                            <div class="flex-grow-1">
                                <a href="javascript:void(0);" 
                                class="view-customer text-dark fw-medium" 
                                data-id="${customer.id}">
                                    ${escapeHtml(customer.first_name)} ${escapeHtml(customer.last_name)}
                                </a>
                                <div class="small text-muted">
                                    Created: ${customer.created_at ? formatDate(customer.created_at) : 'N/A'}
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        ${customer.email ? `
                            <a href="mailto:${escapeHtml(customer.email)}" class="text-primary">
                                ${escapeHtml(customer.email)}
                            </a>
                        ` : '<span class="text-muted">-</span>'}
                    </td>
                    <td>
                        ${customer.phone ? `
                            <a href="tel:${escapeHtml(customer.phone)}" class="text-dark">
                                ${escapeHtml(customer.phone)}
                            </a>
                        ` : '<span class="text-muted">-</span>'}
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">
                            ${escapeHtml(customer.country || 'N/A')}
                        </span>
                    </td>
                    <td>
                        ${(() => {
                            const owing = parseFloat(customer.total_owing || 0);
                            if (owing > 0.001) {
                                return `<span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-bold fs-12 px-2 py-1" title="Unpaid Invoices: ${customer.unpaid_invoices_count || 0}">
                                    <i class="ti ti-alert-circle me-1"></i>Owes KSh ${owing.toLocaleString(undefined, {minimumFractionDigits: 2})}
                                </span>`;
                            } else {
                                return `<span class="badge bg-success-subtle text-success border border-success-subtle fw-medium fs-12 px-2 py-1">
                                    <i class="ti ti-check me-1"></i>All Settled
                                </span>`;
                            }
                        })()}
                    </td>
                    <td>
                        <span class="badge ${statusClass}">
                            ${statusText}
                        </span>
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm" role="group">
                            <button class="btn btn-outline-primary" onclick="openCustomerStatement(${customer.id})" title="Statement of Account">
                                <i class="ti ti-file-text"></i>
                            </button>
                            <button class="btn btn-outline-warning" onclick="openCustomerReminder(${customer.id}, '${escapeHtml(customer.first_name + ' ' + (customer.last_name || ''))}', '${escapeHtml(customer.phone || '')}', '${escapeHtml(customer.email || '')}', ${parseFloat(customer.total_owing || 0)})" title="Send Payment Reminder">
                                <i class="ti ti-bell-ringing"></i>
                            </button>
                            <button class="btn btn-outline-info" onclick="viewCustomer(${customer.id})" title="View Details">
                                <i class="ti ti-eye"></i>
                            </button>
                            <button class="btn btn-outline-secondary" onclick="editCustomer(${customer.id})" title="Edit">
                                <i class="ti ti-edit"></i>
                            </button>
                            <button class="btn btn-outline-danger" onclick="deleteCustomer(${customer.id})" title="Delete">
                                <i class="ti ti-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        });

        tbody.html(html);
    }

    // Helper function for customer avatar
    function getCustomerAvatar(customer) {
        if (customer.profile_image) {
            return `<img src="assets/img/users/${escapeHtml(customer.profile_image)}" 
                        class="rounded-circle" 
                        width="36" 
                        height="36" 
                        alt="${escapeHtml(customer.first_name)}">`;
        } else {
            const initials = (customer.first_name?.charAt(0) || '') + (customer.last_name?.charAt(0) || '');
            return `<div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" 
                        style="width: 36px; height: 36px; font-size: 14px;">
                        ${initials || '?'}
                    </div>`;
        }
    }

    // Update pagination info
    function updatePaginationInfo(pagination) {
        const { total, from, to } = pagination;
        $('#paginationInfo').html(`
            Showing <strong>${from}</strong> to <strong>${to}</strong> of <strong>${total}</strong> customers
        `);
    }

    // Render pagination (optimized)
    function renderPagination(pagination) {
        const { totalPages, currentPage } = pagination;
        const container = $('#paginationContainer');
        
        if (totalPages <= 1) {
            container.html('');
            return;
        }

        let html = '';
        
        // Previous button
        html += `
            <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                <a class="page-link pagination-page" href="javascript:void(0);" data-page="${currentPage - 1}">
                    <i class="ti ti-chevron-left"></i>
                </a>
            </li>
        `;

        // Page numbers (show max 5 pages)
        const startPage = Math.max(1, currentPage - 2);
        const endPage = Math.min(totalPages, startPage + 4);

        for (let i = startPage; i <= endPage; i++) {
            html += `
                <li class="page-item ${i === currentPage ? 'active' : ''}">
                    <a class="page-link pagination-page" href="javascript:void(0);" data-page="${i}">${i}</a>
                </li>
            `;
        }

        // Next button
        html += `
            <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                <a class="page-link pagination-page" href="javascript:void(0);" data-page="${currentPage + 1}">
                    <i class="ti ti-chevron-right"></i>
                </a>
            </li>
        `;

        container.html(html);

        // Add pagination event listeners
        $('.pagination-page').on('click', function() {
            const page = $(this).data('page');
            if (page >= 1 && page <= totalPages) {
                currentPage = page;
                loadCustomers();
                // Scroll to top of table
                $('.card-body').animate({ scrollTop: 0 }, 300);
            }
        });
    }

    // Export customers function
    function exportCustomers(format) {
        // Get current filter values
        const params = new URLSearchParams({
            export: format,
            search: $('#searchInput').val(),
            status: currentStatus !== 'all' ? currentStatus : '',
            // Add other filters as needed
            all: 'true' // Export all matching records
        });
        
        console.log(format)
        // Show loading message
        showToast(`Preparing ${format.toUpperCase()} export...`, 'info');
        
        // Trigger download
        const link = document.createElement('a');
        link.href = `api/customers/export_customers.php?${params.toString()}`;
        link.download = `customers_${new Date().toISOString().split('T')[0]}.${format}`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // Update filter badge
    function updateFilterBadge(badgeId, count) {
        const $badge = $('#' + badgeId);
        if (count > 0) {
            $badge.removeClass('d-none');
        } else {
            $badge.addClass('d-none');
        }
    }

    // Update active filters display
    function updateActiveFiltersDisplay() {
        const activeFilters = [];
        
        if (filters.search) {
            activeFilters.push(`
                <span class="badge bg-info me-2 mb-1">
                    <i class="ti ti-search me-1"></i>Search: "${escapeHtml(filters.search)}"
                </span>
            `);
        }
        
        if (filters.status !== 'all') {
            const statusText = filters.status === 'active' ? 'Active' : 'Inactive';
            const statusColor = filters.status === 'active' ? 'success' : 'secondary';
            activeFilters.push(`
                <span class="badge bg-${statusColor} me-2 mb-1">
                    <i class="ti ti-circle-check me-1"></i>Status: ${statusText}
                </span>
            `);
        }
        
        if (filters.country) {
            activeFilters.push(`
                <span class="badge bg-primary me-2 mb-1">
                    <i class="ti ti-world me-1"></i>Country: ${escapeHtml(filters.country)}
                </span>
            `);
        }

        if (activeFilters.length > 0) {
            $('#filterTags').html(activeFilters.join(''));
            $('#activeFilters').removeClass('d-none');
        } else {
            $('#activeFilters').addClass('d-none');
        }
    }

    // Clear all filters
    function clearAllFilters() {
        filters = {
            search: '',
            status: 'all',
            country: ''
        };
        
        $('#searchInput').val('');
        $('#clearSearchBtn').addClass('d-none');
        $('#statusFilterBtn').html('<i class="ti ti-filter me-1"></i> Status');
        
        updateFilterBadge('statusFilterBadge', 0);
        updateActiveFiltersDisplay();
        
        currentPage = 1;
        pageSize = 20;
        $('#pageSize').val('20');
        
        loadCustomers();
    }

    // Bulk actions management
    function updateBulkActions() {
        const count = selectedCustomers.size;
        
        if (count > 0) {
            $('#selectedCount').text(`${count} ${count === 1 ? 'customer' : 'customers'} selected`);
            $('#bulkActions').removeClass('d-none');
        } else {
            $('#bulkActions').addClass('d-none');
        }
    }

    function updateSelectAllCheckbox() {
        const totalCheckboxes = $('.customer-checkbox').length;
        const checkedCheckboxes = $('.customer-checkbox:checked').length;
        
        $('#select-all').prop('checked', checkedCheckboxes > 0 && checkedCheckboxes === totalCheckboxes);
        $('#select-all').prop('indeterminate', checkedCheckboxes > 0 && checkedCheckboxes < totalCheckboxes);
    }

    function clearSelection() {
        selectedCustomers.clear();
        $('.customer-checkbox').prop('checked', false);
        $('#select-all').prop('checked', false);
        $('#select-all').prop('indeterminate', false);
        updateBulkActions();
    }

    // Bulk update status
    async function bulkUpdateStatus(status) {
        if (selectedCustomers.size === 0) return;
        
        const ids = Array.from(selectedCustomers);
        const action = status === 'active' ? 'activate' : 'deactivate';
        
        if (!confirm(`Are you sure you want to ${action} ${ids.length} customer(s)?`)) {
            return;
        }
        
        try {
            showLoading();
            
            const response = await fetch('api/customers/bulk_update_status.php', {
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
                showToast(`Successfully ${action}d ${ids.length} customer(s)`, 'success');
                clearSelection();
                loadCustomers();
            } else {
                showToast(result.message || `Failed to ${action} customers`, 'error');
            }
        } catch (error) {
            showToast('Network error', 'error');
        } finally {
            hideLoading();
        }
    }

    // Bulk delete customers
    async function bulkDeleteCustomers() {
        if (selectedCustomers.size === 0) return;
        
        const ids = Array.from(selectedCustomers);
        
        if (!confirm(`Are you sure you want to delete ${ids.length} customer(s)? This action cannot be undone.`)) {
            return;
        }
        
        try {
            showLoading();
            
            const response = await fetch('api/customers/bulk_delete.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    ids: ids
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                showToast(`Successfully deleted ${ids.length} customer(s)`, 'success');
                clearSelection();
                loadCustomers();
            } else {
                showToast(result.message || 'Failed to delete customers', 'error');
            }
        } catch (error) {
            showToast('Network error', 'error');
        } finally {
            hideLoading();
        }
    }

    // Helper functions
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'short',
            day: 'numeric'
        });
    }

    function showError(message) {
        $('#customersTableBody').html(`
            <tr>
                <td colspan="9" class="text-center py-5">
                    <div class="empty-state">
                        <i class="ti ti-alert-circle fs-1 text-danger mb-3"></i>
                        <h5>Error Loading Data</h5>
                        <p class="text-muted">${escapeHtml(message)}</p>
                        <button class="btn btn-primary" onclick="loadCustomers()">
                            <i class="ti ti-refresh me-2"></i>
                            Try Again
                        </button>
                    </div>
                </td>
            </tr>
        `);
        $('#paginationContainer').html('');
    }

    function showToast(message, type = 'info') {
        // Remove existing toasts
        $('.toast').remove();
        
        const toastHtml = `
            <div class="toast align-items-center text-bg-${type} border-0 position-fixed bottom-0 end-0 m-3" 
                role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="ti ti-${type === 'success' ? 'check' : type === 'error' ? 'x' : 'info-circle'} me-2"></i>
                        ${escapeHtml(message)}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;
        
        $('body').append(toastHtml);
        
        const toastElement = $('.toast');
        const toast = new bootstrap.Toast(toastElement[0], {
            delay: 3000
        });
        toast.show();
    }



    // Update pagination info
    function updatePaginationInfo(pagination) {
        const { total, from, to } = pagination;
        $('#paginationInfo').html(`
            Showing ${from} to ${to} of ${total} entries
        `);
    }

    // Customer actions (exposed globally)
    window.viewCustomer = function(customerId) {
        showLoading();
        $.ajax({
            url: 'api/customers/get_customer.php',
            type: 'GET',
            data: { id: customerId },
            dataType: 'json',
            success: function(res) {
                hideLoading();
                if (res.success && res.data) {
                    const c = res.data;
                    const name = (c.first_name ? c.first_name + ' ' + (c.last_name || '') : c.name) || 'Valued Customer';
                    $('#vc_name').text(name);
                    $('#vc_code').text(c.customer_code || 'N/A');
                    $('#vc_email').text(c.email || 'None provided');
                    $('#vc_phone').text(c.phone || 'None provided');
                    $('#vc_country').text(c.country || 'N/A');
                    $('#vc_city').text(c.city || 'N/A');
                    $('#vc_address').text(c.address_line1 || c.address || 'None provided');
                    $('#vc_status').html(c.status === 'active' ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Inactive</span>');
                    $('#vc_balance').text('KSh ' + parseFloat(c.current_balance || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    $('#vc_spent').text('KSh ' + parseFloat(c.total_spent || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));
                    
                    const modal = new bootstrap.Modal(document.getElementById('viewCustomerModal'));
                    modal.show();
                } else {
                    showToast(res.message || 'Customer details not found', 'danger');
                }
            },
            error: function() {
                hideLoading();
                showToast('Failed to fetch customer details', 'danger');
            }
        });
    };
    
    window.editCustomer = function(customerId) {
        showLoading();
        $.ajax({
            url: 'api/customers/get_customer.php',
            type: 'GET',
            data: { id: customerId },
            dataType: 'json',
            success: function(res) {
                hideLoading();
                if (res.success && res.data) {
                    const c = res.data;
                    $('#editCustomerId').val(c.id);
                    $('#editFirstName').val(c.first_name || '');
                    $('#editLastName').val(c.last_name || '');
                    $('#editEmail').val(c.email || '');
                    $('#editPhone').val(c.phone || '');
                    $('#editAddress').val(c.address_line1 || c.address || '');
                    $('#editCity').val(c.city || '');
                    $('#editCountry').val(c.country || 'Kenya');
                    $('#editCustomerStatus').prop('checked', c.status === 'active');
                    
                    // Show modal
                    const modal = new bootstrap.Modal(document.getElementById('editCustomerModal'));
                    modal.show();
                } else {
                    showToast(res.message || 'Could not load customer', 'danger');
                }
            },
            error: function() {
                hideLoading();
                showToast('Network error loading customer for edit', 'danger');
            }
        });
    };

    window.deleteCustomer = function(customerId) {
        if (!confirm('Are you sure you want to delete this customer? This action will archive their record.')) {
            return;
        }
        
        showLoading();
        $.ajax({
            url: 'api/customers/delete_customer.php',
            type: 'POST',
            data: { id: customerId },
            dataType: 'json',
            success: function(response) {
                hideLoading();
                if (response.success) {
                    showToast('Customer deleted successfully', 'success');
                    loadCustomers();
                } else {
                    showToast(response.message || 'Failed to delete customer', 'danger');
                }
            },
            error: function() {
                hideLoading();
                showToast('Failed to delete customer due to server error', 'danger');
            }
        });
    };

    // Edit form submission
    $(document).on('submit', '#editCustomerForm', function(e) {
        e.preventDefault();
        $('#editSubmitBtn').prop('disabled', true);
        $('#editSpinner').removeClass('d-none');
        
        $.ajax({
            url: 'api/customers/update_customer.php',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                $('#editSubmitBtn').prop('disabled', false);
                $('#editSpinner').addClass('d-none');
                if (res.success) {
                    bootstrap.Modal.getInstance(document.getElementById('editCustomerModal')).hide();
                    showToast(res.message || 'Customer updated successfully', 'success');
                    loadCustomers();
                } else {
                    $('#editFormMessage').html('<div class="alert alert-danger py-2">' + (res.message || 'Update failed') + '</div>');
                }
            },
            error: function() {
                $('#editSubmitBtn').prop('disabled', false);
                $('#editSpinner').addClass('d-none');
                $('#editFormMessage').html('<div class="alert alert-danger py-2">Network error while updating customer</div>');
            }
        });
    });

    // Password verification form submission
    $('#passwordVerifyForm').on('submit', function(e) {
        e.preventDefault();
        
        const password = $('#verifyPassword').val();
        const customerId = $('#customerToDelete').val();
        
        if (!password) {
            $('#passwordVerifyMessage').html(`
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> Please enter your password
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            return;
        }
        
        // Show loading state
        $('#confirmDeleteBtn').prop('disabled', true);
        $('#deleteSpinner').removeClass('d-none');
        $('.btn-text').text('Deleting...');
        
        // Clear previous messages
        $('#passwordVerifyMessage').html('');
        
        // Send delete request with password
        $.ajax({
            url: 'api/customers/delete_customer.php',
            type: 'POST',
            data: {
                id: customerId,
                password: password
            },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    $('#passwordVerifyMessage').html(`
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Success!</strong> ${response.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `);
                    
                    setTimeout(() => {
                        $('#passwordVerifyModal').modal('hide');
                        loadCustomers(); // Reload the customer list
                        showNotification('success', `Customer "${response.customer_name}" has been deleted successfully.`);
                    }, 1500);
                    
                } else {
                    $('#passwordVerifyMessage').html(`
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> ${response.message}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    `);
                    
                    // Clear password field on error
                    $('#verifyPassword').val('');
                }
            },
            error: function(xhr, status, error) {
                $('#passwordVerifyMessage').html(`
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> Failed to delete customer. Please try again.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `);
                console.error('Delete customer error:', error);
            },
            complete: function() {
                $('#confirmDeleteBtn').prop('disabled', false);
                $('#deleteSpinner').addClass('d-none');
                $('.btn-text').text('Delete Customer');
            }
        });
    });

    // Reset form when modal is closed
    $('#passwordVerifyModal').on('hidden.bs.modal', function() {
        $('#passwordVerifyForm')[0].reset();
        $('#passwordVerifyMessage').html('');
        currentCustomerToDelete = null;
    });

    // Notification function
    function showNotification(type, message) {
        const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
        const icon = type === 'success' ? 'ti ti-check' : 'ti ti-alert-circle';
        
        const notification = $(`
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;" role="alert">
                <i class="${icon} me-2"></i>
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        
        $('body').append(notification);
        
        setTimeout(() => {
            notification.alert('close');
        }, 5000);
    }

    // Refresh customer list after adding new customer
    window.refreshCustomerList = function() {
        currentPage = 1;
        loadCustomers();
    };
});


// event delegation for dynamically created elements
$(document).on('click', '.edit-customer', function(e) {
    e.preventDefault(); 
    
    const customerId = $(this).data('id');
    console.log('Loading customer data for edit:', customerId);
    
    // Show loading state
    $('#editCustomerModal').modal('show');
    $('#editFormMessage').html(`
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <strong>Loading...</strong> Please wait while we load customer data.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `);
    
    // Disable form initially
    $('#editCustomerForm :input').prop('disabled', true);
    
    // Load customer data
    $.ajax({
        url: 'api/customers/get_customer.php',
        type: 'GET',
        data: { id: customerId },
        dataType: 'json',
        success: function(response) {
            console.log('API Response:', response);
            if (response.success) {
                populateEditForm(response.data);
                $('#editFormMessage').html('');
            } else {
                $('#editFormMessage').html(`
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> ${response.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `);
            }
        },
        error: function(xhr, status, error) {
            $('#editFormMessage').html(`
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> Failed to load customer data: ${error}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            console.error('Error loading customer:', error);
            console.error('XHR status:', status);
            console.error('Response text:', xhr.responseText);
        },
        complete: function() {
            $('#editCustomerForm :input').prop('disabled', false);
        }
    });
});

// Populate edit form with customer data
function populateEditForm(customer) {
    console.log('Populating form with customer data:', customer);
    
    $('#editCustomerId').val(customer.id);
    $('#editFirstName').val(customer.first_name || '');
    $('#editLastName').val(customer.last_name || '');
    $('#editEmail').val(customer.email || '');
    $('#editPhone').val(customer.phone || '');
    $('#editAddress').val(customer.address_line1 || '');
    $('#editCity').val(customer.city || '');
    
    // Set status checkbox
    const isActive = customer.status === 'active';
    $('#editCustomerStatus').prop('checked', isActive);
    if (isActive) {
        $('#editCustomerStatus').val('active');
    }
    
    // Load countries and set selected country
    loadEditCountries(customer.country || '');
}

// Load countries for edit form
function loadEditCountries(selectedCountry = '') {
    $('#editCountry').html('<option value="">Loading countries...</option>');
    
    $.ajax({
        url: 'inc/load_countries.php',
        type: 'GET',
        success: function(response) {
            $('#editCountry').html('<option value="">Select Country</option>' + response);
            
            // Set selected country after loading
            if (selectedCountry) {
                $('#editCountry').val(selectedCountry);
            }
        },
        error: function(xhr, status, error) {
            $('#editCountry').html('<option value="">Error loading countries</option>');
            console.error('Error loading countries for edit:', error);
        }
    });
}

// Edit form submission
$('#editCustomerForm').on('submit', function(e) {
    e.preventDefault();
    
    console.log('Edit form submission started...');
    
    // Basic validation
    const country = $('#editCountry').val();
    if (!country) {
        $('#editFormMessage').html(`
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Error!</strong> Please select a country
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `);
        return;
    }
    
    // Get form data
    const formData = new FormData(this);
    
    // Show loading state
    $('#editSubmitBtn').prop('disabled', true);
    $('#editSpinner').removeClass('d-none');
    $('.btn-text').text('Updating Customer...');
    
    // Clear previous messages
    $('#editFormMessage').html('');
    
    // AJAX request to update customer
    $.ajax({
        url: 'api/customers/update_customer.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: function(response) {
            console.log('Edit response:', response);
            
            // response is already an object (no JSON.parse needed)
            if (response.success) {
                $('#editFormMessage').html(`
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Success!</strong> ${response.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `);
                
                setTimeout(() => {
                    $('#editCustomerModal').modal('hide');
                    // Refresh customer list
                    if (typeof refreshCustomerList === 'function') {
                        refreshCustomerList();
                    }
                }, 1500);
                
            } else {
                $('#editFormMessage').html(`
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> ${response.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                `);
            }
        },
        error: function(xhr, status, error) {
            $('#editFormMessage').html(`
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Error!</strong> Unable to update customer: ${error}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `);
            console.error('Edit customer error:', error);
        },
        complete: function() {
            $('#editSubmitBtn').prop('disabled', false);
            $('#editSpinner').addClass('d-none');
            $('.btn-text').text('Update Customer');
        }
    });
});

// Reset edit form when modal is closed
$('#editCustomerModal').on('hidden.bs.modal', function() {
    $('#editCustomerForm')[0].reset();
    $('#editFormMessage').html('');
    $('#editCountry').html('<option value="">Select Country</option>');
});

// Status toggle handler for edit form
$('#editCustomerStatus').on('change', function() {
    $(this).val($(this).is(':checked') ? 'active' : 'inactive');
});


// ======================================================================
// INDUSTRIAL CUSTOMER STATEMENT OF ACCOUNT & PAYMENT REMINDER SYSTEM
// ======================================================================
let currentStatementCustomerId = null;
let currentReminderCust = {};

window.openCustomerStatement = function(customerId) {
    currentStatementCustomerId = customerId;
    $('#stmStartDate').val('');
    $('#stmEndDate').val('');
    loadStatementData(customerId);
    new bootstrap.Modal(document.getElementById('customerStatementModal')).show();
};

window.reloadStatementData = function() {
    if (!currentStatementCustomerId) return;
    const start = $('#stmStartDate').val();
    const end = $('#stmEndDate').val();
    loadStatementData(currentStatementCustomerId, start, end);
};

window.resetStatementFilter = function() {
    $('#stmStartDate').val('');
    $('#stmEndDate').val('');
    reloadStatementData();
};

function loadStatementData(customerId, startDate = '', endDate = '') {
    $('#statementLedgerBody').html('<tr><td colspan="7" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Loading ledger transactions...</td></tr>');

    $.getJSON('api/customers/get_statement.php', {
        customer_id: customerId,
        start_date: startDate,
        end_date: endDate
    }, function(res) {
        if (!res.success || !res.data) {
            $('#statementLedgerBody').html(`<tr><td colspan="7" class="text-center py-4 text-danger">${res.message || 'Error loading statement'}</td></tr>`);
            return;
        }

        const d = res.data;
        const cust = d.customer;
        const comp = d.company;
        const sum = d.summary;
        const sym = sum.currency_symbol || 'KSh';

        // Set Company
        $('#stmCompName').text(comp.name || 'V-Commerce Enterprise');
        $('#stmCompAddress').text(comp.address || '');
        $('#stmCompContact').text((comp.email || '') + (comp.phone ? ' • ' + comp.phone : ''));

        // Set Customer
        $('#stmCustName').text(cust.name);
        $('#stmCustSubTitle').text('Account Statement: ' + cust.name);
        $('#stmCustCodeBadge').text('Code: ' + (cust.code || 'N/A'));
        $('#stmCustContact').text((cust.email || 'No email') + ' • ' + (cust.phone || 'No phone') + (cust.address ? ' • ' + cust.address : ''));
        $('#stmAsOfDate').text('As of: ' + sum.as_of_date);

        // Set Balances
        $('#stmTotalInvoiced').text(sym + ' ' + (sum.total_invoiced || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#stmTotalPaid').text(sym + ' ' + (sum.total_paid || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));
        $('#stmBalanceDue').text(sym + ' ' + (sum.balance_due || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));

        // Set PDF link
        let pdfUrl = `download_statement_pdf.php?customer_id=${customerId}`;
        if (startDate) pdfUrl += `&start_date=${encodeURIComponent(startDate)}`;
        if (endDate) pdfUrl += `&end_date=${encodeURIComponent(endDate)}`;
        $('#btnDownloadStatementPdf').attr('href', pdfUrl);

        // Bind Reminder trigger from inside statement
        $('#btnStmTriggerReminder').off('click').on('click', function() {
            bootstrap.Modal.getInstance(document.getElementById('customerStatementModal')).hide();
            openCustomerReminder(customerId, cust.name, cust.phone, cust.email, sum.balance_due);
        });

        // Render Ledger Rows
        const ledger = d.ledger || [];
        if (ledger.length === 0) {
            $('#statementLedgerBody').html('<tr><td colspan="7" class="text-center py-4 text-muted">No transactions found for this customer.</td></tr>');
            return;
        }

        let rowsHtml = '';
        ledger.forEach(function(item) {
            const isInv = item.type === 'invoice';
            const typeBadge = isInv 
                ? '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">INVOICE</span>' 
                : '<span class="badge bg-success-subtle text-success border border-success-subtle">PAYMENT</span>';
            const dt = new Date(item.date).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
            const debitStr = item.debit > 0 ? (sym + ' ' + item.debit.toLocaleString(undefined, {minimumFractionDigits: 2})) : '—';
            const creditStr = item.credit > 0 ? (sym + ' ' + item.credit.toLocaleString(undefined, {minimumFractionDigits: 2})) : '—';
            const balStr = sym + ' ' + (item.running_balance || 0).toLocaleString(undefined, {minimumFractionDigits: 2});
            const balClass = item.running_balance > 0 ? 'text-danger fw-bold' : 'text-success fw-bold';

            rowsHtml += `
                <tr>
                    <td>${dt}</td>
                    <td>${typeBadge}</td>
                    <td><strong class="font-monospace">${escapeHtml(item.ref_no)}</strong></td>
                    <td>${escapeHtml(item.description)}</td>
                    <td class="text-end fw-semibold">${debitStr}</td>
                    <td class="text-end fw-semibold text-success">${creditStr}</td>
                    <td class="text-end ${balClass}">${balStr}</td>
                </tr>
            `;
        });

        $('#statementLedgerBody').html(rowsHtml);
    });
}

window.printCustomerStatement = function() {
    window.print();
};

// ======================================================================
// PAYMENT REMINDER HANDLER
// ======================================================================
window.openCustomerReminder = function(id, name, phone, email, owing) {
    currentReminderCust = { id: id, name: name, phone: phone, email: email, owing: owing };
    $('#remCustId').val(id);
    $('#remAmountDueVal').val(owing);
    $('#remCustNameTitle').text(name);
    $('#remCustContactTitle').text((phone || 'No phone') + ' • ' + (email || 'No email'));
    $('#remAmountDueDisplay').text('KSh ' + (owing || 0).toLocaleString(undefined, {minimumFractionDigits: 2}));

    // Default recipient to phone for WhatsApp
    $('input[name="channel"][value="whatsapp"]').prop('checked', true);
    $('#remToneSelect').val(owing > 0 ? 'standard' : 'friendly');
    updateReminderTemplate();

    loadReminderHistory(id);

    new bootstrap.Modal(document.getElementById('paymentReminderModal')).show();
};

window.updateReminderTemplate = function() {
    const channel = $('input[name="channel"]:checked').val() || 'whatsapp';
    const tone = $('#remToneSelect').val() || 'standard';
    const c = currentReminderCust;
    const formattedOwing = 'KSh ' + (c.owing || 0).toLocaleString(undefined, {minimumFractionDigits: 2});

    if (channel === 'email') {
        $('#lblRemRecipient').text('Recipient Email Address');
        $('#remRecipientInput').val(c.email || '');
    } else {
        $('#lblRemRecipient').text('Recipient Phone Number / WhatsApp');
        $('#remRecipientInput').val(c.phone || '');
    }

    let msg = '';
    if (channel === 'whatsapp') {
        if (tone === 'urgent') {
            msg = `*URGENT PAYMENT NOTICE*\n\nDear ${c.name},\nThis is an urgent notice from V-Commerce Finance regarding your overdue balance of *${formattedOwing}*.\n\nPlease remit payment promptly via M-Pesa or Bank to keep your account active and in good standing.\n\nThank you,\nFinance Department`;
        } else if (tone === 'friendly') {
            msg = `Hello ${c.name},\nWe hope you are having a productive week! Just a friendly courtesy reminder from V-Commerce that you have an outstanding balance of *${formattedOwing}* on your account.\n\nPlease let us know if you need any copies of your invoices or receipts.\n\nWarm regards,\nV-Commerce Team`;
        } else {
            msg = `Dear ${c.name},\nThis is a courtesy reminder regarding your outstanding balance of *${formattedOwing}* with V-Commerce.\n\nKindly arrange for payment at your earliest convenience. If you have already made payment, kindly share the confirmation code.\n\nThank you for your business!`;
        }
    } else if (channel === 'email') {
        if (tone === 'urgent') {
            msg = `Dear ${c.name},\n\nWe are writing to urgently remind you that your account has an overdue balance of ${formattedOwing}.\n\nPlease remit payment as soon as possible to ensure continuity of service.\n\nPayment details can be found on your invoices, or reply to this email for assistance.\n\nSincerely,\nFinance & Accounts Department`;
        } else if (tone === 'friendly') {
            msg = `Dear ${c.name},\n\nHope this email finds you well.\n\nThis is a quick courtesy note to remind you that your current balance with us is ${formattedOwing}.\n\nIf you have any questions about your account statement or require any assistance, please feel free to reach out.\n\nBest regards,\nV-Commerce Customer Support`;
        } else {
            msg = `Dear ${c.name},\n\nPlease be reminded that your account with V-Commerce has an outstanding balance of ${formattedOwing}.\n\nKindly review your statement and arrange payment at your earliest convenience.\n\nThank you for your valued partnership.\n\nSincerely,\nAccounts Receivable`;
        }
    } else { // SMS
        msg = `Dear ${c.name}, reminder from V-Commerce: your outstanding balance is ${formattedOwing}. Kindly remit payment via M-Pesa or Bank. Thank you.`;
    }

    $('#remMessageTextarea').val(msg);
};

function loadReminderHistory(customerId) {
    $('#remHistoryBody').html('<tr><td colspan="5" class="text-center py-2 text-muted">Loading history...</td></tr>');
    $.getJSON('api/customers/get_reminders.php', { customer_id: customerId }, function(res) {
        if (!res.success || !res.data || res.data.length === 0) {
            $('#remHistoryCount').text('0');
            $('#remHistoryBody').html('<tr><td colspan="5" class="text-center py-2 text-muted">No reminders sent yet.</td></tr>');
            return;
        }

        $('#remHistoryCount').text(res.data.length);
        let rowsHtml = '';
        res.data.forEach(function(r) {
            const dt = new Date(r.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
            const sender = (r.user_fname ? r.user_fname + ' ' + (r.user_lname || '') : 'Admin');
            const chanBadge = r.channel === 'whatsapp' 
                ? '<span class="badge bg-success-subtle text-success">WhatsApp</span>' 
                : (r.channel === 'email' ? '<span class="badge bg-primary-subtle text-primary">Email</span>' : '<span class="badge bg-secondary">SMS</span>');

            rowsHtml += `
                <tr>
                    <td>${dt}</td>
                    <td>${chanBadge}</td>
                    <td>${escapeHtml(r.recipient)}</td>
                    <td class="text-danger fw-bold">KSh ${(parseFloat(r.amount_due) || 0).toLocaleString(undefined, {minimumFractionDigits: 2})}</td>
                    <td>${escapeHtml(sender)}</td>
                </tr>
            `;
        });

        $('#remHistoryBody').html(rowsHtml);
    });
}

// Form submit for Payment Reminder
$(document).on('submit', '#paymentReminderForm', function(e) {
    e.preventDefault();
    const btn = $('#btnSubmitReminder');
    const spinner = $('#remSpinner');
    const btnText = btn.find('.btn-text');

    btn.prop('disabled', true);
    spinner.removeClass('d-none');
    btnText.text('Dispatching...');

    const formData = new FormData(this);
    const channel = $('input[name="channel"]:checked').val();

    $.ajax({
        url: 'api/customers/send_reminder.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(res) {
            btn.prop('disabled', false);
            spinner.addClass('d-none');
            btnText.html('<i class="ti ti-send me-1"></i>Dispatch &amp; Log Reminder');

            if (res.success) {
                if (channel === 'whatsapp' && res.whatsapp_url) {
                    window.open(res.whatsapp_url, '_blank');
                }
                alert('Payment reminder logged in history and dispatched successfully!');
                bootstrap.Modal.getInstance(document.getElementById('paymentReminderModal')).hide();
                if (typeof loadCustomers === 'function') {
                    loadCustomers();
                }
            } else {
                alert(res.message || 'Failed to dispatch reminder');
            }
        },
        error: function(err) {
            btn.prop('disabled', false);
            spinner.addClass('d-none');
            btnText.html('<i class="ti ti-send me-1"></i>Dispatch &amp; Log Reminder');
            alert('An unexpected error occurred while communicating with the server.');
        }
    });
});