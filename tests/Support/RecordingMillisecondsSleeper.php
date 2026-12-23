<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests\Support;

use Sabat24\Browsing\Infrastructure\BotPrevention\MillisecondsSleeper;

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
