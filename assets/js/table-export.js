/**
 * V-Commerce Universal Table Exporter
 * Fast, zero-dependency client-side CSV & Excel export
 */

function exportTableToCSV(tableId, filename) {
    const table = document.getElementById(tableId) || document.querySelector('.table-custom-data') || document.querySelector('table');
    if (!table) {
        alert('No data table found to export.');
        return;
    }
    const csv = [];
    const rows = table.querySelectorAll('tr');
    
    rows.forEach(row => {
        const rowData = [];
        const cols = row.querySelectorAll('th, td');
        
        cols.forEach((col, index) => {
            // Skip action columns or columns explicitly marked no-export
            if (col.classList.contains('no-export') || col.classList.contains('actions') || col.querySelector('button.btn-sm') || col.querySelector('a.btn-sm')) {
                return;
            }
            let text = col.innerText || col.textContent || '';
            text = text.replace(/(\r\n|\n|\r)/gm, ' ').replace(/"/g, '""').trim();
            rowData.push('"' + text + '"');
        });
        
        if (rowData.length > 0) {
            csv.push(rowData.join(','));
        }
    });

    const csvContent = "\uFEFF" + csv.join('\r\n'); // Add UTF-8 BOM for Excel compatibility
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', (filename || 'export') + '.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

function exportTableToExcel(tableId, filename) {
    const table = document.getElementById(tableId) || document.querySelector('.table-custom-data') || document.querySelector('table');
    if (!table) {
        alert('No data table found to export.');
        return;
    }

    // Clone table to strip out buttons and actions
    const clone = table.cloneNode(true);
    clone.querySelectorAll('.no-export, .actions, .btn, td a.btn').forEach(el => el.remove());

    const html = `
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head><meta charset="utf-8"><!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Sheet1</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]--></head>
        <body>${clone.outerHTML}</body>
        </html>
    `;

    const blob = new Blob([html], { type: 'application/vnd.ms-excel;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', (filename || 'export') + '.xls');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}
