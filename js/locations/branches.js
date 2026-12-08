$.fn.dataTable.ext.errMode = 'none';

$(document).ready(function() {
  // Toggle warehouse assignment
  $('#locationType').on('change', function() {
    if ($(this).val() === 'branch') {
      $('#warehouseSelectContainer').show();
      // Fetch existing warehouses via AJAX
      $.get('api/warehouses.php', function(data) {
        console.log(data)
        let options = '<option value="">Select Warehouse</option>';
        data.forEach(w => {
          options += `<option value="${w.id}">${w.name}</option>`;
        });
        $('#warehouseSelect').html(options);
      });
    } else {
      $('#warehouseSelectContainer').hide();
      $('#warehouseSelect').html('');
    }
  });

  // Add New Button click handler
  $(document).on('click', '#addLocationBtn', function(e) {
    e.preventDefault();
    const modalEl = document.getElementById('add_company');
    if (modalEl) {
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
      modal.show();
    }
  });

  // Handle form submit (AJAX)
    $('#addLocationForm').on('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);

        $.ajax({
            url: 'api/locations/create.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            beforeSend: function() {
              $('#saveLocationBtn').prop('disabled', true);
              $('#locationSpinner').removeClass('d-none');
            },
            success: function(response) {
              // ✅ Show success message
              $('#toastMsg').removeClass('text-bg-danger').addClass('text-bg-success');
              $('#toastMsg .toast-body').text(response.message || 'Location created successfully');
              $('#toastMsg').toast('show');

              // ✅ Reset form fields
              $('#addLocationForm')[0].reset();

              // ✅ Hide warehouse dropdown again
              $('#warehouseSelectContainer').hide();
              $('#warehouseSelect').html('');

              // ✅ Optional: reset button text/spinner
              $('#btnText').text('Save Location');
              $('#locationSpinner').addClass('d-none');

              // ✅ Close modal immediately
              const modalEl = document.getElementById('add_company');
              if (modalEl) {
                const modal = bootstrap.Modal.getInstance(modalEl) || bootstrap.Modal.getOrCreateInstance(modalEl);
                modal.hide();
              }
              $('#add_company').modal('hide');
              $('.modal-backdrop').remove();
              $('body').removeClass('modal-open').css('overflow', '');

              // ✅ Reload table immediately
              loadLocations();
            },
            error: function(xhr) {
              const errorMsg = xhr.responseJSON?.message || 'Failed to save location';
              $('#toastMsg').removeClass('text-bg-success').addClass('text-bg-danger');
              $('#toastMsg .toast-body').text(errorMsg);
              $('#toastMsg').toast('show');
            },
            complete: function() {
              $('#saveLocationBtn').prop('disabled', false);
              $('#locationSpinner').addClass('d-none');
            }
        });
    });
});
// Global variables
var currentPage = 1;
var itemsPerPage = 10;
var currentSearch = '';
var currentTypeFilter = 'all';
var currentStatusFilter = 'all';

$(document).ready(function() {
    // Load initial data
    loadLocations();
    
    // Search functionality
    $('#searchInput').on('keyup', debounce(function() {
        currentSearch = $(this).val();
        currentPage = 1; // Reset to first page on new search
        loadLocations();
    }, 500));
    
    // Type filter
    $(document).on('click', '.filter-type', function(e) {
        e.preventDefault();
        currentTypeFilter = $(this).data('type');
        $('.filter-type').removeClass('active');
        $(this).addClass('active');
        currentPage = 1; // Reset to first page on filter change
        loadLocations();
    });
    
    // Status filter
    $(document).on('click', '.filter-status', function(e) {
        e.preventDefault();
        currentStatusFilter = $(this).data('status');
        $('.filter-status').removeClass('active');
        $(this).addClass('active');
        currentPage = 1; // Reset to first page on filter change
        loadLocations();
    });
    
    // Items per page
    $(document).on('click', '.per-page-option', function(e) {
        e.preventDefault();
        itemsPerPage = $(this).data('per-page');
        $('#perPageLabel').text(itemsPerPage);
        currentPage = 1; // Reset to first page when changing items per page
        loadLocations();
    });
    
    // Export functionality
    $(document).on('click', '.export-btn', function(e) {
        e.preventDefault();
        var format = $(this).data('format');
        exportLocations(format);
    });
    
    // Select all checkbox
    $(document).on('change', '#select-all', function() {
        var isChecked = $(this).prop('checked');
        $('.row-select').prop('checked', isChecked);
    });
});

