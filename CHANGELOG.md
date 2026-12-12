# Changelog

## 1.0.4 (2026-12-12)

## 1.0.3 (2026-11-28)

- **Fixed:** partial payments are credited at their fiat value: the share of crypto received times the invoice amount, at the rate locked on the invoice, rounded down to the cent. Before, the amount of crypto received was credited as if it were fiat. A partial payment in a coin worth less than one unit of the invoice currency (such as TRX) could then pay the whole invoice, and one in BTC or ETH credited almost nothing. Update if you accept crypto other than stablecoins.
- The release zip now includes `manifest.json`, which the FOSSBilling extension directory requires, and the Cryptonly icon (`icon.png`) for the directory listing.
