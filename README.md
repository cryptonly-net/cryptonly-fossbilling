<img src="https://raw.githubusercontent.com/cryptonly-net/.github/main/profile/assets/header-banner.svg" alt="Cryptonly" width="100%" />

<div align="center">

# Cryptonly for FOSSBilling
[Website](https://cryptonly.net) · [Documentation](https://docs.cryptonly.net/integration/plugins/fossbilling/) · [Contact](https://cryptonly.net/contact)
</div>

Accept crypto payments on FOSSBilling invoices. Customers pay on Cryptonly's hosted checkout, and FOSSBilling marks the invoice paid only after a signed webhook confirms the transfer.

Invoices keep their own currency. When the customer picks a coin, Cryptonly converts the amount due at the live rate. Bitcoin, Ethereum, USDT, USDC and any other asset enabled on your account work without a plugin update.

Cryptonly charges 0.5% per transaction (1.3% for high-risk businesses), with no setup or monthly fees. You can test in the sandbox right away; verify your business to go live.

## Requirements

- FOSSBilling 0.8 or newer. Tested with 0.8.8 and the current development branch.
- A public HTTPS address for your FOSSBilling site. Cryptonly does not follow redirects.
- A [Cryptonly account](https://cryptonly.net) with an API key that has the `currencies.list`, `invoices.create` and `invoices.list` scopes. The key decides which account receives the payments.
- The webhook signing key from the same account's **Security** settings.

## Install

1. Extract the release zip in the FOSSBilling root, so that `library/Payment/Adapter/Cryptonly/Cryptonly.php` exists. The `manifest.json` and `icon.png` at the top of the zip are for the FOSSBilling extension directory; you can delete them after extracting.
2. In the admin area, open **System → Payment Gateways → New Payment Gateway** and install Cryptonly.
3. Enter the API key and the webhook signing key. To keep a saved key, leave its field blank when you save again.
4. Turn on **Enabled**. Turn on **Enable Test Mode** only with sandbox credentials, and leave it off with production ones.

You don't set a webhook URL in the Cryptonly dashboard. The plugin sends it with every invoice.

## How payments are recorded

Cryptonly payments arrive as account credit, and the invoice is paid from that credit.

- **Paid or overpaid:** the amount the customer was asked to pay is credited, and the invoice is paid from credit. If the client's credit grew meanwhile, the rest stays as credit. Crypto sent beyond the amount asked is not kept as extra credit. If the invoice grew after checkout, the payment is credited and the invoice waits for the rest.
- **Partially paid:** the fiat value received (share of crypto received × invoice amount, rounded down to the cent) is credited and the invoice stays unpaid. The next checkout charges only what is left, under a new order ID (`FOSS-12`, then `FOSS-12-2`).
- **Expired, cancelled, failed, created or processing:** nothing is credited. A `paid` webhook that arrives later still counts.
- **Suspended:** nothing is credited.

Coming back from the hosted page does not mark an invoice paid; only the webhook does. Recurring payments aren't supported, so each renewal invoice is paid through a new checkout.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Support

Questions? [Contact our team](https://cryptonly.net/contact/) or write to [support@cryptonly.net](mailto:support@cryptonly.net).

## License

[MIT](LICENSE)
