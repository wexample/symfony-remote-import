<?php

namespace Wexample\SymfonyRemoteImport\Class;

use Exception;
use Symfony\Component\Console\Style\SymfonyStyle;
use Wexample\PhpRemote\Class\RemoteGuard;
use Wexample\PhpRemote\Interface\RemoteInterface;

/**
 * What an import is given for one run: the way to call its sources, where to
 * count what it brings, where to say what it does.
 *
 * A call that fails — the source down, answering a format it no longer has, or
 * missing a setting — is reported and counted, and the import goes on with what
 * it can still read.
 */
final class ImportContext
{
    /** @var list<string> why each call that failed did, its source named, and what the import told of itself */
    private array $failures = [];

    /** @var array<string, int> */
    private array $brought = [];

    public function __construct(
        private readonly RemoteGuard $guard,
        public readonly SymfonyStyle $io,
    ) {
    }

    /**
     * @template T
     * @template F
     *
     * @param callable(): T $call
     * @param F             $fallback what the import goes on with when the source fails
     *
     * @return T|F
     */
    public function attempt(
        RemoteInterface $remote,
        callable $call,
        mixed $fallback = null
    ): mixed {
        $failure = null;

        // The guard says nothing of a source not configured; the run does, or an import would succeed at reading nothing.
        $result = $this->guard->attempt($remote, static function () use ($call, &$failure): mixed {
            try {
                return $call();
            } catch (Exception $exception) {
                $failure = $exception->getMessage();

                throw $exception;
            }
        }, $fallback);

        if (null !== $failure) {
            $this->failures[] = $remote->getKey().': '.$failure;
        }

        return $result;
    }

    /**
     * Tells what the import cannot settle by itself, though its sources
     * answered: the run reads failed, and each one after it, until somebody
     * settles it.
     */
    public function fail(string $reason): void
    {
        $this->failures[] = $reason;
    }

    /**
     * Counts what the run brings, as it brings it: `brought('reports', 12)`.
     */
    public function brought(
        string $what,
        int $count = 1
    ): void {
        $this->brought[$what] = ($this->brought[$what] ?? 0) + $count;
    }

    /**
     * How the run stands: what it brought so far, and what failed.
     */
    public function getReport(): ImportReport
    {
        return new ImportReport($this->brought, $this->failures);
    }
}
