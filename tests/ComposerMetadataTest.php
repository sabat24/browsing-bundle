<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * Spec stories 2, 55, 57, 101: package identity and Chrome extra (no Flex recipe).
 */
#[CoversNothing]
final class ComposerMetadataTest extends TestCase
{
    public function testPackageMetadata(): void
    {
        /** @var array<string, mixed> $composer */
        $composer = json_decode(
            (string) file_get_contents(dirname(__DIR__) . '/composer.json'),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame('sabat24/browsing-bundle', $composer['name']);
        self::assertSame('symfony-bundle', $composer['type']);
        self::assertSame('MIT', $composer['license']);
        self::assertArrayNotHasKey('version', $composer);
        self::assertArrayHasKey('suggest', $composer);
        self::assertIsArray($composer['suggest']);
        self::assertArrayHasKey('chrome-php/chrome', $composer['suggest']);
        self::assertIsString($composer['suggest']['chrome-php/chrome']);
        self::assertStringContainsString('chrome', strtolower($composer['suggest']['chrome-php/chrome']));
    }
}
