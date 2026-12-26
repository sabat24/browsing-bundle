<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

use HeadlessChromium\Communication\Message;
use HeadlessChromium\Page;

final readonly class ChromeDocumentStatusObserver
{
    private ChromeMainFrameDocumentStatus $status;

    public function __construct(private Page $page)
    {
        $this->status = new ChromeMainFrameDocumentStatus(
            $page->getFrameManager()->getMainFrame()->getFrameId(),
        );
        $session = $page->getSession();
        $session->sendMessageSync(new Message('Network.enable'));
        $session->on('method:Network.responseReceived', $this->status->onResponseReceived(...));
    }

    public function reset(): void
    {
        $this->status->reset();
    }

    public function status(): ?int
    {
        return $this->status->statusForLoader(
            $this->page->getFrameManager()->getMainFrame()->getLatestLoaderId(),
        );
    }
}
