# VPOS Refunds System - Advanced Features Documentation

## 🚀 Performance Optimizations for 20K+ Rows

### Database Optimizations

#### 1. **Composite Indexes**
```sql
-- Multi-column index for fastest filtering
CREATE INDEX idx_refunds_tenant_status ON refunds (tenant_id, status);
CREATE INDEX idx_refunds_created_at_desc ON refunds (created_at DESC);
CREATE INDEX idx_refunds_refund_method ON refunds (refund_method);
CREATE INDEX idx_refunds_refund_amount ON refunds (refund_amount);

-- Full-text search index for instant search
ALTER TABLE refunds ADD FULLTEXT INDEX ft_search (order_no, reason, reference, transaction_id);
```

#### 2. **Query Optimization**
- Uses **covering indexes** to avoid table scans
- **Pagination** with LIMIT/OFFSET for efficient data loading
- **Conditional joins** - only joins users table when searching
- **Prepared statements** with bound parameters for security and performance

#### 3. **Server-Side Processing**
- All filtering, searching, and sorting done on database level
- Client receives only the current page data (50 rows by default)
- Supports 10-100 rows per page configuration

### Frontend Optimizations

#### 1. **Debounced Search**
```javascript
// 300ms debounce prevents excessive API calls
searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        currentPage = 1;
        loadRefunds();
    }, 300);
});
```

#### 2. **Smart Pagination**
- Shows max 10 page numbers at a time
- Ellipsis (...) for large page counts
- Jump to first/last page buttons
- Page info display: "Showing 1 to 50 of 20,000 refunds"

#### 3. **Instant Filters**
All filters trigger immediate reload:
- Status filter (pending, approved, completed, rejected)
- Method filter (cash, mpesa, paystack, card, other)
- Date sort (newest/oldest first)
- Date range (from/to dates)

## 🔍 Advanced Search Features

### Multi-Field Search
Searches across:
- Order number
- Refund amount
- Reason
- Reference
- Transaction ID
- Processed by (user name)

### Search Query Example
```
GET /api/sales/fetch_refunds.php?search=ORD-12345&status=pending&method=mpesa&page=1&limit=50
```

## 💳 Paystack Integration for M-Pesa & Refunds

### Configuration

#### 1. **Environment Variables**
```bash
# Add to your .env file or server environment
PAYSTACK_SECRET_KEY=sk_live_your_secret_key
PAYSTACK_PUBLIC_KEY=pk_live_your_public_key
```

#### 2. **Supported Payment Methods**
- **M-Pesa** - Mobile money via Paystack
- **Card** - Debit/Credit cards
- **Paystack** - Direct Paystack payments

### Automated Refund Processing

#### How It Works
1. Customer makes payment via Paystack (M-Pesa/Card)
2. Payment stored with `transaction_id` from Paystack
3. Refund request created and approved
4. System calls Paystack API to process refund
5. Refund automatically completed when Paystack confirms

#### API Endpoint
```javascript
POST /api/sales/process_paystack_refund.php
{
    "refund_id": 123
}
```

#### Response
```json
{
    "status": "success",
    "message": "Refund processed successfully via Paystack",
    "data": {
        "refund_id": 123,
        "paystack_refund_id": "rfnd_xyz123",
        "paystack_status": "pending",
        "amount": 1500.00,
        "currency": "KES"
    }
}
```

### Paystack Functions Available

```php
// Initialize payment
initializePaystackPayment([
    'email' => 'customer@example.com',
    'amount' => 1500,
    'currency' => 'KES',
    'payment_method' => 'mpesa'
]);

// Verify payment
verifyPaystackPayment($reference);

// Process refund
processPaystackRefund([
    'transaction_reference' => 'ref_xyz',
    'amount' => 1500,
    'reason' => 'Customer request'
]);

// Check refund status
getPaystackRefundStatus($refundReference);
```

## 📊 Enhanced Audit Trail

### Payments Table Enhancements

#### New Columns
```sql
is_refund TINYINT(1) DEFAULT 0          -- 1 if this is a refund payment
original_payment_id INT(11)              -- Links to original payment
refund_id INT(11)                        -- Links to refund record
refund_status ENUM('none','partial','full') -- Refund status
```

#### Audit Trail Flow
1. **Original Payment**
   ```
   id: 100
   amount: 1500.00
   method: mpesa
   is_refund: 0
   refund_status: none
   ```

