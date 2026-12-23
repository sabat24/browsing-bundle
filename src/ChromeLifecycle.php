<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

enum ChromeLifecycle: string
{
    case Ephemeral = 'ephemeral';
    case NamedPersistent = 'named_persistent';
    case LongLived = 'long_lived';
}
