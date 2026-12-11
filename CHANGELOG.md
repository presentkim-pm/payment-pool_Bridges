# Changelog

## 1.0.1

### ✨ Features
- `PaymentPoolEconomyAPI`: EconomyAPI forks for PocketMine-MP 5 as `economyapi` (GPL-3.0, like EconomyAPI), built and
  released with the other bridges.

### 📝 Documentation
- Every bridge has its own `LICENSE` (and `LICENSE-THIRD-PARTY.md` for the economy plugin it calls), packed into its phar.
- The library is called payment-pool in the README, the plugin descriptions and the docblocks.

## 1.0.0

Bridge plugins for payment-pool 2.0 (driver protocol version 1), replacing the provider scripts of PaymentPool 1.

### ✨ Features
- `PaymentPoolVaultCore`: VaultCore assets as `vaultcore` and `vaultcore.<asset>`.
- `PaymentPoolBedrockEconomy`: BedrockEconomy 4.x as `bedrockeconomy`.

### ⚠️ Breaking changes
- The provider scripts for PocketMine-MP 3 and 4 (Coin, EconomyAPI, MultiEconomy, PointAPI, SCash, TacoEco) are removed.
