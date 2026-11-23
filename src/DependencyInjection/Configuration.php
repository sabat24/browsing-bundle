<?php

declare(strict_types=1);

namespace sabat24\Browsing\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('browsing');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->scalarNode('cookie_dir')
                    ->defaultValue('%kernel.project_dir%/var/browsing')
                ->end()
            ->end();

        return $treeBuilder;
    }
}
