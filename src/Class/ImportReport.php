<?php

namespace Wexample\SymfonyRemoteImport\Class;

/**
 * How a run of an import went: what it brought, by what it is, and why each
 * call to its sources that failed did.
 */
final readonly class ImportReport
{
    /** How many failures are told one by one: a source out of reach fails every call alike. */
    private const int FAILURES_TOLD = 3;

    /**
     * @param array<string, int> $brought  `reports` => 12
     * @param list<string>       $failures
     */
    public function __construct(
        public array $brought,
        public array $failures,
    ) {
    }

    public function isComplete(): bool
    {
        return [] === $this->failures;
    }

    /**
     * What it brought — `12 reports, 36 values` —, then what failed.
     */
    public function describe(): string
    {
        $brought = [];

        foreach (array_filter($this->brought) as $what => $count) {
            $brought[] = $count.' '.$what;
        }

        $said = [] === $brought ? 'nothing new' : implode(', ', $brought);

        return $this->isComplete() ? $said : $said.' — '.$this->describeFailures();
    }

    /**
     * How many calls failed and why, each reason once; empty when none did.
     */
    public function describeFailures(): string
    {
        if ($this->isComplete()) {
            return '';
        }

        $reasons = array_values(array_unique($this->failures));
        $told = array_slice($reasons, 0, self::FAILURES_TOLD);
        $left = count($reasons) - count($told);

        return sprintf(
            '%d call%s failed: %s%s',
            count($this->failures),
            1 === count($this->failures) ? '' : 's',
            implode('; ', $told),
            $left > 0 ? sprintf('; and %d more', $left) : ''
        );
    }
}
