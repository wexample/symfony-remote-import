<?php

namespace Wexample\SymfonyRemoteImport\Tests\Unit;

use DomainException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Wexample\PhpRemote\Class\RemoteGuard;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteNotConfiguredException;
use Wexample\PhpRemote\Interface\RemoteInterface;
use Wexample\SymfonyMonitoring\Service\HeartbeatService;
use Wexample\SymfonyRemoteImport\Class\AbstractImport;
use Wexample\SymfonyRemoteImport\Class\ImportContext;
use Wexample\SymfonyRemoteImport\Command\RunCommand;
use Wexample\SymfonyRemoteImport\Exception\ImportFailedException;
use Wexample\SymfonyRemoteImport\Service\ImportRunner;

class ImportRunnerTest extends TestCase
{
    /** @var list<array{string, bool, string}> */
    private array $beats = [];

    private InMemoryStore $locks;

    private ImportRunner $runner;

    protected function setUp(): void
    {
        $heartbeats = $this->createStub(HeartbeatService::class);
        $heartbeats->method('beat')->willReturnCallback(function (string $key, bool $success = true, string $message = ''): void {
            $this->beats[] = [$key, $success, $message];
        });

        $this->locks = new InMemoryStore();
        $this->runner = new ImportRunner(new LockFactory($this->locks), new RemoteGuard(), $heartbeats);
    }

    private function source(string $key = 'source'): RemoteInterface
    {
        return new class ($key) implements RemoteInterface {
            public function __construct(
                private readonly string $key,
            ) {
            }

            public function getKey(): string
            {
                return $this->key;
            }

            public function getLabel(): string
            {
                return 'A source';
            }

            public function checkStatus(): RemoteStatus
            {
                return RemoteStatus::up();
            }
        };
    }

    /**
     * An import bringing two reports, its second source answering through $second.
     */
    private function import(callable $second): AbstractImport
    {
        $import = new class ($this->source('first'), $this->source('second'), $second(...)) extends AbstractImport {
            public function __construct(
                private readonly RemoteInterface $first,
                private readonly RemoteInterface $second,
                private readonly \Closure $answer,
            ) {
            }

            public static function getName(): string
            {
                return 'reports';
            }

            public function import(ImportContext $context): void
            {
                $context->brought('reports', count($context->attempt($this->first, static fn (): array => [1, 2], [])));
                $context->brought('values', count($context->attempt($this->second, $this->answer, [])));
            }
        };
        $import->setImportRunner($this->runner);

        return $import;
    }

    private function command(AbstractImport $import): CommandTester
    {
        $command = new RunCommand(new ServiceLocator([$import::getName() => static fn (): AbstractImport => $import]));
        $command->setImportRunner($this->runner);

        return new CommandTester($command);
    }

    public function testAScheduledRunSaysWhatItBroughtAndBeats(): void
    {
        $this->assertSame('2 reports, 3 values', $this->import(static fn (): array => [1, 2, 3])());
        $this->assertSame('2 reports', $this->import(static fn (): array => [])());
        $this->assertSame([['import:reports', true, ''], ['import:reports', true, '']], $this->beats);
    }

    public function testASourceThatFailsStopsNothingAndFailsTheRun(): void
    {
        try {
            $this->import(static fn (): array => throw new RuntimeException('HTTP 503'))();
            $this->fail('A run with failures raises.');
        } catch (ImportFailedException $exception) {
            $this->assertSame('Import "reports": 2 reports — 1 failure: second: HTTP 503', $exception->getMessage());
        }

        $this->assertSame([['import:reports', false, '1 failure: second: HTTP 503']], $this->beats);
    }

    public function testASourceNotConfiguredFailsTheRunToo(): void
    {
        $report = $this->runner->run('reports', $this->import(static fn (): array => throw new RemoteNotConfiguredException('second', 'No key.'))->import(...));

        $this->assertSame(['second: No key.'], $report->failures);
        $this->assertSame(['reports' => 2, 'values' => 0], $report->brought);
    }

    public function testWhatTheImportCannotSettleFailsTheRunToo(): void
    {
        $report = $this->runner->run('reports', static function (ImportContext $context): void {
            $context->brought('reports', 2);
            $context->fail('The report 12 names nobody known.');
        });

        $this->assertSame('2 reports — 1 failure: The report 12 names nobody known.', $report->describe());
        $this->assertSame([['import:reports', false, '1 failure: The report 12 names nobody known.']], $this->beats);
    }

    public function testAReasonIsToldOnceAndAFewOnly(): void
    {
        $source = $this->source();
        $report = $this->runner->run('reports', static function (ImportContext $context) use ($source): void {
            foreach (['a', 'a', 'b', 'c', 'd', 'e'] as $reason) {
                $context->attempt($source, static fn () => throw new RuntimeException($reason));
            }
        });

        $this->assertSame('6 failures: source: a; source: b; source: c; and 2 more', $report->describeFailures());
        $this->assertSame('nothing new — '.$report->describeFailures(), $report->describe());
    }

    public function testABugOfTheImportIsToldAndRaised(): void
    {
        try {
            $this->import(static fn (): array => throw new DomainException('Wrong.'))();
            $this->fail('A bug is no failure of the source.');
        } catch (DomainException) {
            $this->assertSame([['import:reports', false, 'DomainException: Wrong.']], $this->beats);
        }

        // Its lock is not left behind.
        $this->assertSame('2 reports', $this->import(static fn (): array => [])());
    }

    public function testASecondRunDoesNothingWhileTheFirstHoldsTheLock(): void
    {
        $lock = (new LockFactory($this->locks))->createLock('import:reports');
        $lock->acquire();

        $this->assertNull($this->runner->run('reports', fn () => $this->fail('It ran twice at once.')));
        $this->assertSame('already running', $this->import(static fn (): array => [])());
        $this->assertSame([], $this->beats);
    }

    public function testTheCommandRunsAnImportByItsName(): void
    {
        $command = $this->command($this->import(static fn (): array => []));

        $this->assertSame(0, $command->execute(['import' => 'reports']));
        $this->assertStringContainsString('2 reports', $command->getDisplay());

        $command = $this->command($this->import(static fn (): array => throw new RuntimeException('HTTP 503')));

        $this->assertSame(1, $command->execute(['import' => 'reports']));
        $this->assertStringContainsString('second: HTTP 503', $command->getDisplay());

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No import "nothing": one of reports.');
        $command->execute(['import' => 'nothing']);
    }
}
