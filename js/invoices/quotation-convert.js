// Convert Quotation to Invoice function
function convertToInvoice(quotationId) {
    // Show confirmation dialog using custom modal or browser confirm
    window.AppConfirm('Convert this quotation to invoice? This will create a new invoice and mark the quotation as accepted.').then(function (ok) { if (ok) {
        processQuotationConversion(quotationId);
    }
    });
}

// Process the conversion
function processQuotationConversion(quotationId) {
    // Show loading toast
    showToast('Converting quotation to invoice...', 'info');

    // Send conversion request
    fetch('api/quotations/convert_to_invoice.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            quotation_id: quotationId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(`Invoice ${data.invoice_number} created successfully!`, 'success');
            
            // Optional: Ask if user wants to view the invoice
            setTimeout(() => {
                window.AppConfirm(`Invoice ${data.invoice_number} created. View it now?`).then(function (ok) { if (ok) {
                    window.location.href = `invoice.php?view=${data.invoice_id}`;
                } else {
                    location.reload(); // Refresh to show updated status
                }
                });
            }, 1500);
        } else {
            showToast(data.message || 'Conversion failed', 'error');
        }
    })
    .catch(error => {
        console.error('Conversion error:', error);
        showToast('Failed to connect to server', 'error');
    });
}

// Optional: Function to show conversion options modal using a custom modal
function showConversionOptions(quotationId) {
    // Create a modal for options
    const modalHtml = `
        <div class="modal fade" id="conversionOptionsModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Convert to Invoice</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <form id="conversionForm">
                            <div class="mb-3">
                                <label class="form-label">Invoice Date</label>
                                <input type="date" class="form-control" id="invoiceDate" value="${new Date().toISOString().split('T')[0]}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Due Date</label>
                                <input type="date" class="form-control" id="dueDate" value="${getDefaultDueDate()}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Update Quotation Status</label>
                                <select class="form-select" id="quotationStatus">
                                    <option value="accepted">Mark as Accepted</option>
                                    <option value="sent">Keep as Sent</option>
                                </select>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-primary" id="confirmConversionBtn">Convert</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    // Remove existing modal if any
    $('#conversionOptionsModal').remove();
    
    // Add modal to body
    $('body').append(modalHtml);
    
    // Fetch quotation details
    fetch(`api/quotations/get_quotation.php?id=${quotationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let quotation = data.quotation;
                
                // Show modal
                $('#conversionOptionsModal').modal('show');
                
                // Add total amount info to modal body
                $('.modal-body').append(`
                    <div class="alert alert-info mt-3">
                        <i class="ti ti-info-circle me-2"></i>
                        Quotation: ${quotation.quotation_number} | Total: $${formatNumber(quotation.total_amount, 2)}
                    </div>
                `);
                
                // Handle conversion
                $('#confirmConversionBtn').off('click').on('click', function() {
                    let invoiceDate = $('#invoiceDate').val();
                    let dueDate = $('#dueDate').val();
                    let quotationStatus = $('#quotationStatus').val();
                    
                    if (!invoiceDate || !dueDate) {
                        showToast('Please fill in all required fields', 'warning');
                        return;
                    }
                    
                    $('#conversionOptionsModal').modal('hide');
                    
                    // Process with options
                    processConversionWithOptions(quotationId, {
                        invoice_date: invoiceDate,
                        due_date: dueDate,
                        update_status: quotationStatus
                    });
                });
            }
        })
        .catch(error => {
            showToast('Failed to load quotation details', 'error');
        });
}

// Process conversion with options
function processConversionWithOptions(quotationId, options) {
    showToast('Processing conversion...', 'info');

    fetch('api/quotations/convert_to_invoice.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            quotation_id: quotationId,
            invoice_date: options.invoice_date,
            due_date: options.due_date,
            update_status: options.update_status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast(`Invoice ${data.invoice_number} created successfully!`, 'success');
            
            setTimeout(() => {
                window.AppConfirm(`Invoice ${data.invoice_number} created. View it now?`).then(function (ok) { if (ok) {
                    window.location.href = `invoices.php?view=${data.invoice_id}`;
                } else {
                    location.reload();
                }
                });
            }, 1500);
        } else {
            showToast(data.message || 'Conversion failed', 'error');
        }
    })
    .catch(error => {
        showToast('Failed to connect to server', 'error');
    });
}

