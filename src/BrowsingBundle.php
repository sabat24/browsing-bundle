<?php

declare(strict_types=1);

namespace sabat24\Browsing;

use sabat24\Browsing\DependencyInjection\BrowsingExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class BrowsingBundle extends Bundle
{
    public function getContainerExtension(): ExtensionInterface
    {
        return new BrowsingExtension();
    }
}
