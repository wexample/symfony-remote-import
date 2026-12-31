## An import

```php
#[AsCronTask('5 4 * * *')]
final class RatesImport extends AbstractImport
{
    public function __construct(
        private readonly RatesClient $rates,       // a remote of symfony-remote
        private readonly RateRepository $repository,
    ) {
    }

    public static function getName(): string
    {
        return 'rates';
    }

    public function import(ImportContext $context): void
    {
        $rates = $context->attempt($this->rates, fn (): array => $this->rates->getRates($this->repository->findLastDay()), []);

        $context->brought('rates', $this->repository->store($rates));
    }
}
```

- **Its schedule** is its own attribute, the Scheduler's `#[AsCronTask]` or `#[AsPeriodicTask]`.
- **Its sources** are called through `$context->attempt($remote, $call, $fallback)`. The failure is reported under the remote's key and the fallback given instead. What the application itself does wrong goes through: it is a bug, and the run stops there.
- **What it brings** is counted with `$context->brought('rates', 12)`, as it goes.
- **What it cannot settle by itself**, though its sources answered — a name nobody knows here —, is told with `$context->fail('…')`: each run reads failed until somebody settles it.
- **It is written to be run again**: it asks from the last thing it holds, everything when it holds nothing, and writes what it does not have.

Its heartbeat is declared with how often it must succeed, under its name:

```yaml
# config/packages/wexample_symfony_monitoring.yaml
wexample_symfony_monitoring:
  heartbeats:
    'import:rates':
      label: Exchange rates
      every: '26 hours'
```

An import not declared there raises at its first run, saying so.

## Running one by hand

```
php bin/console remote-import:run rates
```

It ends in failure when a call to a source failed or something is left to be settled, with the reasons. An import whose command takes options — a trial's limit, a file to download again — extends `AbstractImportCommand`, and its schedule calls `ImportRunner::runOrFail()` with the options it wants:

```php
$this->runner->runOrFail('mayors', fn (ImportContext $context) => $this->import->run($context, refresh: true));
```
