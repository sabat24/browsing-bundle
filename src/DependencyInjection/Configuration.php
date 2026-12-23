<?php

declare(strict_types=1);

namespace Sabat24\Browsing\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    /**
     * @return array<string, string>
     */
    public static function defaultHttpHeaders(): array
    {
        return [
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 '
                . '(KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
            'Accept' => 'text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
        ];
    }

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('browsing');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->scalarNode('cookie_dir')
                    ->defaultValue('%kernel.project_dir%/var/browsing')
                ->end()
                ->scalarNode('identity_dir')
                    ->defaultValue('%kernel.project_dir%/var/browsing/identity')
                ->end()
                ->arrayNode('bot_prevention')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('delay_min_ms')
                            ->defaultValue(0)
                            ->min(0)
                        ->end()
                        ->integerNode('delay_max_ms')
                            ->defaultValue(0)
                            ->min(0)
                        ->end()
                        ->integerNode('chrome_cooldown_ms')
                            ->defaultValue(0)
                            ->min(0)
                        ->end()
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $v): bool => ($v['delay_max_ms'] ?? 0) < ($v['delay_min_ms'] ?? 0))
                        ->thenInvalid('bot_prevention.delay_max_ms must be greater than or equal to delay_min_ms.')
                    ->end()
                ->end()
                ->arrayNode('http')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('timeout')
                            ->defaultValue(30)
                            ->min(1)
                        ->end()
                        ->integerNode('max_redirects')
                            ->defaultValue(5)
                            ->min(0)
                        ->end()
                        ->booleanNode('verify_peer')
                            ->defaultFalse()
                        ->end()
                        ->arrayNode('headers')
                            ->normalizeKeys(false)
                            ->scalarPrototype()->end()
                            ->defaultValue(Configuration::defaultHttpHeaders())
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('chrome')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('binary')
                            ->defaultNull()
                        ->end()
                        ->booleanNode('headless')
                            ->defaultTrue()
                        ->end()
                        ->integerNode('timeout_ms')
                            ->defaultValue(30_000)
                            ->min(1)
                        ->end()
                        ->scalarNode('profiles_dir')
                            ->defaultValue('%kernel.project_dir%/var/browsing/chrome')
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
