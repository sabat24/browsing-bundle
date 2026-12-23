<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests;

use Sabat24\Browsing\BrowsingBundle;
use Sabat24\Browsing\IdentityProvider;
use Sabat24\Browsing\Tests\Support\InMemoryIdentityProvider;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class GlobalIdentityProviderKernel extends BaseKernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new BrowsingBundle(),
        ];
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->loadFromExtension('framework', [
            'secret' => 'test',
            'test' => true,
            'php_errors' => [
                'log' => true,
            ],
        ]);

        $cookieDir = $this->getProjectDir() . '/var/test/browsing-global-identity-' . uniqid('', true);
        $identityDir = $this->getProjectDir() . '/var/test/identity-global-bind-' . uniqid('', true);
        $container->loadFromExtension('browsing', [
            'cookie_dir' => $cookieDir,
            'identity_dir' => $identityDir,
        ]);

        $container->setParameter('kernel.project_dir', $this->getProjectDir());

        $container->register(InMemoryIdentityProvider::class)->setAutowired(true)->setPublic(true);
        $container->setAlias(IdentityProvider::class, InMemoryIdentityProvider::class)->setPublic(true);
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/var/cache/' . $this->environment . '-global-identity';
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
