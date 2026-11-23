<?php

declare(strict_types=1);

namespace sabat24\Browsing;

final readonly class SessionKey
{
    public function __construct(public string $value)
    {
        if ($value === '') {
            throw new \InvalidArgumentException('SessionKey must be non-empty.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}
