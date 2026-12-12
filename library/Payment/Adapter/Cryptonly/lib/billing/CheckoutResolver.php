<?php

namespace Cryptonly\Billing;

class CheckoutResolver
{
    const MAX_ATTEMPTS = 20;

    /**
     * @param callable $orderIdForAttempt function(int $attempt): string|null
     * @param callable $fetchByOrderId    function(string $orderId): array
     * @param float|null $amountDue       What the billing panel says is due now; null skips the amount checks.
     * @return array{action:string,orderId?:string,invoice?:array,message?:string}
     */
    public static function resolve(callable $orderIdForAttempt, callable $fetchByOrderId, $amountDue = null)
    {
        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            $orderId = $orderIdForAttempt($attempt);

            if (!is_string($orderId) || $orderId === '') {
                return array(
                    'action' => 'error',
                    'message' => 'Cryptonly order id is too long for these invoices.',
                );
            }

            $response = $fetchByOrderId($orderId);

            if (!empty($response['ok']) && !empty($response['data']) && is_array($response['data'])) {
                $status = isset($response['data']['status']) ? (string) $response['data']['status'] : '';
                $amount = isset($response['data']['amount']) && is_numeric($response['data']['amount'])
                    ? (float) $response['data']['amount']
                    : null;
                $known = $amountDue !== null && $amount !== null;

                // Nothing paid yet, but the amount due changed (a late fee, say): open a new invoice.
                if ($known && $status === 'created' && abs($amount - (float) $amountDue) > 0.0001) {
                    continue;
                }

                if (WebhookVerifier::invoiceAllowsPayment($status)) {
                    return array(
                        'action' => 'redirect',
                        'orderId' => $orderId,
                        'invoice' => $response['data'],
                    );
                }

                // Paid more than is due now: that payment is already on the billing invoice
                // and only a later addition is left. Otherwise its webhook may be pending.
                if (WebhookVerifier::isCheckoutFinalized($status) && !($known && $amount > (float) $amountDue + 0.0001)) {
                    return array(
                        'action' => 'blocked',
                        'message' => WebhookVerifier::checkoutFinalizedMessage(),
                    );
                }

                continue;
            }

            if (self::isNotFound($response)) {
                return array(
                    'action' => 'create',
                    'orderId' => $orderId,
                );
            }

            $message = !empty($response['error']) && is_string($response['error'])
                ? $response['error']
                : 'Unable to load Cryptonly payment status. Please try again later.';

            return array(
                'action' => 'error',
                'message' => $message,
            );
        }

        return array(
            'action' => 'error',
            'message' => 'Too many Cryptonly payment attempts for this invoice. Please contact support.',
        );
    }

    /**
     * @param array{ok?:bool,status?:int} $response
     * @return bool
     */
    public static function isNotFound(array $response)
    {
        if (!empty($response['ok'])) {
            return false;
        }

        return isset($response['status']) && (int) $response['status'] === 404;
    }
}
