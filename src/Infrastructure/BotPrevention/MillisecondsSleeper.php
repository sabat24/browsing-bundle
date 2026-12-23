<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\BotPrevention;

class MillisecondsSleeper
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        usleep($milliseconds * 1000);
    }
}
