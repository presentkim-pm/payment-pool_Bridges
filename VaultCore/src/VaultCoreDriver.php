<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\paymentbridge\vaultcore;

use Closure;
use Generator;
use pocketmine\Server;
use RoMo\VaultCore\data\asset\Asset;
use RoMo\VaultCore\data\asset\AssetRegistry;
use RoMo\VaultCore\data\exception\VaultException;
use RoMo\VaultCore\data\exception\VaultQueryGreaterThanMaxException;
use RoMo\VaultCore\data\exception\VaultQueryLessThanMinException;
use RoMo\VaultCore\data\exception\VaultQueryOutOfRangeException;
use RoMo\VaultCore\data\Vault;
use RoMo\VaultCore\data\VaultManager;
use RoMo\XuidCore\XuidCore;
use SOFe\AwaitGenerator\Await;
use Throwable;

/**
 * The payment-pool driver protocol (version 1) for VaultCore (RICHMCBE/vaultcore).
 *
 * Every asset is a currency, chosen by its id or its name (`vaultcore.gold`, `vaultcore.골드`); the bare `vaultcore` is
 * the default asset. Assets registered at runtime work as soon as VaultCore knows them. VaultCore keys vaults by XUID,
 * so an account without one is looked up by name with XuidCore. The asset minimum and maximum are checked by
 * VaultCore's own queries, so take() and transfer() are atomic.
 */
final class VaultCoreDriver{
    public const PROTOCOL = 1;
    public const NAME = "vaultcore";

    /** The PaymentError codes of payment-pool */
    private const ERROR_OTHER = 0;
    private const ERROR_INSUFFICIENT_FUNDS = 1;
    private const ERROR_ACCOUNT_NOT_FOUND = 2;
    private const ERROR_AMOUNT_LIMIT = 3;
    private const ERROR_UNAVAILABLE = 4;

    public function getProtocolVersion() : int{
        return self::PROTOCOL;
    }

    public function getName() : string{
        return self::NAME;
    }

    public function isAvailable(?string $currency) : bool{
        return $this->findAsset($currency) !== null;
    }

    /** @return list<string> */
    public function getCurrencies() : array{
        if(!self::isVaultCoreEnabled()){
            return [];
        }
        $currencies = [];
        foreach(AssetRegistry::getInstance()->getAll() as $asset){
            $currencies[] = $asset->getId();
        }
        return $currencies;
    }

    public function getCurrencyName(?string $currency) : string{
        return $this->findAsset($currency)?->getName() ?? (string) $currency;
    }

    public function format(?string $currency, int $amount) : string{
        return $this->findAsset($currency)?->format($amount) ?? (string) $amount;
    }

    /**
     * @param Closure(int|null) : void    $resolve
     * @param Closure(int, string) : void $reject
     */
    public function balance(?string $currency, string $name, ?string $xuid, Closure $resolve, Closure $reject) : void{
        $this->run($currency, $reject, function(Asset $asset) use ($name, $xuid, $resolve) : Generator{
            $vault = yield from self::findVault($name, $xuid);
            $resolve($vault === null ? null : yield from $vault->get($asset->getId()));
        });
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function give(?string $currency, string $name, ?string $xuid, int $amount, ?string $reason, Closure $resolve, Closure $reject) : void{
        $this->run($currency, $reject, function(Asset $asset) use ($name, $xuid, $amount, $reason, $resolve) : Generator{
            $vault = yield from self::vault($name, $xuid);
            yield from $vault->give($asset->getId(), $amount, $reason);
            $resolve();
        });
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function take(?string $currency, string $name, ?string $xuid, int $amount, ?string $reason, Closure $resolve, Closure $reject) : void{
        $this->run($currency, $reject, function(Asset $asset) use ($name, $xuid, $amount, $reason, $resolve) : Generator{
            $vault = yield from self::vault($name, $xuid);
            yield from $vault->take($asset->getId(), $amount, $reason);
            $resolve();
        });
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function transfer(
        ?string $currency,
        string $fromName,
        ?string $fromXuid,
        string $toName,
        ?string $toXuid,
        int $amount,
        ?string $reason,
        Closure $resolve,
        Closure $reject
    ) : void{
        $this->run($currency, $reject, function(Asset $asset) use ($fromName, $fromXuid, $toName, $toXuid, $amount, $reason, $resolve) : Generator{
            $source = yield from self::vault($fromName, $fromXuid);
            $target = yield from self::vault($toName, $toXuid);
            yield from $source->transfer($target, $asset->getId(), $amount, $reason);
            $resolve();
        });
    }

    /**
     * Runs an operation on the asset of a currency, and rejects with the code of what went wrong
     *
     * @param Closure(int, string) : void                       $reject
     * @param Closure(Asset) : Generator<mixed, mixed, mixed, void> $operation
     */
    private function run(?string $currency, Closure $reject, Closure $operation) : void{
        $asset = $this->findAsset($currency);
        if($asset === null){
            $reject(self::ERROR_UNAVAILABLE, "VaultCore is not enabled or has no asset \"$currency\"");
            return;
        }
        Await::g2c($operation($asset), null, static function(Throwable $e) use ($reject) : void{
            $reject(match(true){
                $e instanceof AccountNotFound => self::ERROR_ACCOUNT_NOT_FOUND,
                $e instanceof VaultQueryLessThanMinException => self::ERROR_INSUFFICIENT_FUNDS,
                $e instanceof VaultQueryGreaterThanMaxException, $e instanceof VaultQueryOutOfRangeException => self::ERROR_AMOUNT_LIMIT,
                default => self::ERROR_OTHER
            }, $e->getMessage());
            if(!$e instanceof VaultException && !$e instanceof AccountNotFound){
                Server::getInstance()->getLogger()->logException($e);
            }
        });
    }

    /** The asset of a currency (id or name, case-insensitive), the default asset for null, or null when unknown */
    private function findAsset(?string $currency) : ?Asset{
        if(!self::isVaultCoreEnabled()){
            return null;
        }
        $registry = AssetRegistry::getInstance();
        if($currency === null){
            return $registry->getDefault();
        }
        $asset = $registry->getFrom($currency);
        if($asset !== null){
            return $asset;
        }
        foreach($registry->getAll() as $candidate){
            if(mb_strtolower($candidate->getId()) === $currency || mb_strtolower($candidate->getName()) === $currency){
                return $candidate;
            }
        }
        return null;
    }

    /** @return Generator<mixed, mixed, mixed, Vault> */
    private static function vault(string $name, ?string $xuid) : Generator{
        return (yield from self::findVault($name, $xuid)) ?? throw new AccountNotFound("$name has no VaultCore vault");
    }

    /** @return Generator<mixed, mixed, mixed, Vault|null> */
    private static function findVault(string $name, ?string $xuid) : Generator{
        if($xuid === null){
            [$foundXuid, $foundName] = yield from XuidCore::getInstance()->getDataByPrefix($name);
            if($foundXuid === null || $foundName === null || mb_strtolower($foundName) !== mb_strtolower($name)){
                return null;
            }
            $xuid = (string) $foundXuid;
        }
        return yield from VaultManager::getInstance()->get((int) $xuid);
    }

    private static function isVaultCoreEnabled() : bool{
        return Server::getInstance()->getPluginManager()->getPlugin("VaultCore")?->isEnabled() === true;
    }
}
