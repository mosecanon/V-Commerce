# Paystack Refund Integration - Complete Flow

## 🔄 How Paystack Refunds Work in VPOS

### Overview
Paystack refunds are **automatically processed** for payments made via M-Pesa, Paystack, or Card. The system calls Paystack API to initiate the refund and tracks the status.

---

## 📍 Where Paystack Refunds Are Initiated

### **Page:** `refunds.php`
### **When:** After a refund is **approved** and ready to be completed

---

## 🎯 Complete Refund Workflow

### **Step 1: Create Refund Request**
**Page:** `refunds.php`  
**Action:** Admin clicks "Add Refund" button

```
1. Fill refund form:
   - Order Number
   - Refund Amount
   - Refund Method (Cash/M-Pesa/Paystack/Card)
   - Reason
   
2. Submit form → Status: PENDING
```

---

### **Step 2: Approve Refund**
**Page:** `refunds.php`  
**Action:** Admin clicks "Approve" button (green checkmark icon)

**JavaScript:** `js/sales/refunds.js` line 362
```javascript
function approveRefund(id) {
    const password = prompt("Enter your password to approve this refund:");
    if (!password) return;
    updateRefundStatus(id, 'approved', password);
}
```

**API:** `api/sales/update_refund_status.php`
- Verifies password
- Updates status to 'approved'
- Sets `approved_at` and `approved_by`

**Result:** Status changes to **APPROVED**

---

### **Step 3: Process Refund (TWO OPTIONS)**

After approval, the refund row shows **TWO buttons**:

#### **Option A: Automatic Paystack Processing** ⚡ (Lightning Icon)
**Shown for:** M-Pesa, Paystack, Card refunds  
**JavaScript:** `js/sales/refunds.js` line 173-189

```javascript
// Check if refund method supports Paystack
const supportsPaystack = ['mpesa', 'paystack', 'card'].includes(r.refund_method.toLowerCase());

if (supportsPaystack) {
    // Show Paystack auto-process button (Lightning icon)
    actions += `<a class="me-2 p-2 d-flex align-items-center border rounded text-success" href="#"
                 onclick="processPaystackRefund(${r.id}, '${r.refund_method}')" title="Process via Paystack">
                 <i data-feather="zap"></i></a>`;
}
```

**When clicked:**
1. Shows confirmation dialog
2. Prompts for password
3. Calls `api/sales/process_paystack_refund.php`
4. Paystack API processes refund
5. Status → **COMPLETED**

#### **Option B: Manual Completion** ✅ (Checkbox Icon)
**Shown for:** ALL refund methods  
**JavaScript:** `js/sales/refunds.js` line 396-401

```javascript
function completeRefund(id) {
    const password = prompt("Enter your password to mark this refund as completed (Manual):");
    if (!password) return;
    updateRefundStatus(id, "completed", password);
}
```

**When clicked:**
1. Prompts for password
2. Calls `api/sales/update_refund_status.php`
3. Marks refund as completed (no Paystack API call)
4. Status → **COMPLETED**

---

## ⚡ Paystack Automatic Refund Process

### **Function:** `processPaystackRefund(id, method)`
**File:** `js/sales/refunds.js` lines 403-438

### **Flow:**

```javascript
1. User clicks Lightning icon (⚡)
   ↓
2. Confirmation dialog shows:
   "Process this refund automatically via Paystack?
    Method: MPESA
    This will:
    1. Call Paystack API to process the refund
    2. Update payment and order status
    3. Mark refund as completed"
   ↓
3. User confirms → Password prompt
   ↓
4. AJAX call to api/sales/process_paystack_refund.php
   {
       refund_id: 123,
       password: "user_password"
   }
   ↓
5. Backend processes refund via Paystack API
   ↓
6. Success response:
   {
       status: "success",
       data: {
           refund_id: 123,
           paystack_refund_id: "rfnd_xyz123",
           paystack_status: "pending",
           amount: 1500.00,
           currency: "KES"
       }
   }
   ↓
7. Toast notification: "Refund processed successfully via Paystack!"
   ↓
8. Table reloads with updated status
```

---

## 🔧 Backend Processing

### **File:** `api/sales/process_paystack_refund.php`

### **Process:**

```php
1. Verify user password ✅
   ↓
2. Fetch refund details + original payment info
   - Get payment.transaction_id (Paystack reference)
   - Get refund amount, method, reason
   ↓
3. Validate refund method supports Paystack
   - Must be: mpesa, paystack, or card
   - Must have Paystack transaction_id
   ↓
4. Call Paystack API
   POST https://api.paystack.co/refund
   {
       "transaction": "ref_xyz123",
       "amount": 150000, // in kobo (1500 * 100)
       "currency": "KES",
       "customer_note": "Refund processed",
       "merchant_note": "VPOS Refund #123"
   }
   ↓
5. Paystack responds:
   {
       "status": true,
       "message": "Refund has been queued for processing",
       "data": {
           "id": "rfnd_xyz123",
           "status": "pending",
           "amount": 150000
       }
   }
   ↓
6. Update refunds table:
   - status = 'completed'
   - completed_at = NOW()
   - completed_by = user_id
   - paystack_refund_id = 'rfnd_xyz123'
   - paystack_status = 'pending'
   - paystack_response = {full JSON}
   - auto_processed = 1
   ↓
7. Update payments table:
   - refund_status = 'full'
   - refund_id = 123
   - refunded_at = NOW()
   ↓
8. Update orders table:
   - status = 'cancelled'
   ↓
9. Create refund payment record (audit trail):
   - amount = -1500.00 (negative)
   - is_refund = 1
   - original_payment_id = 100
   - refund_id = 123
   ↓
10. Commit transaction ✅
```

