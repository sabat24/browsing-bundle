<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Sabat24\Browsing\Infrastructure\Chrome\ChromeMainFrameDocumentStatus;

#[CoversClass(ChromeMainFrameDocumentStatus::class)]
final class ChromeMainFrameDocumentStatusTest extends TestCase
{
    public function testDocumentFromAnotherLoaderIsIgnored(): void
    {
        $status = new ChromeMainFrameDocumentStatus('frame-main');
        $status->onResponseReceived([
            'type' => 'Document',
            'frameId' => 'frame-main',
            'loaderId' => 'loader-old',
            'response' => ['status' => 200],
        ]);

        self::assertNull($status->statusForLoader('loader-new'));
    }

    public function testMainFrameDocumentStatusIsReturnedForThatLoader(): void
    {
        $status = new ChromeMainFrameDocumentStatus('frame-main');
        $status->onResponseReceived([
            'type' => 'Document',
            'frameId' => 'frame-main',
            'loaderId' => 'loader-nav',
            'response' => ['status' => 401],
        ]);

        self::assertSame(401, $status->statusForLoader('loader-nav'));
    }

    public function testNonDocumentResponseIsIgnored(): void
    {
        $status = new ChromeMainFrameDocumentStatus('frame-main');
        $status->onResponseReceived([
            'type' => 'XHR',
            'frameId' => 'frame-main',
            'loaderId' => 'loader-nav',
            'response' => ['status' => 500],
        ]);

        self::assertNull($status->statusForLoader('loader-nav'));
    }

    public function testDocumentFromAnotherFrameIsIgnored(): void
    {
        $status = new ChromeMainFrameDocumentStatus('frame-main');
        $status->onResponseReceived([
            'type' => 'Document',
            'frameId' => 'frame-iframe',
            'loaderId' => 'loader-nav',
            'response' => ['status' => 404],
        ]);

        self::assertNull($status->statusForLoader('loader-nav'));
    }

    public function testLastDocumentHopWinsForTheSameLoader(): void
    {
        $status = new ChromeMainFrameDocumentStatus('frame-main');
        $status->onResponseReceived([
            'type' => 'Document',
            'frameId' => 'frame-main',
            'loaderId' => 'loader-nav',
            'response' => ['status' => 302],
        ]);
        $status->onResponseReceived([
            'type' => 'Document',
            'frameId' => 'frame-main',
            'loaderId' => 'loader-nav',
            'response' => ['status' => 200],
        ]);

        self::assertSame(200, $status->statusForLoader('loader-nav'));
    }

    public function testResetDropsPreviousNavigationStatus(): void
    {
        $status = new ChromeMainFrameDocumentStatus('frame-main');
        $status->onResponseReceived([
            'type' => 'Document',
            'frameId' => 'frame-main',
            'loaderId' => 'loader-nav',
            'response' => ['status' => 200],
        ]);
        $status->reset();

        self::assertNull($status->statusForLoader('loader-nav'));
    }
}
