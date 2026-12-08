<?php
namespace Vpay\Core;

class VpayConfig {
    // Payment modes
    const MODE_MANAGED = 'managed';
    const MODE_RECORDED = 'recorded';
    
    // Payment methods
    const METHOD_CASH = 'cash';
    const METHOD_MPESA = 'mpesa';
    const METHOD_CARD = 'card';
    const METHOD_BANK = 'bank';
    
    // Intent statuses
    const STATUS_CREATED = 'created';
    const STATUS_PENDING = 'pending';
    const STATUS_PROCESSING = 'processing';
    const STATUS_COMPLETED = 'completed';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';
    
    // Ledger entry types
    const LEDGER_CUSTOMER_DEBIT = 'customer_debit';
    const LEDGER_MERCHANT_CREDIT_PENDING = 'merchant_credit_pending';
    const LEDGER_MERCHANT_CREDIT_SETTLED = 'merchant_credit_settled';
    const LEDGER_SETTLEMENT_FAILURE = 'settlement_failure';
    const LEDGER_REVERSAL = 'reversal';
    const LEDGER_CASH_PAYMENT = 'cash_payment';
    const LEDGER_EXTERNAL_RECORDED = 'external_recorded';
    
    // Settlement profiles
    const SETTLEMENT_INSTANT = 'instant';
    const SETTLEMENT_NEAR_INSTANT = 'near_instant';
    const SETTLEMENT_T_PLUS_1 = 't_plus_1';
    const SETTLEMENT_T_PLUS_7 = 't_plus_7';
    const SETTLEMENT_DISABLED = 'disabled';
    
    // API Timeouts
    const DARAJA_TIMEOUT = 30;
    const INTENT_EXPIRY_MINUTES = 15;
    
    // Idempotency
    public static function generateReference($prefix = 'INT'): string {
        return $prefix . '_' . time() . '_' . bin2hex(random_bytes(4));
    }
    
    public static function generateLedgerReference(): string {
        return 'LED_' . date('Ymd') . '_' . bin2hex(random_bytes(6));
    }
}