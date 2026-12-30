<?php

namespace Wexample\SymfonyRemoteImport;

use Wexample\SymfonyHelpers\Class\AbstractBundle;

/**
 * How an application imports from its remotes: every import run the same way,
 * by its schedule or by hand, and followed at the same places — its sources
 * with the other remotes (symfony-remote), its requests with the traffic
 * (symfony-remote-traffic), its runs with the scheduled tasks
 * (symfony-schedule), its silence and its failures as incidents
 * (symfony-monitoring).
 */
class WexampleSymfonyRemoteImportBundle extends AbstractBundle
{
}
