# Changelog

## 1.0.0

Bridge plugins for payment-pool 2.0 (driver protocol version 1), replacing the provider scripts of PaymentPool 1.

### ✨ Features
- `PaymentPoolVaultCore`: VaultCore assets as `vaultcore` and `vaultcore.<asset>`.
- `PaymentPoolBedrockEconomy`: BedrockEconomy 4.x as `bedrockeconomy`.
- `PaymentPoolEconomyAPI`: EconomyAPI forks for PocketMine-MP 5 as `economyapi` (GPL-3.0, like EconomyAPI).

### ⚠️ Breaking changes
- The provider scripts for PocketMine-MP 3 and 4 (Coin, EconomyAPI, MultiEconomy, PointAPI, SCash, TacoEco) are removed.
