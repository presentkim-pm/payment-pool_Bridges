<!-- PROJECT BADGES -->
<div align="center">

[![CI][ci-badge]][ci-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/payment-pool_Bridges/main/assets/icon.png" alt="Logo" width="80" height="80"/>
  <h3>payment-pool Bridges</h3>
  <p align="center">
    Plugins that connect economy plugins to <a href="https://github.com/presentkim-pm/payment-pool">payment-pool</a>, for axolotl-pm/PocketMine-MP

[Releases][releases-url] · [Changelog](CHANGELOG.md) · [Report a bug][issues-url] · [Request a bridge][issues-url]

  </p>
</div>

-----

## 🌟 What is this?

[payment-pool][payment-pool-url] is a library that plugins (shops, lands, virtual chests...) use to take and give
money. It knows no economy plugin by itself: each economy plugin is connected by a small **bridge plugin** from this
repository. Install the bridge of your economy plugin next to it, and every plugin that uses payment-pool can pay with it.

A bridge is a separate plugin on purpose: it is the only code that talks to the economy plugin, so the license of the
economy plugin stays in the bridge and never reaches the phars of the plugins that pay.

| Bridge                      | Economy plugin                                                  | Payment ids                                  |
|-----------------------------|-----------------------------------------------------------------|----------------------------------------------|
| `PaymentPoolVaultCore`      | [VaultCore](https://github.com/RICHMCBE/vaultcore) (needs XuidCore) | `vaultcore` (default asset), `vaultcore.<asset id or name>` |
| `PaymentPoolBedrockEconomy` | [BedrockEconomy](https://github.com/cooldogepm/BedrockEconomy) 4.x | `bedrockeconomy`                             |
| `PaymentPoolEconomyAPI`     | [EconomyAPI](https://github.com/onebone/EconomyS) and its PocketMine-MP 5 forks | `economyapi`                    |

-----

## 📦 Installation

1. Download the phar of the bridge from the [releases][releases-url].
2. Put it in the `plugins` folder next to the economy plugin, and restart the server.
3. In the config of the plugin that pays, set the payment id, for example `payment: "vaultcore.gold"`.

| Requirement | Version                                                           |
|-------------|-------------------------------------------------------------------|
| Server      | [axolotl-pm/PocketMine-MP][axolotl-url] (fork of PocketMine-MP 5) |
| PHP         | **8.4** or newer                                                  |

### Notes per economy plugin

- **VaultCore** : every asset is a currency, by its id or its name (`vaultcore.gold` or `vaultcore.골드`), and assets
  registered at runtime work right away. Vaults are keyed by XUID, so an offline player given only by name is looked
  up with XuidCore. VaultCore checks the asset minimum and maximum itself, so a payment that would go below the
  minimum fails as "insufficient funds" and changes nothing. Balances are shared between servers the way VaultCore
  shares them (MySQL and StarGate).
- **BedrockEconomy** : amounts are whole units; the decimal part of a balance is left untouched. If another plugin
  cancels BedrockEconomy's `TransactionSubmitEvent`, BedrockEconomy never answers and the payment does not finish.
- **EconomyAPI** : the original EconomyAPI has no PocketMine-MP 5 release; the bridge works with the forks that keep its
  API (`myMoney()`, `addMoney()`, `reduceMoney()`). Amounts are whole units, a balance with a fraction is rounded down.
  EconomyAPI has no transfer, so the bridge reduces one account and adds to the other in the same tick, and gives the
  money back if the second step fails.

-----

## 🔌 Writing a bridge

A bridge is a plugin whose main class has a public `getPaymentDrivers()` method returning driver objects. A driver has
the methods of the [`PaymentDriver`](https://github.com/presentkim-pm/payment-pool/blob/main/src/kim/present/paymentpool/PaymentDriver.php)
protocol; it does not need payment-pool itself. The two bridges here are complete examples. Pull requests for other
economy plugins are welcome; give a bridge the license its economy plugin requires.

-----

## 📜 License

Each bridge carries its own license file, which is also packed into its phar:

| Bridge           | License                                          | Notices                                                                |
|------------------|--------------------------------------------------|------------------------------------------------------------------------|
| VaultCore        | MIT, [VaultCore/LICENSE](VaultCore/LICENSE)       |                                                                        |
| BedrockEconomy   | MIT, [BedrockEconomy/LICENSE](BedrockEconomy/LICENSE) | [BedrockEconomy (MIT)](BedrockEconomy/LICENSE-THIRD-PARTY.md)     |
| EconomyAPI       | GPL-3.0-or-later, [EconomyAPI/LICENSE](EconomyAPI/LICENSE) | [EconomyAPI (GPL-3.0)](EconomyAPI/LICENSE-THIRD-PARTY.md)    |

The EconomyAPI bridge follows EconomyAPI's GPL-3.0; its license stays in that bridge and does not reach the plugins that
pay through it. Everything else in this repository is under the MIT License, see [LICENSE][license-url]. The phar of the
VaultCore bridge also bundles await-generator, whose license the builder adds under `licenses/`.

The provider scripts of PaymentPool 1 (PocketMine-MP 3 and 4) are kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/payment-pool_Bridges/tree/legacy/pmmp-5.44) branch.

-----

[ci-badge]: https://img.shields.io/github/actions/workflow/status/presentkim-pm/payment-pool_Bridges/ci.yml?branch=main&style=for-the-badge

[ci-url]: https://github.com/presentkim-pm/payment-pool_Bridges/actions/workflows/ci.yml

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/payment-pool_Bridges.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/payment-pool_Bridges.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/payment-pool_Bridges/stargazers

[issues-url]: https://github.com/presentkim-pm/payment-pool_Bridges/issues

[releases-url]: https://github.com/presentkim-pm/payment-pool_Bridges/releases

[license-url]: https://github.com/presentkim-pm/payment-pool_Bridges/blob/main/LICENSE

[payment-pool-url]: https://github.com/presentkim-pm/payment-pool

[axolotl-url]: https://github.com/axolotl-pm/PocketMine-MP
