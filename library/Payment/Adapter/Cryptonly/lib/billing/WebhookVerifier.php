<?php

namespace Cryptonly\Billing;

class WebhookVerifier
{
    const EVENT_INVOICE_STATUS_CHANGED = 'invoice.statusChanged';

    /**
     * @param string $rawBody
     * @param string $signatureHeader
     * @param string $secret
     * @return array{ok:bool,reason?:string,envelope?:array}
     */
    public static function verify($rawBody, $signatureHeader, $secret)
    {
        if (trim((string) $signatureHeader) === '') {
            return array(
                'ok' => false,
                'reason' => 'missing_signature',
            );
        }

        if (trim((string) $secret) === '') {
            return array(
                'ok' => false,
                'reason' => 'missing_secret',
            );
        }

        $expected = hash_hmac('sha256', $rawBody, $secret);

        if (!hash_equals(strtolower($expected), strtolower(trim((string) $signatureHeader)))) {
            return array(
                'ok' => false,
                'reason' => 'invalid_signature',
            );
        }

        $parsed = json_decode($rawBody, true);

        if (JSON_ERROR_NONE !== json_last_error() || !is_array($parsed)) {
            return array(
                'ok' => false,
                'reason' => 'invalid_json',
            );
        }

        if (!isset($parsed['event']) || self::EVENT_INVOICE_STATUS_CHANGED !== $parsed['event']) {
            return array(
                'ok' => false,
                'reason' => 'wrong_event',
            );
        }

        return array(
            'ok' => true,
            'envelope' => $parsed,
        );
    }

    /**
     * @return string[]
     */
    public static function linkBlockedStatuses()
    {
        return array(
            'paid',
            'partially_paid',
            'overpaid',
            'expired',
            'cancelled',
            'failed',
            'suspended',
        );
    }

    /**
     * @return string[]
     */
    public static function checkoutFinalizedStatuses()
    {
        return array(
            'paid',
            'overpaid',
        );
    }

    /**
     * @param string $status
     * @return bool
     */
    public static function isCheckoutFinalized($status)
    {
        return in_array((string) $status, self::checkoutFinalizedStatuses(), true);
    }

    /**
     * @param string $status
     * @return bool
     */
    public static function isPaymentLinkBlocked($status)
    {
        return in_array((string) $status, self::linkBlockedStatuses(), true);
    }

    /**
     * @param string $status
     * @return bool
     */
    public static function invoiceAllowsPayment($status)
    {
        if ((string) $status === '') {
            return true;
        }

        return !self::isPaymentLinkBlocked($status);
    }

    /**
     * @return string
     */
    public static function checkoutFinalizedMessage()
    {
        return 'This invoice already has a finalized Cryptonly payment. Please contact support if you need assistance.';
    }

    /**
     * Fiat currencies the API prices in whole units (fiat_currency.decimal_places = 0).
     */
    const ZERO_DECIMAL_FIATS = array('ISK', 'JPY', 'KRW', 'UGX', 'VND');

    /**
     * @param string $fiatCurrencyCode
     * @return int
     */
    public static function fiatDecimalPlaces($fiatCurrencyCode)
    {
        return in_array(strtoupper((string) $fiatCurrencyCode), self::ZERO_DECIMAL_FIATS, true) ? 0 : 2;
    }

    /**
     * Invoice-fiat value of the crypto received, at the rate locked on the invoice,
     * rounded down to the currency's minor unit. May exceed the invoice amount.
     *
     * cryptoAmountExpected includes the deposit network fee the payer covers. That
     * fee is withheld whatever was sent, so it comes off both sides:
     * (received - fee) / (expected - fee) * amount. A payer-paid processing fee is
     * a share of the amount, so the ratio already accounts for it. The fee is read
     * from the settlement breakdown (amountPaid - netAmount - commissionAmount, all
     * in crypto units).
     *
     * @param array $invoice
     * @return float|null Null when the invoice carries no usable amounts.
     */
    public static function receivedFiatValue(array $invoice)
    {
        $expected = self::number($invoice, 'cryptoAmountExpected');
        $received = self::number($invoice, 'cryptoAmountReceived');
        $amount = self::number($invoice, 'amount');
        $settlement = isset($invoice['settlement']) && is_array($invoice['settlement']) ? $invoice['settlement'] : array();
        $paid = self::number($settlement, 'amountPaid');
        $net = self::number($settlement, 'netAmount');
        $commission = self::number($settlement, 'commissionAmount');

        if ($expected === null || $received === null || $amount === null || $paid === null || $net === null || $commission === null) {
            return null;
        }

        $fee = max(0.0, round($paid - $net - $commission, 12));

        if ($amount <= 0 || $expected - $fee <= 0) {
            return null;
        }

        if ($received <= $fee) {
            return 0.0;
        }

        $scale = pow(10, self::fiatDecimalPlaces(isset($invoice['fiatCurrencyCode']) ? $invoice['fiatCurrencyCode'] : ''));

        // round() first so 0.29 * 100 = 28.999... does not floor to 28.
        return floor(round(($received - $fee) / ($expected - $fee) * $amount * $scale, 6)) / $scale;
    }

    /**
     * Fiat value of a partial payment (see receivedFiatValue), never above the invoice amount.
     *
     * @param array $invoice
     * @return float|null Null when the invoice carries no usable amounts.
     */
    public static function resolvePartialPaymentAmount(array $invoice)
    {
        $value = self::receivedFiatValue($invoice);

        if ($value === null) {
            return null;
        }

        return min((float) $invoice['amount'], $value);
    }

    /**
     * @param array  $row
     * @param string $key
     * @return float|null
     */
    private static function number(array $row, $key)
    {
        return isset($row[$key]) && is_numeric($row[$key]) ? (float) $row[$key] : null;
    }

    /**
     * @param array  $invoice
     * @param string $status
     * @return string
     */
    public static function buildTransactionId(array $invoice, $status)
    {
        $invoiceId = !empty($invoice['id']) ? (string) $invoice['id'] : uniqid('cryptonly-', true);

        if ($status === 'partially_paid') {
            if (!empty($invoice['txHash'])) {
                return $invoiceId . '-partial-' . $invoice['txHash'];
            }

            if (isset($invoice['cryptoAmountReceived'])) {
                return $invoiceId . '-partial-' . $invoice['cryptoAmountReceived'];
            }
        }

        return $invoiceId;
    }
}