// Load locations with custom pagination
function loadLocations() {
    // Show loading state
    $('#locationsTableBody').html(`
        <tr>
            <td colspan="11" class="text-center">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-2">Loading locations...</p>
            </td>
        </tr>
    `);
    
    $.ajax({
        url: 'api/locations/list.php',
        type: 'GET',
        data: {
            page: currentPage,
            per_page: itemsPerPage,
            search: currentSearch,
            type: currentTypeFilter,
            status: currentStatusFilter
        },
        success: function(response) {
            if (response.success) {
                renderLocationsTable(response.data);
                updatePagination(response.pagination);
            } else {
                $('#locationsTableBody').html(`
                    <tr>
                        <td colspan="11" class="text-center text-danger">
                            <i class="ti ti-alert-circle me-2"></i>
                            ${response.message || 'Failed to load locations'}
                        </td>
                    </tr>
                `);
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', error);
            $('#locationsTableBody').html(`
                <tr>
                    <td colspan="11" class="text-center text-danger">
                        <i class="ti ti-alert-circle me-2"></i>
                        Failed to load locations. Please try again.
                    </td>
                </tr>
            `);
        }
    });
}

// Render locations table
function renderLocationsTable(locations) {
    var html = '';
    
    if (locations.length === 0) {
        html = `
            <tr>
                <td colspan="11" class="text-center">
                    <div class="text-muted py-4">
                        <i class="ti ti-database-off fs-1"></i>
                        <p class="mt-2 mb-0">No locations found</p>
                        <small class="text-muted">Try changing your search or filters</small>
                    </div>
                </td>
            </tr>
        `;
    } else {
        locations.forEach(function(location) {
            // Format type badge
            var typeBadge = '';
            switch(location.type) {
                case 'warehouse':
                    typeBadge = '<span class="badge bg-primary">Warehouse</span>';
                    break;
                case 'depot':
                    typeBadge = '<span class="badge bg-warning text-dark">Depot</span>';
                    break;
                case 'branch':
                    typeBadge = '<span class="badge bg-info text-dark">Branch</span>';
                    break;
                default:
                    typeBadge = `<span class="badge bg-secondary">${location.type}</span>`;
            }
            
            // Format status badge
            var statusBadge = location.status == 1 
                ? '<span class="badge bg-success"><i class="ti ti-circle-check me-1"></i>Active</span>' 
                : '<span class="badge bg-secondary"><i class="ti ti-circle-off me-1"></i>Inactive</span>';
            
            // Format logo
            var logoHtml = location.logo 
                ? `<img src="${location.logo}" class="img-thumbnail" width="40" height="40" style="object-fit: cover;">`
                : `<div class="no-logo"><i class="ti ti-photo fs-4 text-muted"></i></div>`;
            
            // Format address (truncate if too long)
            var address = location.address || '-';
            if (address.length > 30) {
                address = `<span title="${address}">${address.substring(0, 30)}...</span>`;
            }
            
            html += `
            <tr>
                <td>
                    <div class="form-check form-check-md">
                        <input class="form-check-input row-select" type="checkbox" value="${location.id}">
                    </div>
                </td>
                <td>${logoHtml}</td>
                <td><strong>${location.name}</strong></td>
                <td><code>${location.code}</code></td>
                <td>${typeBadge}</td>
                <td>${address}</td>
                <td>${location.email ? `<a href="mailto:${location.email}">${location.email}</a>` : '-'}</td>
                <td>${location.phone ? `<a href="tel:${location.phone}">${location.phone}</a>` : '-'}</td>
                <td>${location.created_at}</td>
                <td>${statusBadge}</td>
                <td>
                    <div class="btn-group btn-group-sm">
                        <button class="btn btn-outline-info edit-btn" data-id="${location.id}" title="Edit">
                            <i class="ti ti-edit"></i>
                        </button>
                        <button class="btn ${location.status == 1 ? 'btn-outline-danger' : 'btn-outline-success'} status-toggle-btn" 
                                data-id="${location.id}" 
                                data-status="${location.status}"
                                title="${location.status == 1 ? 'Deactivate' : 'Activate'}">
                            <i class="${location.status == 1 ? 'ti ti-trash' : 'ti ti-check'}"></i>
                        </button>
                    </div>
                </td>
            </tr>
            `;
        });
    }
    
    $('#locationsTableBody').html(html);
    
    // Re-initialize Bootstrap tooltips if any
    $('[title]').tooltip({trigger: 'hover'});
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
    loadLocations();
    // Scroll to top of table smoothly
    $('.card-body').get(0)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Export function
function exportLocations(format) {
    var searchValue = currentSearch;
    var typeFilter = currentTypeFilter !== 'all' ? currentTypeFilter : '';
    var statusFilter = currentStatusFilter !== 'all' ? currentStatusFilter : '';
    
    var exportUrl = `api/locations/export.php?type=${format}`;
    
    if (searchValue) {
        exportUrl += `&search=${encodeURIComponent(searchValue)}`;
    }
    
    if (typeFilter) {
        exportUrl += `&filter_type=${typeFilter}`;
    }
    
    if (statusFilter) {
        exportUrl += `&filter_status=${statusFilter}`;
    }
    
    console.log('Export URL:', exportUrl);
    window.location.href = exportUrl;
    
    // Show notification
    showNotification(`Exporting locations as ${format.toUpperCase()}...`, 'info');
}

// Toggle location status
function toggleLocationStatus(locationId, newStatus) {
    if (confirm(`Are you sure you want to ${newStatus == 1 ? 'activate' : 'deactivate'} this location?`)) {
        $.ajax({
            url: 'api/locations/toggle-status.php',
            type: 'POST',
            data: {
                id: locationId,
                status: newStatus
            },
            success: function(response) {
                if (response.success) {
                    showNotification(response.message, 'success');
                    loadLocations(); // Reload with current pagination
                } else {
                    showNotification(response.message || 'Failed to update status', 'danger');
                }
            },
            error: function() {
                showNotification('Failed to update status. Please try again.', 'danger');
            }
        });
    }
}

// Event delegation for dynamic elements
$(document).on('click', '.status-toggle-btn', function() {
    var locationId = $(this).data('id');
    var currentStatus = $(this).data('status');
    var newStatus = currentStatus == 1 ? 0 : 1;
    toggleLocationStatus(locationId, newStatus);
});

$(document).on('click', '.edit-btn', function() {
    var locationId = $(this).data('id');
    // Implement edit functionality
    //console.log('Edit location:', locationId);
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


$(document).on('click', '.edit-btn', function() {
  const id = $(this).data('id');

  // Fetch existing data for this location
  $.ajax({
    url: `api/locations/get.php?id=${id}`,
    type: 'GET',
    beforeSend: function() {
      $('#editLocationModal').modal('show');
      $('#editLocationForm')[0].reset();
      $('#editLocationSpinner').removeClass('d-none');
    },
    success: function(response) {
      $('#editLocationSpinner').addClass('d-none');

      if (response.status === 'success') {
        const data = response.data;

        // Fill the form with existing data
        $('#editLocationForm [name="id"]').val(data.id);
        $('#editLocationForm [name="name"]').val(data.name);
        $('#editLocationForm [name="type"]').val(data.type);
        $('#editLocationForm [name="email"]').val(data.email);
        $('#editLocationForm [name="phone"]').val(data.phone);
        $('#editLocationForm [name="address"]').val(data.address);
        $('#editLocationForm [name="contact_person"]').val(data.contact_person);
        $('#editLocationForm [name="status"]').val(data.status);

        if (data.logo) {
          $('#editLogoPreview').attr('src', data.logo).removeClass('d-none');
        } else {
          $('#editLogoPreview').addClass('d-none');
        }
      } else {
        alert(response.message);
      }
    },
    error: function() {
      $('#editLocationSpinner').addClass('d-none');
      alert('Failed to fetch location details');
    }
  });
});


$('#editLocationForm').on('submit', function(e) {
  e.preventDefault();
  const formData = new FormData(this);

  $.ajax({
    url: 'api/locations/update.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    beforeSend: function() {
      $('#updateLocationBtn').prop('disabled', true);
      $('#updateLocationSpinner').removeClass('d-none');
    },
    success: function(response) {
      if (response.status === 'success') {
        $('#editLocationModal').modal('hide');
        //$('#locationsTable').DataTable().ajax.reload(null, false);

        showToast('success', 'Location updated successfully!');
        setTimeout(function() {
            window.location.reload();
        }, 3000);
      } else {
        showToast('danger', response.message);
      }
    },
    error: function(xhr) {
      showToast('danger', errMsg);
    },
    complete: function() {
      $('#updateLocationBtn').prop('disabled', false);
      $('#updateLocationSpinner').addClass('d-none');
    }
  });
});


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

// When delete button is clicked
$(document).on('click', '.delete-btn', function() {
  const id = $(this).data('id');
  $('#deleteLocationId').val(id);
  $('#deletePassword').val('');
  $('#deleteErrorMsg').addClass('d-none').text('');
  $('#deleteLocationModal').modal('show');
});

// Handle delete form submission
$('#deleteLocationForm').on('submit', function(e) {
  e.preventDefault();

  const id = $('#deleteLocationId').val();
  const password = $('#deletePassword').val();

  if (!password) {
    $('#deleteErrorMsg').removeClass('d-none').text('Password is required.');
    return;
  }

  $.ajax({
    url: 'api/locations/delete.php',
    type: 'POST',
    data: { id, password },
    dataType: 'json',
    beforeSend: function() {
      $('#confirmDeleteBtn').prop('disabled', true);
      $('#deleteSpinner').removeClass('d-none');
      $('#deleteErrorMsg').addClass('d-none').text('');
    },
    success: function(response) {
      if (response.status === 'success') {
        $('#deleteLocationModal').modal('hide');
        showToast('success', 'Location deleted successfully!');
        setTimeout(function() {
            window.location.reload();
        }, 3000);
      } else {
        $('#deleteErrorMsg').removeClass('d-none').text(response.message);
      }
    },
    error: function(xhr) {
      const msg = xhr.responseJSON?.message || 'Failed to delete location.';
      $('#deleteErrorMsg').removeClass('d-none').text(msg);
    },
    complete: function() {
      $('#confirmDeleteBtn').prop('disabled', false);
      $('#deleteSpinner').addClass('d-none');
    }
  });
});


// Open Restore Modal
$(document).on('click', '.restore-btn', function () {
  const id = $(this).data('id');
  $('#restoreLocationId').val(id);

  const modal = new bootstrap.Modal(document.getElementById('restoreModal'));
  modal.show();
});

// Handle Restore Form Submission
$('#restoreForm').on('submit', function (e) {
  e.preventDefault();

  const formData = new FormData(this);
  const btn = $('#restoreForm button[type="submit"]');

  btn.prop('disabled', true);
  $('#restoreSpinner').removeClass('d-none');

  $.ajax({
    url: 'api/locations/restore.php',
    type: 'POST',
    data: formData,
    processData: false,
    contentType: false,
    success: function (response) {
      // Check if response is valid JSON object
      if (typeof response !== 'object') {
        //console.error('[AJAX Warning] Response not parsed as JSON. Raw:', response);
        try {
          response = JSON.parse(response);
        } catch (err) {
          //console.error('[AJAX Error] Failed to parse response as JSON:', err);
        }
      }

      if (response && response.status === 'success') {
        //console.log('[Restore] Success — closing modal and reloading table...');
        $('#restoreModal').modal('hide');
        $('#locationsTable').DataTable().ajax.reload(null, false);
        showToast('success', response.message);
      } else {
        //console.warn('[Restore] Failed — unexpected response structure:', response);
        showToast('danger', response.message || 'Unexpected server response');
      }
    },
    error: function (xhr, status, error) {
      //console.error('[AJAX Error]', { xhr, status, error });
      const errorMsg = xhr.responseJSON?.message || `Failed to restore location. (${status})`;
      showToast('danger', errorMsg);
    },
    complete: function () {
     // console.log('[AJAX Complete] Resetting button and spinner');
      btn.prop('disabled', false);
      $('#restoreSpinner').addClass('d-none');
    }
  });
});

// Toast Helper with Debug
function showToast(type, message) {
  //console.log(`[Toast] Type: ${type} | Message: ${message}`);

  const toast = $(`
    <div class="toast align-items-center text-bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body">${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>
  `);

  // Ensure toast container exists
  let container = $('#toastContainer');
  if (container.length === 0) {
    console.warn('[Toast] No container found, creating dynamically...');
    $('body').append('<div id="toastContainer" class="toast-container position-fixed bottom-0 end-0 p-3"></div>');
    container = $('#toastContainer');
  }

  container.append(toast);
  const bsToast = new bootstrap.Toast(toast[0]);
  bsToast.show();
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