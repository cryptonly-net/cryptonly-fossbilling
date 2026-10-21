<?php

namespace Cryptonly\Billing;

class AccountValidator
{
    /**
     * Confirms the API key can call the merchant API. The key selects the account.
     *
     * @param string         $apiKey
     * @param bool           $sandbox
     * @param bool           $debugLog
     * @param ApiClient|null $client
     * @return string|null
     */
    public static function validate($apiKey, $sandbox = false, $debugLog = false, $client = null)
    {
        $apiKey = trim((string) $apiKey);

        if ($apiKey === '') {
            return null;
        }

        if ($client === null) {
            $client = new ApiClient($apiKey, $sandbox, null, $debugLog);
        }

        $response = $client->listCurrencies();

        if (!$response['ok']) {
            return self::mapApiError($response);
        }

        return null;
    }

    /**
     * @param string $apiKey
     * @param string $webhookSecret
     * @return string|null
     */
    public static function validateWebhookSecret($apiKey, $webhookSecret)
    {
        $apiKey = trim((string) $apiKey);
        $webhookSecret = trim((string) $webhookSecret);

        if ($apiKey === '') {
            return null;
        }

        if ($webhookSecret === '') {
            return 'Webhook Signing Key is required so Cryptonly can confirm payments. '
                . 'Copy it from the account Security settings in the Cryptonly admin.';
        }

        return null;
    }

    /**
     * @param array  $response
     * @param string $accountId
     * @return string|null
     */
    public static function validateListAccountsResponse(array $response, $accountId)
    {
        if (!$response['ok']) {
            return self::mapApiError($response);
        }

        $accounts = isset($response['data']) && is_array($response['data']) ? $response['data'] : array();

        if (!self::accountIdExists($accounts, $accountId)) {
            return 'Account ID not found for this API key.';
        }

        return null;
    }

    /**
     * @param string $value
     * @return bool
     */
    public static function isUuid($value)
    {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            (string) $value
        );
    }

    /**
     * @param array  $accounts
     * @param string $accountId
     * @return bool
     */
    public static function accountIdExists(array $accounts, $accountId)
    {
        $needle = strtolower((string) $accountId);

        foreach ($accounts as $account) {
            if (!is_array($account) || empty($account['id'])) {
                continue;
            }

            if (strtolower((string) $account['id']) === $needle) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{ok:bool,error?:string,status?:int} $response
     * @return string
     */
    public static function mapApiError(array $response)
    {
        $status = isset($response['status']) ? (int) $response['status'] : 0;

        if ($status === 401 || $status === 403) {
            return 'Invalid Cryptonly API key.';
        }

        if ($status === 0 || $status >= 500) {
            return 'Could not reach Cryptonly API. Check sandbox mode and server outbound HTTPS.';
        }

        if (!empty($response['error']) && is_string($response['error'])) {
            return $response['error'];
        }

        return 'Cryptonly API request failed (HTTP ' . $status . ').';
    }
}
