<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\BotPrevention;

final class MillisecondsSleeper implements Sleeper
{
    public function sleep(int $milliseconds): void
    {
        if ($milliseconds <= 0) {
            return;
        }

        usleep($milliseconds * 1000);
    }
}
