<?php

namespace Wexample\SymfonyRemoteImport\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_remote_import');

        $treeBuilder->getRootNode()
            ->children()
                ->scalarNode('lock_factory')
                    ->defaultValue(WexampleSymfonyRemoteImportExtension::SERVICE_LOCK_FACTORY)
                    ->info('The LockFactory that keeps an import from running twice. By default a lock held by PostgreSQL on Doctrine\'s connection, seen from every container of the app: the Scheduler\'s worker and a command run by hand live in two. `lock.factory` for the app\'s own.')
                ->end()
            ->end();

        return $treeBuilder;
    }
}
