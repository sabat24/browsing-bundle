<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests\Support;

use Sabat24\Browsing\Infrastructure\Chrome\ChromeBinaryResolver;
use PHPUnit\Framework\TestCase;

final class ChromeTestRequirements
{
    public static function requireChromeOrSkip(TestCase $testCase): void
    {
        if (!class_exists(\HeadlessChromium\BrowserFactory::class)) {
            $testCase::markTestSkipped('chrome-php/chrome is not installed.');
        }

        try {
            ChromeBinaryResolver::resolve();
        } catch (\RuntimeException) {
            $testCase::markTestSkipped('Chrome binary is not available.');
        }
    }
}
