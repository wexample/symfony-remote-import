<?php

namespace Wexample\SymfonyRemoteImport\Exception;

use RuntimeException;

/**
 * An import that went to its end, some of its calls to the sources failed: what
 * a scheduled run raises, so that the Scheduler's runs say it failed.
 */
class ImportFailedException extends RuntimeException
{
}
