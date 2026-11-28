<?php

declare(strict_types=1);

namespace sabat24\Browsing;

final readonly class ContextKey
{
    public function __construct(public string $value)
    {
        if ($value === '') {
            throw new \InvalidArgumentException('ContextKey must be non-empty.');
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }
}
