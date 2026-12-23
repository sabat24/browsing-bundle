<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

interface BrowsingContextFactoryInterface
{
    public function open(ContextKey $key, ?OpenOptions $options = null): BrowsingContext;
}
