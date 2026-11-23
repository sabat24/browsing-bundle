<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\BotPrevention;

use sabat24\Browsing\Infrastructure\Config\BrowsingSettings;

final readonly class BotPreventionDelayer
{
    public function __construct(
        private BrowsingSettings $settings,
        private MillisecondsSleeper $sleeper,
    ) {
    }

    public function delayBeforeRequest(): void
    {
        $this->sleeper->sleep($this->settings->randomDelayMs());
    }

    public function delayAfterChromeClose(): void
    {
        $this->sleeper->sleep($this->settings->chromeCooldownMs());
    }
}
