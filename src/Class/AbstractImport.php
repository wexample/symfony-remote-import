<?php

namespace Wexample\SymfonyRemoteImport\Class;

use Symfony\Contracts\Service\Attribute\Required;
use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyRemoteImport\Exception\ImportFailedException;
use Wexample\SymfonyRemoteImport\Service\ImportRunner;

/**
 * An import, whole in one class: the name it is known by — its lock, its
 * heartbeat `import:<name>`, `remote-import:run <name>` —, what it reads and
 * writes (`import()`), and when: its own `#[AsPeriodicTask]` or
 * `#[AsCronTask]`, which calls it as a task.
 *
 * It writes so that it can be run again: what is known already is left as it
 * is, what is missing is brought, since its first day when nothing is.
 */
abstract class AbstractImport
{
    #[WorkerSafe('The runner, given once when the service is built.')]
    private ImportRunner $runner;

    /**
     * In kebab-case: `cot`, `senat-debates`.
     */
    abstract public static function getName(): string;

    abstract public function import(ImportContext $context): void;

    #[Required]
    public function setImportRunner(ImportRunner $runner): void
    {
        $this->runner = $runner;
    }

    /**
     * Its scheduled run.
     *
     * @return string what it brought, which symfony-schedule keeps with the run
     *
     * @throws ImportFailedException when calls to its sources failed: the run then reads failed
     */
    final public function __invoke(): string
    {
        return $this->runner->runOrFail(static::getName(), $this->import(...));
    }
}
