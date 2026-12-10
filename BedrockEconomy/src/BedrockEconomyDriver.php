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

namespace kim\present\paymentbridge\bedrockeconomy;

use Closure;
use cooldogedev\BedrockEconomy\api\BedrockEconomyAPI;
use cooldogedev\BedrockEconomy\BedrockEconomy;
use cooldogedev\BedrockEconomy\database\exception\InsufficientFundsException;
use cooldogedev\BedrockEconomy\database\exception\RecordNotFoundException;
use pocketmine\Server;
use Throwable;

/**
 * The payment-pool driver protocol (version 1) for BedrockEconomy 4.x (cooldogepm/BedrockEconomy).
 *
 * BedrockEconomy has a single currency, used with the bare id `bedrockeconomy`. Amounts are whole units: the decimal
 * part of a balance is neither read nor changed. Accounts are found by XUID or name, so an account without a XUID works.
 *
 * When another plugin cancels BedrockEconomy's TransactionSubmitEvent, BedrockEconomy calls neither callback, so the
 * payment never finishes: payment-pool users who allow that should wrap the payment in a timeout.
 */
final class BedrockEconomyDriver{
    public const PROTOCOL = 1;
    public const NAME = "bedrockeconomy";

    /** The PaymentError codes of payment-pool */
    private const ERROR_OTHER = 0;
    private const ERROR_INSUFFICIENT_FUNDS = 1;
    private const ERROR_ACCOUNT_NOT_FOUND = 2;
    private const ERROR_UNAVAILABLE = 4;

    public function getProtocolVersion() : int{
        return self::PROTOCOL;
    }

    public function getName() : string{
        return self::NAME;
    }

    public function isAvailable(?string $currency) : bool{
        return $currency === null
            && Server::getInstance()->getPluginManager()->getPlugin("BedrockEconomy")?->isEnabled() === true
            && BedrockEconomy::getInstance()->isReady();
    }

    /** @return list<string> */
    public function getCurrencies() : array{
        return [];
    }

    public function getCurrencyName(?string $currency) : string{
        return BedrockEconomy::getInstance()->getCurrency()->name;
    }

    public function format(?string $currency, int $amount) : string{
        return BedrockEconomy::getInstance()->getCurrency()->formatter->format($amount, 0);
    }

    /**
     * @param Closure(int|null) : void    $resolve
     * @param Closure(int, string) : void $reject
     */
    public function balance(?string $currency, string $name, ?string $xuid, Closure $resolve, Closure $reject) : void{
        if(!$this->check($currency, $reject)){
            return;
        }
        BedrockEconomyAPI::CLOSURE()->get(
            $xuid ?? "",
            $name,
            static function(mixed $result) use ($resolve) : void{
                $amount = is_array($result) ? ($result["amount"] ?? null) : null;
                $resolve(is_int($amount) ? $amount : null);
            },
            static function(Throwable $e) use ($resolve, $reject) : void{
                if($e instanceof RecordNotFoundException){
                    $resolve(null);
                }else{
                    self::fail($reject, $e);
                }
            }
        );
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function give(?string $currency, string $name, ?string $xuid, int $amount, ?string $reason, Closure $resolve, Closure $reject) : void{
        if($this->check($currency, $reject)){
            BedrockEconomyAPI::CLOSURE()->add($xuid ?? "", $name, $amount, 0, self::done($resolve), self::failure($reject));
        }
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function take(?string $currency, string $name, ?string $xuid, int $amount, ?string $reason, Closure $resolve, Closure $reject) : void{
        if($this->check($currency, $reject)){
            BedrockEconomyAPI::CLOSURE()->subtract($xuid ?? "", $name, $amount, 0, self::done($resolve), self::failure($reject));
        }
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
        if($this->check($currency, $reject)){
            BedrockEconomyAPI::CLOSURE()->transfer(
                ["xuid" => $fromXuid ?? "", "username" => $fromName],
                ["xuid" => $toXuid ?? "", "username" => $toName],
                $amount,
                0,
                self::done($resolve),
                self::failure($reject)
            );
        }
    }

    /** @param Closure(int, string) : void $reject */
    private function check(?string $currency, Closure $reject) : bool{
        if($this->isAvailable($currency)){
            return true;
        }
        $reject(self::ERROR_UNAVAILABLE, "BedrockEconomy is not ready or \"$currency\" is not its currency");
        return false;
    }

    /**
     * @param Closure() : void $resolve
     *
     * @return Closure(mixed) : void
     */
    private static function done(Closure $resolve) : Closure{
        return static function(mixed $result) use ($resolve) : void{
            $resolve();
        };
    }

    /**
     * @param Closure(int, string) : void $reject
     *
     * @return Closure(Throwable) : void
     */
    private static function failure(Closure $reject) : Closure{
        return static function(Throwable $e) use ($reject) : void{
            self::fail($reject, $e);
        };
    }

    /** @param Closure(int, string) : void $reject */
    private static function fail(Closure $reject, Throwable $e) : void{
        $reject(match(true){
            $e instanceof InsufficientFundsException => self::ERROR_INSUFFICIENT_FUNDS,
            $e instanceof RecordNotFoundException => self::ERROR_ACCOUNT_NOT_FOUND,
            default => self::ERROR_OTHER
        }, $e->getMessage());
    }
}
