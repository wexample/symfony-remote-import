# symfony-remote-import

Version: 2.0.0

How an application imports from its remotes: one run at a time, a source that fails reported and never in the way, each run's heartbeat beaten and what it brought told

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php — beside symfony-remote and symfony-monitoring, both required
Wexample\SymfonyRemoteImport\WexampleSymfonyRemoteImportBundle::class => ['all' => true],
```

An import runs on its schedule where the application consumes `scheduler_default`.

Its lock is held by PostgreSQL, on Doctrine's default connection: seen from every container of the application, gone with the connection of a run that was killed. An application on another database names a factory of its own:

```yaml
# config/packages/wexample_symfony_remote_import.yaml
wexample_symfony_remote_import:
  lock_factory: lock.factory
```

`symfony-remote-import` is how an application imports from its remotes. An import is one class — its name, its schedule, what it reads and writes —; the package runs it, on its schedule or by hand, always the same way:

- one run at a time: a second one while the first holds its lock does nothing;
- a source that fails, answers a format it no longer has or misses a setting is reported and counted, and the import goes on with what it can still read;
- the run says what it brought — `12 reports, 36 values` —, or why it failed;
- it beats a heartbeat, so that an import that fails or no longer runs opens an incident.

It is then followed at the places the suite already has: the scheduled tasks and each of their runs (`symfony-schedule-ds`), the state of each source (`symfony-remote-ds`), every request sent and answered (`symfony-remote-traffic-ds`), the incidents and who is told of them (`symfony-monitoring-ds`).
