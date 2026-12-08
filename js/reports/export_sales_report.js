// Enhanced export functionality
async function exportReport(format) {
    const dateRange = $('#dateRange').val();
    const locationId = $('#locationFilter').val();
    const productId = $('#productFilter').val();
    const limit = $('#limitFilter').val();

    // Parse date range
    let startDate = null;
    let endDate = null;

    if (dateRange) {
        const dates = dateRange.split(' - ');
        if (dates.length === 2) {
            startDate = moment(dates[0], 'MM/DD/YYYY').format('YYYY-MM-DD');
            endDate = moment(dates[1], 'MM/DD/YYYY').format('YYYY-MM-DD');
        }
    }

    // Prepare request data
    const requestData = {
        export_format: format
    };
    
    if (startDate && endDate) {
        requestData.start_date = startDate;
        requestData.end_date = endDate;
    }
    
    if (locationId && locationId !== 'all') {
        requestData.location_id = locationId;
    }
    
    if (productId && productId !== 'all') {
        requestData.product_id = productId;
    }
    
    if (limit && limit !== '0') {
        requestData.limit = limit;
    }

    console.log(`📤 Exporting ${format.toUpperCase()} report with data:`, requestData);

    // Show loading state
    const exportBtn = $(`a[onclick="exportReport('${format}')"]`);
    const originalContent = exportBtn.html();
    exportBtn.html('<div class="spinner-border spinner-border-sm" role="status"></div>');
    exportBtn.css('pointer-events', 'none');

    try {
        // Create and submit form
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'api/reports/export_sales_report.php';
        
        // Add CSRF token if available
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        if (csrfToken) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);
        }

        // Add all request data as hidden inputs
        Object.keys(requestData).forEach(key => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = requestData[key];
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);

        // Show success message
        showNotification(`${format.toUpperCase()} export started successfully!`, 'success');

    } catch (error) {
        console.error(`❌ ${format.toUpperCase()} export error:`, error);
        showNotification(`Export failed: ${error.message}`, 'error');
    } finally {
        // Restore button after delay
        setTimeout(() => {
            exportBtn.html(originalContent);
            exportBtn.css('pointer-events', 'auto');
        }, 2000);
    }
}

// Enhanced print function
function printReport() {
    console.log('🖨️ Generating print report...');
    
    const dateRange = $('#dateRange').val() || 'All Dates';
    const locationFilter = $('#locationFilter option:selected').text();
    const productFilter = $('#productFilter option:selected').text();
    
    // Create print window
    const printWindow = window.open('', '_blank', 'width=1200,height=800');
    
    // Get table data
    const table = $('#salesReportTable').clone();
    
    // Remove any existing classes and add print styles
    table.removeClass('datatable').addClass('print-table');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Sales Report - ${new Date().toLocaleDateString()}</title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
                
                * { 
                    font-family: 'Inter', sans-serif; 
                    box-sizing: border-box;
                }
                body { 
                    margin: 0; 
                    padding: 30px; 
                    color: #2c3e50;
                    background: #fff;
                    font-size: 12px;
                    line-height: 1.4;
                }
                .print-header { 
                    text-align: center; 
                    margin-bottom: 30px; 
                    border-bottom: 3px solid #2c3e50; 
                    padding-bottom: 20px; 
                }
                .print-header h1 { 
                    margin: 0 0 15px 0; 
                    color: #2c3e50; 
                    font-weight: 700;
                    font-size: 24px;
                }
                .print-info { 
                    display: flex; 
                    justify-content: space-between; 
                    flex-wrap: wrap;
                    gap: 15px;
                    margin-bottom: 25px; 
                    font-size: 11px;
                }
                .print-info div {
                    background: #f8f9fa;
                    padding: 8px 12px;
                    border-radius: 6px;
                    border-left: 3px solid #3498db;
                }
                .print-table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin: 25px 0;
                    box-shadow: 0 1px 3px rgba(0,0,0,0.1);
                }
                .print-table th { 
                    background: linear-gradient(135deg, #2c3e50, #34495e);
                    color: #fff;
                    border: 1px solid #1a252f;
                    padding: 12px 8px; 
                    text-align: left; 
                    font-weight: 600;
                    font-size: 11px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                .print-table td { 
                    border: 1px solid #ddd; 
                    padding: 10px 8px; 
                    font-size: 11px;
                }
                .print-table tr:nth-child(even) { 
                    background-color: #f8f9fa; 
                }
                .print-table tr:hover { 
                    background-color: #e8f4fd; 
                }
                .text-end { text-align: right; }
                .print-summary { 
                    margin-top: 30px; 
                    padding: 20px; 
                    background: linear-gradient(135deg, #27ae60, #2ecc71);
                    color: white;
                    border-radius: 8px;
                    text-align: center;
                }
                .print-summary h3 {
                    margin: 0 0 10px 0;
                    font-weight: 600;
                }
                .print-footer { 
                    margin-top: 40px; 
                    text-align: center; 
                    font-size: 10px; 
                    color: #7f8c8d;
                    border-top: 1px solid #bdc3c7;
                    padding-top: 20px;
                }
                @media print {
                    @page { margin: 1cm; }
                    body { margin: 0; padding: 0; }
                    .no-print { display: none !important; }
                    .print-table { box-shadow: none; }
                }
            </style>
        </head>
        <body>
            <div class="print-header">
                <h1>📊 SALES REPORT</h1>
                <div class="print-info">
                    <div><strong>📅 Date Range:</strong> ${dateRange}</div>
                    <div><strong>🏪 Store:</strong> ${locationFilter}</div>
                    <div><strong>📦 Product:</strong> ${productFilter}</div>
                    <div><strong>🕐 Generated:</strong> ${new Date().toLocaleString()}</div>
                </div>
            </div>
            ${table[0].outerHTML}
            <div class="print-footer">
                <p>Generated by Super POS System | ${window.location.hostname}</p>
            </div>
            <script>
                window.onload = function() {
                    window.print();
                };
            <\/script>
        </body>
        </html>
    `);
    
    printWindow.document.close();
}

// Utility function for notifications
function showNotification(message, type = 'info') {
    // You can integrate with your existing notification system
    const toast = document.createElement('div');
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 20px;
        border-radius: 8px;
        color: white;
        font-weight: 500;
        z-index: 10000;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        animation: slideIn 0.3s ease;
    `;
    
    const backgroundColor = type === 'success' ? '#27ae60' : 
                           type === 'error' ? '#e74c3c' : '#3498db';
    toast.style.background = backgroundColor;
    
    toast.textContent = message;
    document.body.appendChild(toast);
    
    setTimeout(() => {
        toast.remove();
    }, 3000);
}