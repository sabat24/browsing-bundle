<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests\Support;

use sabat24\Browsing\Infrastructure\BotPrevention\MillisecondsSleeper;

final class RecordingMillisecondsSleeper extends MillisecondsSleeper
{
    /** @var list<int> */
    public array $recorded = [];

    public function sleep(int $milliseconds): void
    {
        $this->recorded[] = $milliseconds;

        parent::sleep($milliseconds);
    }
}
