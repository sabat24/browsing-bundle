<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use sabat24\Browsing\SessionKey;

#[CoversClass(SessionKey::class)]
final class SessionKeyTest extends TestCase
{
    public function testEmptyKeyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SessionKey must be non-empty.');

        SessionKey::fromString('');
    }
}
