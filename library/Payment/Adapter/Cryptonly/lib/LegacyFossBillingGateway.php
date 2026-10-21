<?php

namespace Cryptonly\Fossbilling;

/**
 * BillingGateway for FOSSBilling releases up to 0.8.x, which keep invoices and
 * transactions as RedBean models ($di['db']) instead of Doctrine entities.
 */
class LegacyFossBillingGateway implements BillingGateway
{
    /** @var \Pimple\Container */
    private $di;

    public function __construct(\Pimple\Container $di)
    {
        $this->di = $di;
    }

    public function invoice($invoiceId)
    {
        $row = $this->di['mod_service']('Invoice')->toApiArray($this->loadInvoice($invoiceId), true);
        $buyer = isset($row['buyer']) && is_array($row['buyer']) ? $row['buyer'] : array();

        return array(
            'id' => (int) $row['id'],
            'client_id' => (int) $row['client_id'],
            'total' => (float) $row['total'],
            'currency' => (string) $row['currency'],
            'status' => (string) $row['status'],
            'due_at' => isset($row['due_at']) ? (string) $row['due_at'] : null,
            'buyer' => $buyer,
        );
    }

    public function balance($clientId)
    {
        return (float) $this->di['mod_service']('Client')->getClientBalance($this->loadClient($clientId));
    }

    public function addCredit($clientId, $amount, $description, $reference)
    {
        $this->di['mod_service']('Client')->addFunds($this->loadClient($clientId), $amount, $description, array(
            'type' => 'transaction',
            'rel_id' => (string) $reference,
        ));
    }

    public function payWithCredits($invoiceId)
    {
        return (bool) $this->di['mod_service']('Invoice')->payInvoiceWithCredits($this->loadInvoice($invoiceId));
    }

    public function transaction($transactionId)
    {
        $tx = $this->loadTransaction($transactionId);

        return array(
            'invoice_id' => (int) $tx->invoice_id,
            'status' => (string) $tx->status,
            'txn_status' => (string) $tx->txn_status,
            'txn_id' => (string) $tx->txn_id,
        );
    }

    public function updateTransaction($transactionId, array $fields)
    {
        $tx = $this->loadTransaction($transactionId);

        foreach (array('status', 'txn_status', 'txn_id', 'amount', 'currency', 'note') as $field) {
            if (isset($fields[$field])) {
                $tx->{$field} = (string) $fields[$field];
            }
        }

        $tx->updated_at = date('Y-m-d H:i:s');
        $this->di['db']->store($tx);
    }

    public function log($message)
    {
        if (isset($this->di['logger'])) {
            $this->di['logger']->info($message);
        }
    }

    private function loadInvoice($invoiceId)
    {
        $invoice = $this->di['db']->load('Invoice', (int) $invoiceId);

        if (!$invoice instanceof \Model_Invoice) {
            throw new \Payment_Exception('Invoice not found.');
        }

        return $invoice;
    }

    private function loadClient($clientId)
    {
        $client = $this->di['db']->load('Client', (int) $clientId);

        if (!$client instanceof \Model_Client) {
            throw new \Payment_Exception('Client not found.');
        }

        return $client;
    }

    private function loadTransaction($transactionId)
    {
        $tx = $this->di['db']->load('Transaction', (int) $transactionId);

        if (!$tx instanceof \Model_Transaction) {
            throw new \Payment_Exception('Transaction not found.');
        }

        return $tx;
    }
}