---

## 🎨 UI Elements

### **Refunds Table Row (Approved Status)**

```html
<tr>
    <td>ORD-12345</td>
    <td>2025-10-31</td>
    <td>KES 1,500.00</td>
    <td>M-PESA</td>
    <td>Customer request</td>
    <td><span class="badge badge-warning">APPROVED</span></td>
    <td>John Doe</td>
    <td>
        <!-- ⚡ Paystack Auto-Process Button (for mpesa/paystack/card) -->
        <a class="me-2 p-2 border rounded text-success" 
           onclick="processPaystackRefund(123, 'mpesa')" 
           title="Process via Paystack">
            <i data-feather="zap"></i>
        </a>
        
        <!-- ✅ Manual Complete Button (for all methods) -->
        <a class="p-2 border rounded text-primary" 
           onclick="completeRefund(123)" 
           title="Mark as completed (Manual)">
            <i data-feather="check-square"></i>
        </a>
    </td>
</tr>
```

---

## 📊 Database Changes After Paystack Refund

### **Before Refund:**
```sql
-- refunds table
id: 123
status: 'approved'
paystack_refund_id: NULL
auto_processed: 0

-- payments table (id: 100)
amount: 1500.00
refund_status: 'none'
refunded_at: NULL

-- orders table
status: 'paid'
```

### **After Paystack Refund:**
```sql
-- refunds table
id: 123
status: 'completed'
completed_at: '2025-10-31 14:30:00'
completed_by: 5
paystack_refund_id: 'rfnd_xyz123'
paystack_status: 'pending'
paystack_response: '{"id":"rfnd_xyz123","status":"pending",...}'
auto_processed: 1

-- payments table (id: 100)
amount: 1500.00
refund_status: 'full'
refund_id: 123
refunded_at: '2025-10-31 14:30:00'

-- payments table (id: 101 - NEW REFUND RECORD)
amount: -1500.00
is_refund: 1
original_payment_id: 100
refund_id: 123
method: 'mpesa'
reference: 'REFUND_123'

-- orders table
status: 'cancelled'
```

---

## 🔐 Security Features

1. **Password Verification** - Required for both approve and process actions
2. **Permission Check** - User must have `approve_refunds` permission
3. **Tenant Isolation** - All queries filter by `tenant_id`
4. **Transaction Safety** - Database transactions ensure atomicity
5. **API Authentication** - Paystack secret key used for server-side calls

---

## 🚨 Error Handling

### **Common Errors:**

1. **"Original payment does not have a Paystack transaction reference"**
   - **Cause:** Payment was made via cash, not Paystack
   - **Solution:** Use manual completion instead

2. **"Paystack refund failed: Invalid transaction reference"**
   - **Cause:** Transaction ID doesn't exist in Paystack
   - **Solution:** Verify payment was actually processed via Paystack

3. **"This refund method does not support automatic processing"**
   - **Cause:** Refund method is 'cash' or 'other'
   - **Solution:** Use manual completion

4. **"Incorrect password"**
   - **Cause:** Wrong password entered
   - **Solution:** Re-enter correct password

---

## 📝 Testing Checklist

### **Test Paystack Refund Flow:**

1. ✅ Create order via POS with M-Pesa payment
2. ✅ Verify payment has `transaction_id` in database
3. ✅ Create refund request for that order
4. ✅ Approve refund (enter password)
5. ✅ Verify Lightning icon (⚡) appears
6. ✅ Click Lightning icon
7. ✅ Confirm dialog → Enter password
8. ✅ Check browser console for API response
9. ✅ Verify refund status = 'completed'
10. ✅ Check `paystack_refund_id` is populated
11. ✅ Verify payment `refund_status` = 'full'
12. ✅ Verify order `status` = 'cancelled'
13. ✅ Check new refund payment record exists (negative amount)

---

## 🎓 Key Differences: Auto vs Manual

| Feature | Paystack Auto | Manual Complete |
|---------|---------------|-----------------|
| **Icon** | ⚡ Lightning | ✅ Checkbox |
| **Methods** | mpesa, paystack, card | All methods |
| **API Call** | Yes (Paystack API) | No |
| **Refund Processing** | Automatic via Paystack | Manual by admin |
| **Paystack Fields** | Populated | NULL |
| **auto_processed** | 1 | 0 |
| **Use Case** | Digital payments | Cash refunds |

---

## 🔗 File References

| File | Purpose | Lines |
|------|---------|-------|
| `refunds.php` | Refunds page UI | - |
| `js/sales/refunds.js` | Frontend logic | 173-189, 403-438 |
| `api/sales/process_paystack_refund.php` | Paystack API integration | All |
| `api/sales/update_refund_status.php` | Manual completion | 86-133 |
| `api/payments/paystack_config.php` | Paystack SDK | All |

---

**VPOS by Veen Africa**  
Paystack Refund Integration Guide  
Last Updated: 2025-10-31

