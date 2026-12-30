<?php

namespace Wexample\SymfonyRemoteImport\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireLocator;
use Symfony\Contracts\Service\ServiceProviderInterface;
use Wexample\SymfonyRemoteImport\Class\AbstractImport;
use Wexample\SymfonyRemoteImport\Class\ImportContext;
use Wexample\SymfonyRemoteImport\DependencyInjection\WexampleSymfonyRemoteImportExtension;

/**
 * Runs an AbstractImport of the application now, by its name, as its schedule
 * does.
 */
#[AsCommand(name: 'remote-import:run', description: 'Runs an import now, by its name.')]
final class RunCommand extends AbstractImportCommand
{
    private string $import = '';

    /**
     * @param ServiceProviderInterface<AbstractImport> $imports by name
     */
    public function __construct(
        #[AutowireLocator(WexampleSymfonyRemoteImportExtension::TAG_IMPORT, defaultIndexMethod: 'getName')]
        private readonly ServiceProviderInterface $imports,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('import', InputArgument::REQUIRED, sprintf('One of: %s.', $this->listNames()), suggestedValues: array_keys($this->imports->getProvidedServices()));
    }

    protected function initialize(
        InputInterface $input,
        OutputInterface $output
    ): void {
        $this->import = (string) $input->getArgument('import');
    }

    protected function getImportName(): string
    {
        return $this->imports->has($this->import)
            ? $this->import
            : throw new InvalidArgumentException(sprintf('No import "%s": one of %s.', $this->import, $this->listNames()));
    }

    protected function runImport(
        InputInterface $input,
        ImportContext $context
    ): void {
        $this->imports->get($this->import)->import($context);
    }

    private function listNames(): string
    {
        return implode(', ', array_keys($this->imports->getProvidedServices()));
    }
}
