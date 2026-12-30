<?php

namespace Wexample\SymfonyRemoteImport\Service;

use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Lock\LockFactory;
use Throwable;
use Wexample\PhpRemote\Class\RemoteGuard;
use Wexample\SymfonyMonitoring\Service\HeartbeatService;
use Wexample\SymfonyRemoteImport\Class\ImportContext;
use Wexample\SymfonyRemoteImport\Class\ImportReport;
use Wexample\SymfonyRemoteImport\Exception\ImportFailedException;

/**
 * Runs an import, by hand or on its schedule: one at a time, and never stopped
 * by the source it reads.
 *
 * A second run of the same import while the first holds its lock does nothing.
 * The calls to the sources go through the context: one that fails is reported
 * and counted, the import goes on. Each run beats the import's heartbeat
 * (symfony-monitoring, `import:<name>`): a success, or a failure with its
 * reasons. The heartbeat is declared under wexample_symfony_monitoring.heartbeats,
 * with how often the import must succeed.
 */
final readonly class ImportRunner
{
    private const string PREFIX = 'import:';

    public function __construct(
        private LockFactory $lockFactory,
        private RemoteGuard $guard,
        private HeartbeatService $heartbeats,
    ) {
    }

    /**
     * @param callable(ImportContext): void $import
     * @param SymfonyStyle|null             $io     where it says what it does; nowhere when null
     *
     * @return ImportReport|null null when another run held the lock
     */
    public function run(
        string $name,
        callable $import,
        ?SymfonyStyle $io = null
    ): ?ImportReport {
        $lock = $this->lockFactory->createLock(self::PREFIX.$name);

        if (! $lock->acquire()) {
            return null;
        }

        $context = new ImportContext($this->guard, $io ?? new SymfonyStyle(new ArrayInput([]), new NullOutput()));

        try {
            $import($context);
        } catch (Throwable $exception) {
            // The import's own failure, not its sources': told as theirs is, and raised.
            $this->heartbeats->beat(self::PREFIX.$name, false, $exception::class.': '.$exception->getMessage());

            throw $exception;
        } finally {
            $lock->release();
        }

        $report = $context->getReport();
        $this->heartbeats->beat(self::PREFIX.$name, $report->isComplete(), $report->describeFailures());

        return $report;
    }

    /**
     * As run(), for a scheduled run: one that had failures raises, so that the
     * Scheduler's runs say it failed.
     *
     * @param callable(ImportContext): void $import
     *
     * @return string what it brought
     *
     * @throws ImportFailedException
     */
    public function runOrFail(
        string $name,
        callable $import
    ): string {
        $report = $this->run($name, $import);

        if (null === $report) {
            return 'already running';
        }

        if (! $report->isComplete()) {
            throw new ImportFailedException(sprintf('Import "%s": %s', $name, $report->describe()));
        }

        return $report->describe();
    }
}
