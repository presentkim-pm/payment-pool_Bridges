<?php

// Signatures of the BedrockEconomy (MIT) classes that the driver calls, for PHPStan only (not in the phar)

namespace cooldogedev\BedrockEconomy\api\type{
    final class ClosureAPI{
        public function get(string $xuid, string $username, \Closure $onSuccess, \Closure $onError) : void{}

        public function add(string $xuid, string $username, int $amount, int $decimals, \Closure $onSuccess, \Closure $onError) : void{}

        public function subtract(string $xuid, string $username, int $amount, int $decimals, \Closure $onSuccess, \Closure $onError) : void{}

        /**
         * @param array{xuid: string, username: string} $source
         * @param array{xuid: string, username: string} $target
         */
        public function transfer(array $source, array $target, int $amount, int $decimals, \Closure $onSuccess, \Closure $onError) : void{}
    }
}

namespace cooldogedev\BedrockEconomy\api{
    final class BedrockEconomyAPI{
        public static function CLOSURE() : type\ClosureAPI{}
    }
}

namespace cooldogedev\BedrockEconomy\currency{
    final class CurrencyFormatter{
        public function format(int $amount, int $decimals) : string{}
    }

    final class Currency{
        public string $name;
        public CurrencyFormatter $formatter;
    }
}

namespace cooldogedev\BedrockEconomy\database\exception{
    final class InsufficientFundsException extends \Exception{}

    final class RecordNotFoundException extends \Exception{}
}

namespace cooldogedev\BedrockEconomy{
    final class BedrockEconomy{
        public static function getInstance() : self{}

        public function isReady() : bool{}

        public function getCurrency() : currency\Currency{}
    }
}
