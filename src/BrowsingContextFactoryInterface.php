<?php

declare(strict_types=1);

namespace sabat24\Browsing;

interface BrowsingContextFactoryInterface
{
    public function open(ContextKey $key, ?OpenOptions $options = null): BrowsingContext;
}
