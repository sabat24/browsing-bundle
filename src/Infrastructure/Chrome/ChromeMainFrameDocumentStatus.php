<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Infrastructure\Chrome;

final class ChromeMainFrameDocumentStatus
{
    /**
     * @var array<string, int>
     */
    private array $statusByLoaderId = [];

    public function __construct(
        private readonly string $mainFrameId,
    ) {
    }

    /**
     * @param array<string, mixed> $params
     */
    public function onResponseReceived(array $params): void
    {
        if (($params['type'] ?? null) !== 'Document') {
            return;
        }

        if (($params['frameId'] ?? null) !== $this->mainFrameId) {
            return;
        }

        $loaderId = $params['loaderId'] ?? null;
        if (!is_string($loaderId) || $loaderId === '') {
            return;
        }

        $response = $params['response'] ?? null;
        if (!is_array($response)) {
            return;
        }

        $status = $response['status'] ?? null;
        if (!is_numeric($status)) {
            return;
        }

        $code = (int) $status;
        if ($code < 100) {
            return;
        }

        $this->statusByLoaderId[$loaderId] = $code;
    }

    public function statusForLoader(string $loaderId): ?int
    {
        return $this->statusByLoaderId[$loaderId] ?? null;
    }

    public function reset(): void
    {
        $this->statusByLoaderId = [];
    }
}
