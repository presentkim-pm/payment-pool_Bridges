<?php

// Signatures of the VaultCore and XuidCore classes that the driver calls, for PHPStan only (not in the phar)

namespace RoMo\VaultCore\data\asset{
    interface Asset{
        public function getId() : string;

        public function getName() : string;

        public function format(int $amount, bool $includeUnit = true) : string;
    }

    final class AssetRegistry{
        public static function getInstance() : self{}

        public function getFrom(string $value) : ?Asset{}

        /** @return Asset[] */
        public function getAll() : array{}

        public function getDefault() : Asset{}
    }
}

namespace RoMo\VaultCore\data\exception{
    class VaultException extends \Exception{}

    class VaultQueryException extends VaultException{}

    class VaultQueryLessThanMinException extends VaultQueryException{}

    class VaultQueryGreaterThanMaxException extends VaultQueryException{}

    class VaultQueryOutOfRangeException extends VaultQueryException{}
}

namespace RoMo\VaultCore\data{
    class Vault{
        /** @return \Generator<mixed, mixed, mixed, int> */
        public function get(string $assetId) : \Generator{}

        /** @return \Generator<mixed, mixed, mixed, int> */
        public function give(string $assetId, int $amount, ?string $reason = null) : \Generator{}

        /** @return \Generator<mixed, mixed, mixed, int> */
        public function take(string $assetId, int $amount, ?string $reason = null) : \Generator{}

        /** @return \Generator<mixed, mixed, mixed, int> */
        public function transfer(Vault $targetVault, string $sourceAssetId, int $sourceAmount, ?string $sourceReason = null) : \Generator{}
    }

    class VaultManager{
        public static function getInstance() : self{}

        /** @return \Generator<mixed, mixed, mixed, Vault|null> */
        public function get(int $xuid) : \Generator{}
    }
}

namespace RoMo\XuidCore{
    class XuidCore{
        public static function getInstance() : self{}

        /** @return \Generator<mixed, mixed, mixed, array{int|null, string|null}> */
        public function getDataByPrefix(string $prefix) : \Generator{}
    }
}