2. **After Refund Completed**
   ```
   Original Payment (id: 100):
   amount: 1500.00
   refund_status: full
   refund_id: 50
   refunded_at: 2025-10-31 10:30:00
   
   Refund Payment (id: 101):
   amount: -1500.00
   method: mpesa
   is_refund: 1
   original_payment_id: 100
   refund_id: 50
   ```

### Refunds Table Enhancements

#### Paystack Tracking Columns
```sql
paystack_refund_id VARCHAR(100)    -- Paystack refund ID
paystack_status VARCHAR(50)        -- Paystack refund status
paystack_response TEXT             -- Full API response
auto_processed TINYINT(1)          -- 1 if auto-processed via Paystack
```

## 🎯 Filter Capabilities

### Status Filter
- All Status
- Pending
- Approved
- Completed
- Rejected

### Method Filter
- All Methods
- Cash
- M-Pesa
- Paystack
- Card
- Other

### Date Filters
- **Sort**: Newest First / Oldest First
- **Date Range**: From Date → To Date

### Combined Filters Example
```
Show all COMPLETED refunds via M-PESA in October 2025:
- Status: completed
- Method: mpesa
- Date From: 2025-10-01
- Date To: 2025-10-31
```

## 📈 Statistics Dashboard

### Real-Time Stats
The API returns summary statistics with every request:

```json
{
    "stats": {
        "total_refunds": 1250,
        "pending_count": 45,
        "approved_count": 23,
        "completed_count": 1150,
        "rejected_count": 32,
        "total_refunded": 2450000.00,
        "total_requested": 2680000.00
    }
}
```

### Display Stats (Optional)
Add these elements to your refunds.php page:

```html
<div class="stats-cards">
    <div class="card">
        <h4 id="pendingCount">0</h4>
        <p>Pending</p>
    </div>
    <div class="card">
        <h4 id="completedCount">0</h4>
        <p>Completed</p>
    </div>
    <div class="card">
        <h4 id="totalRefunded">KES 0</h4>
        <p>Total Refunded</p>
    </div>
</div>
```

## 🔧 Performance Benchmarks

### Expected Performance (20,000 rows)

| Operation | Time | Notes |
|-----------|------|-------|
| Initial Load (50 rows) | < 100ms | With all indexes |
| Search Query | < 150ms | Full-text search |
| Filter Change | < 100ms | Indexed columns |
| Pagination | < 80ms | LIMIT/OFFSET optimized |
| Stats Calculation | < 200ms | Aggregate query |

### Optimization Tips

1. **Run migrations** to add all indexes
2. **Analyze tables** regularly:
   ```sql
   ANALYZE TABLE refunds;
   ANALYZE TABLE payments;
   ```

3. **Monitor slow queries**:
   ```sql
   SET GLOBAL slow_query_log = 'ON';
   SET GLOBAL long_query_time = 1;
   ```

4. **Use connection pooling** for high traffic

## 🔐 Security Features

### 1. **SQL Injection Prevention**
- All queries use prepared statements
- Parameters bound with proper types

### 2. **XSS Protection**
- All output escaped in JavaScript
- HTML entities encoded

### 3. **CSRF Protection**
- Session-based authentication
- Tenant isolation on all queries

### 4. **Password Verification**
- Required for approve/reject/complete actions
- Uses PHP `password_verify()`

## 📱 Mobile Responsiveness

All filters and search work seamlessly on mobile:
- Touch-friendly dropdowns
- Responsive date pickers
- Optimized table scrolling
- Fast load times on 3G/4G

## 🚦 API Response Format

### Success Response
```json
{
    "status": "success",
    "data": [...],
    "pagination": {
        "page": 1,
        "limit": 50,
        "total": 20000,
        "total_pages": 400
    },
    "stats": {...},
    "filters": {
        "search": "ORD-123",
        "status": "pending",
        "method": "mpesa",
        "date_sort": "newest",
        "date_from": "",
        "date_to": ""
    }
}
```

### Error Response
```json
{
    "status": "error",
    "message": "Error description here"
}
```

## 🎓 Best Practices

1. **Always run migrations** before using new features
2. **Configure Paystack keys** in production
3. **Test refunds** in Paystack test mode first
4. **Monitor database** performance with large datasets
5. **Backup database** before major operations
6. **Use date range filters** for better performance on huge datasets

---

**VPOS by Veen Africa**  
Advanced Refunds System v2.0  
Last Updated: 2025-10-31

