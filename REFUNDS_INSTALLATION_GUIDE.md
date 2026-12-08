# VPOS Refunds System - Installation Guide

## Quick Start

### Step 1: Import Database Schema

**Option A: Using phpMyAdmin**
1. Open phpMyAdmin
2. Select your database
3. Click "Import" tab
4. Choose file: `database/refunds_complete.sql`
5. Click "Go"

**Option B: Using MySQL Command Line**
```bash
mysql -u your_username -p your_database < database/refunds_complete.sql
```

**Option C: Using XAMPP MySQL Console**
```sql
USE your_database_name;
SOURCE f:/Xampp/htdocs/pos/database/refunds_complete.sql;
```

### Step 2: Verify Tables Created

Run this query to verify the refunds table was created:
```sql
DESCRIBE refunds;
```

You should see these columns:
- id
- tenant_id
- payment_id
- order_no
- refund_amount
- refund_method
- reason
- processed_by
- status
- reference
- transaction_id
- approved_at
- approved_by
- rejected_at
- rejected_by
- completed_at
- completed_by
- created_at

### Step 3: Verify Permission Created

```sql
SELECT * FROM permissions WHERE name = 'approve_refunds';
```

### Step 4: Grant Permissions to Roles

The SQL file automatically grants `approve_refunds` permission to roles named:
- owner
- admin
- manager

**To manually grant to a specific role:**
```sql
-- Find your role ID
SELECT id, name FROM roles WHERE tenant_id = YOUR_TENANT_ID;

-- Find the permission ID
SELECT id FROM permissions WHERE name = 'approve_refunds';

-- Grant permission
INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted)
VALUES (YOUR_ROLE_ID, PERMISSION_ID, YOUR_TENANT_ID, 1);
```

### Step 5: Access the Refunds Page

1. Log in to VPOS
2. Navigate to **Sales > Refunds** in the sidebar menu
3. Or use the quick link in the navigation panel

## Testing the System

### Test 1: Create a Refund Request

1. Click "Add Refund" button
2. Fill in the form:
   - **Order Number**: Enter a valid order number from your orders table
   - **Refund Amount**: Enter amount (must not exceed original payment)
   - **Refund Method**: Select cash, mpesa, paystack, card, or other
   - **Transaction ID**: Optional reference
   - **Reason**: Describe why refund is needed
3. Click "Submit Refund Request"
4. Verify refund appears in table with status "PENDING"

### Test 2: Approve a Refund

1. Find a pending refund in the table
2. Click the green checkmark (approve) button
3. Enter your password when prompted
4. Verify status changes to "APPROVED"

### Test 3: Complete a Refund

1. Find an approved refund
2. Click the complete button (blue square icon)
3. Enter your password
4. Verify:
   - Refund status changes to "COMPLETED"
   - Check payments table: `refunded_at` should be set
   - Check orders table: `status` should be 'cancelled'

```sql
-- Verify refund completion
SELECT 
    r.id,
    r.order_no,
    r.status as refund_status,
    p.refunded_at,
    o.status as order_status
FROM refunds r
JOIN payments p ON r.payment_id = p.id
JOIN orders o ON r.order_no = o.order_no
WHERE r.id = YOUR_REFUND_ID;
```

### Test 4: Reject a Refund

1. Find a pending refund
2. Click the red X (reject) button
3. Enter your password
4. Verify status changes to "REJECTED"

### Test 5: Undo a Decision

1. Find an approved or rejected refund
2. Click the undo button (rotate icon)
3. Confirm the action
4. Verify status reverts to "PENDING"

## Troubleshooting

### Issue: "Permission denied" when approving

**Solution:**
```sql
-- Check if user has the permission
SELECT 
    u.name,
    r.name as role_name,
    p.name as permission_name,
    rp.granted
FROM users u
JOIN roles r ON u.role = r.id
LEFT JOIN role_permissions rp ON r.id = rp.role_id
LEFT JOIN permissions p ON rp.permission_id = p.id
WHERE u.id = YOUR_USER_ID
  AND p.name = 'approve_refunds';
```

If no result, grant the permission manually (see Step 4 above).

### Issue: "Order not found" when creating refund

**Solution:**
- Verify the order exists and has a payment:
```sql
SELECT o.order_no, p.id as payment_id, p.amount
FROM orders o
JOIN payments p ON o.order_no = p.order_no
WHERE o.order_no = 'YOUR_ORDER_NO';
```

### Issue: Refunds page not loading

**Solution:**
1. Check browser console for JavaScript errors
2. Verify files exist:
   - `refunds.php`
   - `js/sales/refunds.js`
   - `api/sales/fetch_refunds.php`
   - `api/sales/update_refund_status.php`
3. Check PHP error log

### Issue: "Incorrect password" error

**Solution:**
- The system verifies your current user password
- Make sure you're entering YOUR password, not a special admin password
- Password is verified against the `users` table

## Database Relationships

```
refunds
├── tenant_id → tenants.id
├── payment_id → payments.id
├── order_no → orders.order_no (via payments)
├── processed_by → users.id
├── approved_by → users.id
├── rejected_by → users.id
└── completed_by → users.id

payments
├── order_no → orders.order_no
└── refunded_at (set when refund completed)

orders
└── status (set to 'cancelled' when refund completed)
```

## Security Notes

1. **Password Verification**: All approve/reject/complete actions require password verification
2. **Tenant Isolation**: All queries filter by `tenant_id` - users can only see their own refunds
3. **Audit Trail**: System tracks who approved/rejected/completed each refund with timestamps
4. **Permission-Based**: Only users with `approve_refunds` permission can approve/reject/complete
5. **Transaction Safety**: All database operations use transactions with rollback on errors

## File Structure

```
pos/
├── refunds.php                              # Main refunds page
├── js/
│   └── sales/
│       └── refunds.js                       # Frontend JavaScript
├── api/
│   └── sales/
│       ├── fetch_refunds.php                # Fetch refunds API
│       └── update_refund_status.php         # Update status API
├── actions/
│   └── process_refund.php                   # Create refund API (already existed)
├── database/
│   ├── migrations/
│   │   └── create_refunds_table.sql         # Migration file
│   └── refunds_complete.sql                 # Complete setup SQL
└── REFUNDS_IMPLEMENTATION.md                # Full documentation
```

## Support

If you encounter any issues:
1. Check the browser console for JavaScript errors
2. Check PHP error logs
3. Verify database tables and permissions
4. Review `REFUNDS_IMPLEMENTATION.md` for detailed documentation

---

**VPOS by Veen Africa**  
Version: 1.0  
Last Updated: 2025-10-31

