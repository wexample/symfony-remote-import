<?php

namespace Wexample\SymfonyRemoteImport\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Contracts\Service\Attribute\Required;
use Wexample\SymfonyRemoteImport\Class\ImportContext;
use Wexample\SymfonyRemoteImport\Service\ImportRunner;

/**
 * An import run by hand through ImportRunner — one at a time, its sources'
 * failures counted, its heartbeat beaten —: what `remote-import:run` does with
 * any AbstractImport, and what an application's own command extends when its
 * import takes options.
 *
 * Ends in FAILURE when calls to the sources failed.
 */
abstract class AbstractImportCommand extends Command
{
    private ImportRunner $runner;

    #[Required]
    public function setImportRunner(ImportRunner $runner): void
    {
        $this->runner = $runner;
    }

    /**
     * The import's name, as ImportRunner knows it: its lock and its heartbeat.
     */
    abstract protected function getImportName(): string;

    abstract protected function runImport(
        InputInterface $input,
        ImportContext $context
    ): void;

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);
        $report = $this->runner->run($this->getImportName(), fn (ImportContext $context) => $this->runImport($input, $context), $io);

        if (null === $report) {
            $io->warning('This import is already running.');

            return Command::SUCCESS;
        }

        if (! $report->isComplete()) {
            $io->warning($report->describe());

            return Command::FAILURE;
        }

        // One that counts nothing it brings says it itself.
        if ([] !== $report->brought) {
            $io->success($report->describe());
        }

        return Command::SUCCESS;
    }
}
