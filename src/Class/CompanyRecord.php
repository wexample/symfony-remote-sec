<?php

namespace Wexample\SymfonyRemoteSec\Class;

/**
 * A company at the SEC, with what it filed.
 */
final readonly class CompanyRecord
{
    /**
     * @param int          $number  the SEC's own, the CIK
     * @param list<string> $tickers its shares' symbols: what tells the number is the right one
     * @param list<Filing> $filings by moment, oldest first
     */
    public function __construct(
        public int $number,
        public string $name,
        public array $tickers,
        public array $filings,
    ) {
    }

    /**
     * What it filed to tell its results. None for a foreign company, which
     * files a `6-K` whatever it tells.
     *
     * @return list<Filing>
     */
    public function getResults(): array
    {
        return array_values(array_filter($this->filings, static fn (Filing $filing): bool => $filing->isResults()));
    }
}
