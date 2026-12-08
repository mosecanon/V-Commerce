# Refunds Feature Implementation

## Overview
This document describes the implementation of the Refunds feature for VPOS (Veen Africa POS System). The refunds feature allows authorized users to process, approve, reject, and complete customer refunds with proper workflow and permissions.

## Files Created

### 1. Frontend Files

#### `refunds.php`
- Main refunds management page
- Similar structure to `sales-returns.php`
- Features:
  - Refunds table with pagination
  - Add refund modal
  - Filter options (Status, Refund Method, Date)
  - Action buttons (Approve, Reject, Undo, Complete)

#### `js/sales/refunds.js`
- JavaScript functionality for refunds page
- Key functions:
  - `loadRefunds()` - Fetches and displays refunds with pagination
  - `approveRefund()` - Approves a refund (requires password)
  - `rejectRefund()` - Rejects a refund (requires password)
  - `undoRefund()` - Reverts approval/rejection back to pending
  - `completeRefund()` - Marks refund as completed (requires password)
  - `checkApprovePermission()` - Checks if user has approve_refunds permission

### 2. Backend API Files

#### `api/sales/fetch_refunds.php`
- Fetches refunds with pagination
- Filters by tenant_id
- Returns refund data with user information
- Supports pagination (10-100 records per page)

#### `api/sales/update_refund_status.php`
- Handles status updates: pending, approved, rejected, completed
- Requires password verification for approve/reject/complete actions
- Updates timestamps (approved_at, rejected_at, completed_at)
- Updates payment status to 'refunded' when completed
- Transaction-safe with rollback on errors

#### `actions/process_refund.php` (Already existed)
- Processes new refund requests
- Validates order number and payment
- Prevents over-refunding
- Creates refund record with 'pending' status

### 3. Database Files

#### `database/migrations/create_refunds_table.sql`
- Complete table schema with all necessary columns
- Includes foreign key constraints
- Adds indexes for performance
- Migration-safe (checks for existing columns)

## Database Schema

### Refunds Table Structure
```sql
CREATE TABLE `refunds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tenant_id` int(11) NOT NULL,
  `payment_id` int(11) NOT NULL,
  `order_no` varchar(50) NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL,
  `refund_method` enum('cash','mpesa','paystack','card','other') NOT NULL,
  `reason` text NOT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `status` enum('pending','approved','completed','rejected') DEFAULT 'pending',
  `reference` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
);
```

### Integration with Existing Tables
- **payments table**: Already has `refunded_at` datetime column (updated when refund is completed)
- **orders table**: `status` is set to 'cancelled' when refund is completed
- **users table**: Uses `name` column for user names (not `first_name`)

## Workflow

### 1. Create Refund Request
1. User navigates to Refunds page
2. Clicks "Add Refund" button
3. Fills in form:
   - Order Number (required)
   - Refund Amount (required)
   - Refund Method (cash, mpesa, paystack, card, other)
   - Transaction ID (optional)
   - Reason (required)
4. Submits form
5. Refund created with status = 'pending'

### 2. Approve Refund
1. Authorized user views pending refunds
2. Clicks approve button
3. Enters password for verification
4. Status changes to 'approved'
5. Timestamps: `approved_at` and `approved_by` are set

### 3. Reject Refund
1. Authorized user views pending refunds
2. Clicks reject button
3. Enters password for verification
4. Status changes to 'rejected'
5. Timestamps: `rejected_at` and `rejected_by` are set

### 4. Undo Decision
1. Authorized user views approved/rejected refunds
2. Clicks undo button
3. Confirms action
4. Status reverts to 'pending'
5. All approval/rejection timestamps cleared

### 5. Complete Refund
1. Authorized user views approved refunds
2. Clicks complete button
3. Enters password for verification
4. Status changes to 'completed'
5. Payment `refunded_at` timestamp is set
6. Order status is changed to 'cancelled'
7. Timestamps: `completed_at` and `completed_by` are set

## Permissions

### Required Permission
- **Permission Name**: `approve_refunds`
- **Description**: Can approve or reject refund requests
- **Category**: refunds

### Permission Check
The system checks for `approve_refunds` permission via:
```javascript
api/auth/check_permission.php?permission=approve_refunds
```

Only users with this permission can:
- Approve refunds
- Reject refunds
- Undo refund decisions
- Complete refunds

## Security Features

1. **Password Verification**: All critical actions (approve, reject, complete) require password verification
2. **Tenant Isolation**: All queries filter by `tenant_id` to ensure data isolation
3. **Transaction Safety**: Database operations use transactions with rollback on errors
4. **Permission-Based Access**: Actions are restricted based on user permissions
5. **Audit Trail**: Tracks who approved/rejected/completed each refund with timestamps

## Navigation Updates

### Menu Items Added
1. **Sidebar Menu**: 
   - Location: Sales section
   - Link: `refunds.php`
   - Icon: `ti-cash-refund`
   - Label: "Refunds"

2. **Quick Links**:
   - Added to quick access panel
   - Icon: `ti-cash-refund`
   - Label: "Refunds"

## Installation Steps

1. **Run Database Migration**:
   ```sql
   -- Execute the complete SQL file
   source database/refunds_complete.sql
   ```

   Or import via phpMyAdmin/MySQL client

2. **Grant Permissions**:
   ```sql
   -- Assign approve_refunds permission to appropriate roles
   INSERT INTO role_permissions (role_id, permission_id, tenant_id, granted)
   SELECT role_id, 
          (SELECT id FROM permissions WHERE name = 'approve_refunds'),
          tenant_id,
          1
   FROM roles WHERE role_name IN ('Admin', 'Manager');
   ```

3. **Clear Cache** (if applicable):
   - Clear browser cache
   - Restart PHP session if needed

## Testing Checklist

- [ ] Create a new refund request
- [ ] Verify refund appears in table
- [ ] Test approve action with correct password
- [ ] Test approve action with incorrect password
- [ ] Test reject action
- [ ] Test undo action
- [ ] Test complete action
- [ ] Verify payment status updates to 'refunded'
- [ ] Test pagination
- [ ] Test permission-based access control
- [ ] Verify audit trail (timestamps and user IDs)

## Future Enhancements

1. **Email Notifications**: Send email when refund is approved/rejected/completed
2. **Refund Reports**: Generate reports on refunds by date, method, status
3. **Partial Refunds**: Support multiple partial refunds for a single order
4. **Refund History**: Show complete history of status changes
5. **Export Functionality**: Export refunds to PDF/Excel
6. **Advanced Filters**: Filter by date range, amount range, user
7. **Bulk Actions**: Approve/reject multiple refunds at once

## Support

For issues or questions regarding the refunds feature, contact:
- **Developer**: Veen Africa Development Team
- **System**: VPOS (Veen Africa POS System)

---

**Version**: 1.0  
**Last Updated**: 2025-10-31  
**Status**: Production Ready

