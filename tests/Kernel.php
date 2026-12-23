<?php

declare(strict_types=1);

namespace Sabat24\Browsing\Tests;

use Sabat24\Browsing\BrowsingBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class Kernel extends BaseKernel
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

        $cookieDir = $this->getProjectDir() . '/var/test/browsing-' . uniqid('', true);
        $identityDir = $this->getProjectDir() . '/var/test/identity-' . uniqid('', true);
        $profilesDir = $this->getProjectDir() . '/var/test/chrome-' . uniqid('', true);
        $container->loadFromExtension('browsing', [
            'cookie_dir' => $cookieDir,
            'identity_dir' => $identityDir,
            'chrome' => [
                'profiles_dir' => $profilesDir,
            ],
        ]);

        $container->setParameter('kernel.project_dir', $this->getProjectDir());
    }

    public function getCacheDir(): string
    {
        return $this->getProjectDir() . '/var/cache/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
