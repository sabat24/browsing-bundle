<?php

declare(strict_types=1);

namespace Sabat24\Browsing;

use Sabat24\Browsing\DependencyInjection\BrowsingExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class BrowsingBundle extends Bundle
{
    public function getContainerExtension(): ExtensionInterface
    {
        return new BrowsingExtension();
    }
}
