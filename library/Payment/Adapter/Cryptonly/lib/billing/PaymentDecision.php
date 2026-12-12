<?php

namespace Cryptonly\Billing;

/**
 * Maps a verified Cryptonly invoice webhook onto a billing transaction.
 * Open invoice rows are the amounts still due.
 */
class PaymentDecision
{
    /**
     * @param array $cryptonlyInvoice
     * @param array<int,array{id:int|string,amount:float|int|string,currency?:string}> $openInvoices
     * @param string|null $gatewayCurrency
     * @return array{action:string,status?:string,amount?:float,applied?:float,credit?:float,settles?:bool,currency?:string,invoices?:array,transaction_id?:string,reason:string}
     *         amount: the payment's value; applied: the part spread over invoices; credit: the rest, for the client's balance; settles: nothing stays due.
     */
    public static function decide(array $cryptonlyInvoice, array $openInvoices, $gatewayCurrency = null)
    {
        $status = isset($cryptonlyInvoice['status']) ? (string) $cryptonlyInvoice['status'] : '';
        $currency = isset($cryptonlyInvoice['fiatCurrencyCode'])
            ? strtoupper((string) $cryptonlyInvoice['fiatCurrencyCode'])
            : '';

        if ($currency === '') {
            return self::ignore('missing_currency');
        }

        if ($gatewayCurrency !== null && $gatewayCurrency !== '' && strtoupper((string) $gatewayCurrency) !== $currency) {
            return self::ignore('currency_mismatch');
        }

        foreach ($openInvoices as $invoice) {
            if (!empty($invoice['currency']) && strtoupper((string) $invoice['currency']) !== $currency) {
                return self::ignore('currency_mismatch');
            }
        }

        if ($status === 'suspended') {
            return array(
                'action' => 'pending',
                'status' => 'pending',
                'reason' => 'suspended',
            );
        }

        if ($status !== 'paid' && $status !== 'overpaid' && $status !== 'partially_paid') {
            return self::ignore($status !== '' ? $status : 'unknown');
        }

        // The value of the payment, recorded in full. Only what is due is applied to
        // the invoices; the rest (the balance dropped meanwhile, or the invoices were
        // already paid) is the client's credit. A full payment counts at the amount
        // asked: crypto sent beyond it is not credited.
        if ($status === 'partially_paid') {
            $value = WebhookVerifier::resolvePartialPaymentAmount($cryptonlyInvoice);

            if ($value === null || $value <= 0) {
                return self::ignore('partial_amount_unavailable');
            }
        } else {
            $value = isset($cryptonlyInvoice['amount']) ? (float) $cryptonlyInvoice['amount'] : 0.0;

            if ($value <= 0) {
                return self::ignore('settlement_shortfall');
            }
        }

        $value = round($value, 2);
        $due = Settlement::sumAmounts($openInvoices);
        $allocated = Settlement::allocate(min($value, $due), $openInvoices);
        $reason = $status;

        // The billing invoices grew after checkout (a late fee, say): the payment
        // is recorded and the rest stays due, as the panels' own gateways do.
        if ($status !== 'partially_paid' && !Settlement::invoiceAmountCoversBalanceDue($due, $value)) {
            $reason = 'paid_short';
        }

        return array(
            'action' => 'approved',
            'status' => 'approved',
            'amount' => $value,
            'applied' => $allocated['amount'],
            'credit' => round($value - $allocated['amount'], 2),
            'settles' => $due - $allocated['amount'] <= 0.0001,
            'currency' => $currency,
            'invoices' => $allocated['invoices'],
            'transaction_id' => WebhookVerifier::buildTransactionId($cryptonlyInvoice, $status),
            'reason' => $reason,
        );
    }

    /**
     * @param string $reason
     * @return array{action:string,reason:string}
     */
    private static function ignore($reason)
    {
        return array(
            'action' => 'ignore',
            'reason' => $reason,
        );
    }
}
