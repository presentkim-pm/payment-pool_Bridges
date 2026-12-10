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

use pocketmine\plugin\PluginBase;

final class Main extends PluginBase{
    private BedrockEconomyDriver $driver;

    protected function onLoad() : void{
        $this->driver = new BedrockEconomyDriver();
    }

    /**
     * Found by the payment-pool library (presentkim/payment-pool) bundled in every plugin that uses it
     *
     * @return list<object>
     */
    public function getPaymentDrivers() : array{
        return [$this->driver];
    }
}
