<?php

namespace FOSSBilling\Payment;

/*
 * FOSSBilling releases up to 0.8.x do not ship this interface; newer core
 * authenticates JSON callbacks through it before storing them. On older core
 * the adapter still verifies every webhook in processTransaction().
 */
if (!\interface_exists(JsonWebhookAuthenticatorInterface::class)) {
    interface JsonWebhookAuthenticatorInterface
    {
        public function authenticateJsonWebhook(array $data): void;
    }
}
