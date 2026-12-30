`symfony-remote-import` is how an application imports from its remotes. An import is one class — its name, its schedule, what it reads and writes —; the package runs it, on its schedule or by hand, always the same way:

- one run at a time: a second one while the first holds its lock does nothing;
- a source that fails, answers a format it no longer has or misses a setting is reported and counted, and the import goes on with what it can still read;
- the run says what it brought — `12 reports, 36 values` —, or why it failed;
- it beats a heartbeat, so that an import that fails or no longer runs opens an incident.

It is then followed at the places the suite already has: the scheduled tasks and each of their runs (`symfony-schedule-ds`), the state of each source (`symfony-remote-ds`), every request sent and answered (`symfony-remote-traffic-ds`), the incidents and who is told of them (`symfony-monitoring-ds`).
