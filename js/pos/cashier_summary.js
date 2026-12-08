const formatKES = (val) => {
    const num = parseFloat(val || 0);
    const sym = window.VCOMMERCE_SYMBOL || window.VCOMMERCE_CURRENCY || 'KES';
    return `${sym} ${num.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
};

function loadCashierSummary() {
    fetch('api/reports/cashier_summary.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const summary = data.data || {};
                console.log('Cashier Summary:', summary);

                const cashEl = document.querySelector('#cashTotal');
                const mpesaEl = document.querySelector('#mpesaTotal');
                const paystackEl = document.querySelector('#paystackTotal');
                const totalEl = document.querySelector('#totalSales');

                if (cashEl) cashEl.textContent = formatKES(summary.cash);
                if (mpesaEl) mpesaEl.textContent = formatKES(summary.mpesa);
                if (paystackEl) paystackEl.textContent = formatKES(summary.paystack);
                if (totalEl) totalEl.textContent = formatKES(summary.total);
            } else {
                console.error('Failed to load summary:', data.message);
            }
        })
        .catch(err => console.error('Fetch error:', err));
}

function loadCashierSalesSummary() {
    fetch('api/reports/cashier_sales_summary.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                const s = data.data || {};

                document.querySelector('#totalSales').textContent = formatKES(s.total_sales);
                document.querySelector('#cashTotal').textContent = formatKES(s.cash);
                document.querySelector('#mpesaTotal').textContent = formatKES(s.mpesa);
                document.querySelector('#paystackTotal').textContent = formatKES(s.paystack);
                document.querySelector('#totalCollected').textContent = formatKES(s.total);
                document.querySelector('#refundTotal').textContent = formatKES(s.refunds);
                document.querySelector('#expenseTotal').textContent = formatKES(s.expenses);

                // Cash in hand = cash - refunds - expenses
                const cashInHand = (s.cash || 0) - (s.refunds || 0) - (s.expenses || 0);
                document.querySelector('#cashInHand').textContent = formatKES(cashInHand);
            }
        })
        .catch(err => console.error('Sales summary error:', err));
}

// Load on page load
document.addEventListener('DOMContentLoaded', () => {
    loadCashierSummary();
    loadCashierSalesSummary();

    // Auto-refresh every 30 seconds for live feel
    setInterval(() => {
        loadCashierSummary();
        loadCashierSalesSummary();
    }, 30000);
});