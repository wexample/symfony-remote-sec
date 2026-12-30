<?php

namespace Wexample\SymfonyRemoteSec\Class;

use DateTimeImmutable;

/**
 * A document a company filed with the SEC, public from the second it was
 * accepted.
 */
final readonly class Filing
{
    /** What an American company tells between two reports. */
    private const string FORM_EVENT = '8-K';

    /** Its item for results: `Results of Operations and Financial Condition`. */
    private const string ITEM_RESULTS = '2.02';

    /**
     * @param string            $reference  the SEC's: `0001045810-26-000088`
     * @param string            $form       `8-K`, `10-Q`…
     * @param list<string>      $items      what an 8-K tells of: `2.02`, `9.01`
     * @param DateTimeImmutable $acceptedAt UTC
     */
    public function __construct(
        public string $reference,
        public string $form,
        public array $items,
        public DateTimeImmutable $acceptedAt,
    ) {
    }

    /**
     * Whether it is where a company tells its results. A correction of it, an
     * `8-K/A`, is not.
     */
    public function isResults(): bool
    {
        return self::FORM_EVENT === $this->form && in_array(self::ITEM_RESULTS, $this->items, true);
    }
}
