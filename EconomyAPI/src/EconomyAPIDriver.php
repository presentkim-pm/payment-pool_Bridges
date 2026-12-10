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
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://www.gnu.org/licenses/gpl-3.0 GPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\paymentbridge\economyapi;

use Closure;
use onebone\economyapi\EconomyAPI;
use pocketmine\Server;

/**
 * The payment-pool driver protocol (version 1) for EconomyAPI (onebone/EconomyS) and its PocketMine-MP 5 forks.
 *
 * Only the calls that every EconomyAPI version shares are used: myMoney(), addMoney(), reduceMoney() and
 * getMonetaryUnit() with the player name and the amount. EconomyAPI is synchronous, so every operation answers at once.
 * Amounts are whole units: a balance with a fraction is rounded down when read.
 *
 * EconomyAPI has no transfer: the amount is reduced from one account and added to the other, and given back when the
 * second step fails, which is atomic within the tick since nothing else runs in between.
 *
 * This bridge is licensed under GPL-3.0 like EconomyAPI, so that EconomyAPI's license stays inside it.
 */
final class EconomyAPIDriver{
    public const PROTOCOL = 1;
    public const NAME = "economyapi";

    /** The PaymentError codes of payment-pool */
    private const ERROR_OTHER = 0;
    private const ERROR_INSUFFICIENT_FUNDS = 1;
    private const ERROR_ACCOUNT_NOT_FOUND = 2;
    private const ERROR_UNAVAILABLE = 4;

    /** The return codes of EconomyAPI */
    private const RET_NO_ACCOUNT = -3;
    private const RET_INVALID = 0;
    private const RET_SUCCESS = 1;

    public function getProtocolVersion() : int{
        return self::PROTOCOL;
    }

    public function getName() : string{
        return self::NAME;
    }

    public function isAvailable(?string $currency) : bool{
        return $currency === null && Server::getInstance()->getPluginManager()->getPlugin("EconomyAPI")?->isEnabled() === true;
    }

    /** @return list<string> */
    public function getCurrencies() : array{
        return [];
    }

    public function getCurrencyName(?string $currency) : string{
        return EconomyAPI::getInstance()->getMonetaryUnit();
    }

    public function format(?string $currency, int $amount) : string{
        return EconomyAPI::getInstance()->getMonetaryUnit() . number_format($amount);
    }

    /**
     * @param Closure(int|null) : void    $resolve
     * @param Closure(int, string) : void $reject
     */
    public function balance(?string $currency, string $name, ?string $xuid, Closure $resolve, Closure $reject) : void{
        if($this->check($currency, $reject)){
            $money = EconomyAPI::getInstance()->myMoney($name);
            $resolve(is_int($money) || is_float($money) ? (int) floor($money) : null);
        }
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function give(?string $currency, string $name, ?string $xuid, int $amount, ?string $reason, Closure $resolve, Closure $reject) : void{
        if($this->check($currency, $reject)){
            self::answer(EconomyAPI::getInstance()->addMoney($name, $amount), $name, $resolve, $reject);
        }
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    public function take(?string $currency, string $name, ?string $xuid, int $amount, ?string $reason, Closure $resolve, Closure $reject) : void{
        if($this->check($currency, $reject)){
            self::answer(self::reduce($name, $amount), $name, $resolve, $reject);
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
        if(!$this->check($currency, $reject)){
            return;
        }
        $api = EconomyAPI::getInstance();
        if(!$api->accountExists($toName)){
            $reject(self::ERROR_ACCOUNT_NOT_FOUND, "$toName has no EconomyAPI account");
            return;
        }
        $reduced = self::reduce($fromName, $amount);
        if($reduced !== self::RET_SUCCESS){
            self::answer($reduced, $fromName, $resolve, $reject);
            return;
        }
        $added = $api->addMoney($toName, $amount);
        if($added !== self::RET_SUCCESS){
            $api->addMoney($fromName, $amount, true);
        }
        self::answer($added, $toName, $resolve, $reject);
    }

    /** reduceMoney(), with an insufficient balance told apart from the other invalid cases */
    private static function reduce(string $name, int $amount) : int{
        $api = EconomyAPI::getInstance();
        $money = $api->myMoney($name);
        if(!is_int($money) && !is_float($money)){
            return self::RET_NO_ACCOUNT;
        }
        if($money < $amount){
            return self::RET_INVALID;
        }
        return $api->reduceMoney($name, $amount);
    }

    /**
     * @param Closure() : void            $resolve
     * @param Closure(int, string) : void $reject
     */
    private static function answer(int $result, string $name, Closure $resolve, Closure $reject) : void{
        match($result){
            self::RET_SUCCESS => $resolve(),
            self::RET_NO_ACCOUNT => $reject(self::ERROR_ACCOUNT_NOT_FOUND, "$name has no EconomyAPI account"),
            self::RET_INVALID => $reject(self::ERROR_INSUFFICIENT_FUNDS, "$name does not have enough money"),
            default => $reject(self::ERROR_OTHER, "EconomyAPI refused the payment of $name (code $result)")
        };
    }

    /** @param Closure(int, string) : void $reject */
    private function check(?string $currency, Closure $reject) : bool{
        if($this->isAvailable($currency)){
            return true;
        }
        $reject(self::ERROR_UNAVAILABLE, "EconomyAPI is not enabled or \"$currency\" is not its currency");
        return false;
    }
}
