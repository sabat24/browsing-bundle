<?php

declare(strict_types=1);

namespace sabat24\Browsing\Tests;

use sabat24\Browsing\BrowsingBundle;
use sabat24\Browsing\Infrastructure\BotPrevention\MillisecondsSleeper;
use sabat24\Browsing\Tests\Support\RecordingMillisecondsSleeper;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class BotPreventionConfigKernel extends BaseKernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed> $browsingConfig
     */
    public function __construct(
        string $environment,
        bool $debug,
        private readonly array $browsingConfig,
        private readonly bool $recordingSleeper = false,
    ) {
        parent::__construct($environment, $debug);
    }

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

        $cookieDir = $this->getProjectDir() . '/var/test/browsing-bot-' . uniqid('', true);
        $identityDir = $this->getProjectDir() . '/var/test/identity-bot-' . uniqid('', true);
        $config = array_merge(
            [
                'cookie_dir' => $cookieDir,
                'identity_dir' => $identityDir,
            ],
            $this->browsingConfig,
        );

        $container->loadFromExtension('browsing', $config);
        $container->setParameter('kernel.project_dir', $this->getProjectDir());

        if ($this->recordingSleeper) {
            $container->register(RecordingMillisecondsSleeper::class)->setAutowired(false)->setPublic(true);
            $container->setAlias(MillisecondsSleeper::class, RecordingMillisecondsSleeper::class)->setPublic(true);
        }
    }

    public function getCacheDir(): string
    {
        $suffix = md5(serialize($this->browsingConfig));

        return $this->getProjectDir() . '/var/cache/' . $this->environment . '-bot-' . $suffix;
    }

    public function getLogDir(): string
    {
        return $this->getProjectDir() . '/var/log';
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
    }
}
