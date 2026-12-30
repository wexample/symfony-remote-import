<?php

namespace Wexample\SymfonyRemoteImport\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRemoteImport\Class\AbstractImport;
use Wexample\SymfonyRemoteImport\Service\ImportRunner;

class WexampleSymfonyRemoteImportExtension extends AbstractWexampleSymfonyExtension
{
    public const string TAG_IMPORT = 'wexample_symfony_remote_import.import';

    public const string SERVICE_LOCK_FACTORY = 'wexample_symfony_remote_import.lock_factory';

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $this->loadConfig(
            __DIR__,
            $container
        );

        // Extending the class is enough to be an import.
        $container
            ->registerForAutoconfiguration(AbstractImport::class)
            ->addTag(self::TAG_IMPORT);

        $container->getDefinition(ImportRunner::class)
            ->setArgument('$lockFactory', new Reference($config['lock_factory']));
    }
}
