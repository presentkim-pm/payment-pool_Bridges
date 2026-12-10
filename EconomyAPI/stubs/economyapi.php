<?php

// Signatures of the EconomyAPI calls that the driver makes, shared by every EconomyAPI version, for PHPStan only

namespace onebone\economyapi{
    class EconomyAPI{
        public static function getInstance() : self{}

        public function getMonetaryUnit() : string{}

        public function accountExists(string $player) : bool{}

        /** @return float|int|false the PocketMine-MP 5 forks differ */
        public function myMoney(string $player) : float|int|false{}

        public function addMoney(string $player, float $amount, bool $force = false) : int{}

        public function reduceMoney(string $player, float $amount, bool $force = false) : int{}
    }
}
