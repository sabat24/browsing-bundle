<?php

declare(strict_types=1);

namespace sabat24\Browsing\Infrastructure\Chrome;

final class ChromeProfileLock
{
    /** @var resource|null */
    private $handle;

    public function __construct(
        private readonly string $lockPath,
    ) {
    }

    public function acquire(): void
    {
        $directory = dirname($this->lockPath);
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException(sprintf(
                'Unable to create Chrome profiles directory "%s".',
                $directory,
            ));
        }

        $handle = fopen($this->lockPath, 'c');
        if ($handle === false) {
            throw new \RuntimeException(sprintf('Unable to open Chrome profile lock "%s".', $this->lockPath));
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);
            throw new \RuntimeException(sprintf('Unable to lock Chrome profile "%s".', $this->lockPath));
        }

        $this->handle = $handle;
    }

    public function release(): void
    {
        if ($this->handle === null) {
            return;
        }

        flock($this->handle, LOCK_UN);
        fclose($this->handle);
        $this->handle = null;
    }
}
