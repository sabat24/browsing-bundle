<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use sabat24\Browsing\ContextKey;

#[CoversClass(ContextKey::class)]
final class ContextKeyTest extends TestCase
{
    public function testEmptyKeyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('ContextKey must be non-empty.');

        ContextKey::fromString('');
    }
}
