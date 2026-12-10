# Third-party notices

This bridge calls the API of **EconomyAPI** by onebone (https://github.com/onebone/EconomyS) and of its forks for
PocketMine-MP 5. It contains no code of EconomyAPI; the class and method signatures in `stubs/economyapi.php` (used only
for static analysis, not shipped in the phar) are taken from it.

EconomyAPI is distributed under the GNU General Public License, version 3. Because this bridge runs together with
EconomyAPI in one server process, it is distributed under the same license, GPL-3.0-or-later: see [LICENSE](LICENSE).
The complete source of the bridge is in the phar itself and at
https://github.com/presentkim-pm/payment-pool_Bridges/tree/main/EconomyAPI.

The plugins that pay through this bridge use the MIT-licensed payment-pool library and talk to the bridge only through
its driver protocol at runtime; they contain no code of the bridge or of EconomyAPI.