// Enhanced function with better confirmation dialog
function convertToInvoiceEnhanced(quotationId) {
    // Show a custom confirmation using a modal or styled div
    showToast('Preparing conversion...', 'info');
    
    // Fetch quotation details first to show info
    fetch(`api/quotations/get_quotation.php?id=${quotationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let quotation = data.quotation;
                
                // Create confirmation message
                let message = `Convert Quotation #${quotation.quotation_number} to Invoice?\n\n`;
                message += `Total Amount: $${formatNumber(quotation.total_amount, 2)}\n`;
                message += `Items: ${quotation.items_count || 0}\n\n`;
                message += `This will create a new invoice and mark the quotation as accepted.`;
                
                window.AppConfirm(message).then(function (ok) { if (ok) {
                    processQuotationConversion(quotationId);
                }
                });
            } else {
                showToast('Could not load quotation details', 'error');
            }
        })
        .catch(error => {
            showToast('Failed to load quotation details', 'error');
        });
}

// Batch convert multiple quotations to invoices
function batchConvertToInvoice(quotationIds) {
    if (!quotationIds || quotationIds.length === 0) {
        showToast('No quotations selected', 'warning');
        return;
    }
    
    window.AppConfirm(`Convert ${quotationIds.length} selected quotation(s) to invoices?`).then(function (ok) { if (ok) {
        showToast(`Processing ${quotationIds.length} quotations...`, 'info');
        
        let successCount = 0;
        let failCount = 0;
        let completed = 0;
        
        quotationIds.forEach(id => {
            fetch('api/quotations/convert_to_invoice.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ quotation_id: id })
            })
            .then(response => response.json())
            .then(data => {
                completed++;
                if (data.success) {
                    successCount++;
                } else {
                    failCount++;
                }
                
                // Show progress
                if (completed === quotationIds.length) {
                    showToast(`Conversion complete: ${successCount} succeeded, ${failCount} failed`, 
                             failCount > 0 ? 'warning' : 'success');
                    
                    if (successCount > 0) {
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    }
                }
            })
            .catch(error => {
                completed++;
                failCount++;
                
                if (completed === quotationIds.length) {
                    showToast(`Conversion complete: ${successCount} succeeded, ${failCount} failed`, 'warning');
                }
            });
        });
    }
    });
}

// Helper function to get default due date (30 days from now)
function getDefaultDueDate() {
    let date = new Date();
    date.setDate(date.getDate() + 30);
    return date.toISOString().split('T')[0];
}

// Helper function to format numbers
function formatNumber(number, decimals = 2) {
    return parseFloat(number || 0).toFixed(decimals);
}

// Alternative: Use a custom styled confirm dialog
function showConfirmDialog(message, onConfirm, onCancel) {
    // Create dialog container
    const dialogHtml = `
        <div class="custom-confirm-dialog" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 9999;">
            <div style="background: white; padding: 20px; border-radius: 8px; max-width: 400px;">
                <p style="margin-bottom: 20px;">${message}</p>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button class="btn btn-secondary" id="confirmNo">No</button>
                    <button class="btn btn-primary" id="confirmYes">Yes</button>
                </div>
            </div>
        </div>
    `;
    
    // Remove existing dialog
    $('.custom-confirm-dialog').remove();
    
    // Add dialog to body
    $('body').append(dialogHtml);
    
    // Handle buttons
    $('#confirmYes').on('click', function() {
        $('.custom-confirm-dialog').remove();
        if (onConfirm) onConfirm();
    });
    
    $('#confirmNo').on('click', function() {
        $('.custom-confirm-dialog').remove();
        if (onCancel) onCancel();
    });
}

// Usage with custom confirm dialog
function convertToInvoiceWithCustomDialog(quotationId) {
    fetch(`api/quotations/get_quotation.php?id=${quotationId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let quotation = data.quotation;
                
                let message = `
                    <strong>Convert to Invoice</strong><br><br>
                    Quotation: #${quotation.quotation_number}<br>
                    Total Amount: $${formatNumber(quotation.total_amount, 2)}<br>
                    Date: ${quotation.quotation_date}<br><br>
                    This will create a new invoice and mark the quotation as accepted.
                `;
                
                showConfirmDialog(message, 
                    () => processQuotationConversion(quotationId),
                    () => showToast('Conversion cancelled', 'info')
                );
            } else {
                showToast('Could not load quotation details', 'error');
            }
        });
}