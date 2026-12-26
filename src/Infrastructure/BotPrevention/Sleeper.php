<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\BotPrevention;

interface Sleeper
{
    public function sleep(int $milliseconds): void;
}
