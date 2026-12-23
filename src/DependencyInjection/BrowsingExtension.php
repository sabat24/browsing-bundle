<?php

declare(strict_types=1);

namespace Sabat24\Browsing\DependencyInjection;

use Sabat24\Browsing\Infrastructure\Config\BrowsingSettings;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

final class BrowsingExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        /**
         * @var array{
         *     cookie_dir: string,
         *     identity_dir: string,
         *     bot_prevention: array{delay_min_ms: int, delay_max_ms: int, chrome_cooldown_ms: int},
         *     http: array{
         *         timeout: int,
         *         max_redirects: int,
         *         verify_peer: bool,
         *         headers: array<string, string>,
         *     },
         *     chrome: array{binary: ?string, headless: bool, timeout_ms: int, profiles_dir: string},
         * } $config
         */
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('browsing.cookie_dir', $config['cookie_dir']);
        $container->setParameter('browsing.identity_dir', $config['identity_dir']);

        $chromeBinary = $config['chrome']['binary'];
        if ($chromeBinary === '') {
            $chromeBinary = null;
        }

        $container->register(BrowsingSettings::class)
            ->setArguments([
                $config['bot_prevention']['delay_min_ms'],
                $config['bot_prevention']['delay_max_ms'],
                $config['bot_prevention']['chrome_cooldown_ms'],
                $config['http']['timeout'],
                $config['http']['max_redirects'],
                $config['http']['verify_peer'],
                $config['http']['headers'],
                $chromeBinary,
                $config['chrome']['headless'],
                $config['chrome']['timeout_ms'],
                $config['chrome']['profiles_dir'],
            ]);

        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function getAlias(): string
    {
        return 'browsing';
    }
}
