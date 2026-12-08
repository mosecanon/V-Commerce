<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Preview</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #667eea20 0%, #764ba220 100%);
            min-height: 100vh;
            padding: 30px 20px;
        }
        
        .preview-wrapper {
            max-width: 1100px;
            margin: 0 auto;
        }
        
        .action-bar {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        
        .btn {
            padding: 14px 28px;
            border: none;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        .btn-pdf {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-pdf:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(102, 126, 234, 0.4);
        }
        
        .btn-print {
            background: white;
            color: #5f6368;
            border: 1px solid #e8eaed;
        }
        
        .btn-print:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
        }
        
        .btn-close {
            background: white;
            color: #5f6368;
            border: 1px solid #e8eaed;
        }
        
        .btn-close:hover {
            background: #f8f9fa;
            transform: translateY(-3px);
        }
        
        .preview-container {
            background: transparent;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }
        
        .loading-state {
            background: white;
            border-radius: 24px;
            padding: 60px;
            text-align: center;
        }
        
        .spinner {
            display: inline-block;
            width: 50px;
            height: 50px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .loading-text {
            margin-top: 20px;
            color: #5f6368;
            font-size: 16px;
        }
        
        .error-state {
            background: white;
            border-radius: 24px;
            padding: 60px;
            text-align: center;
        }
        
        .error-icon {
            width: 48px;
            height: 48px;
            color: #c5221f;
            margin-bottom: 16px;
        }
        
        .error-message {
            color: #5f6368;
            font-size: 16px;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 20px 10px;
            }
            
            .action-bar {
                justify-content: center;
            }
            
            .btn {
                flex: 1;
                min-width: 120px;
                justify-content: center;
            }
        }
        
        @media print {
            .action-bar {
                display: none;
            }
            body {
                background: white;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="preview-wrapper">
        <!-- Action Buttons -->
        <div class="action-bar">
            <button class="btn btn-pdf" onclick="downloadPDF()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/>
                    <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
                Download PDF
            </button>
            <button class="btn btn-print" onclick="window.print()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
                    <path d="M6 9V3h12v6"/>
                    <rect x="6" y="15" width="12" height="6" rx="2"/>
                </svg>
                Print
            </button>
            <button class="btn btn-close" onclick="window.close()">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
                Close
            </button>
        </div>
        
        <!-- Preview Container -->
        <div id="previewContainer" class="preview-container">
            <div class="loading-state">
                <div class="spinner"></div>
                <p class="loading-text">Loading invoice preview...</p>
            </div>
        </div>
    </div>
    
    <script>
        // Wait for DOM to be fully loaded before executing
        document.addEventListener('DOMContentLoaded', function() {
            // Get invoice ID from URL
            const urlParams = new URLSearchParams(window.location.search);
            const invoiceId = urlParams.get('id');
            
            // Get preview container element
            const previewContainer = document.getElementById('previewContainer');
            
            // Check if container exists
            if (!previewContainer) {
                console.error('Preview container not found!');
                return;
            }
            
            if (!invoiceId) {
                showError('No invoice ID provided', previewContainer);
            } else {
                loadInvoicePreview(invoiceId, previewContainer);
            }
        });
        
        function loadInvoicePreview(id, container) {
            fetch(`preview.php?id=${id}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        container.innerHTML = data.html;
                        // Store invoice data globally for PDF download
                        window.currentInvoice = data.invoice;
                    } else {
                        showError(data.message || 'Failed to load invoice preview', container);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showError('Error loading invoice preview. Please try again.', container);
                });
        }
        
        function showError(message, container) {
            if (!container) {
                container = document.getElementById('previewContainer');
            }
            if (container) {
                container.innerHTML = `
                    <div class="error-state">
                        <svg class="error-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <p class="error-message">${message}</p>
                    </div>
                `;
            }
        }
        
        function downloadPDF() {
            const urlParams = new URLSearchParams(window.location.search);
            const invoiceId = urlParams.get('id');
            
            if (invoiceId) {
                window.open(`pdf.php?id=${invoiceId}`, '_blank');
            } else {
                alert('Invoice ID not found');
            }
        }
    </script>
</body>
</html>