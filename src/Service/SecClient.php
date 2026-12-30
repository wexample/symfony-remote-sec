<?php

namespace Wexample\SymfonyRemoteSec\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Class\RemoteStatus;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\PhpRemote\Interface\RateLimiterInterface;
use Wexample\SymfonyRemote\Class\AbstractHttpRemote;
use Wexample\SymfonyRemoteSec\Class\CompanyRecord;
use Wexample\SymfonyRemoteSec\Class\Filing;

/**
 * EDGAR, where the companies listed in the United States file what they must
 * tell, on the SEC's data host. No key; the SEC asks who reads it to give a
 * name, and an address to write to.
 */
class SecClient extends AbstractHttpRemote
{
    public const string KEY = 'sec';

    public const string DEFAULT_URL = 'https://data.sec.gov';

    /** Apple: the company the status is checked on. */
    private const int CHECKED = 320193;

    /** The columns read, among those its filings come in. */
    private const array COLUMNS = ['accessionNumber', 'form', 'items', 'acceptanceDateTime'];

    public function __construct(
        HttpClientInterface $httpClient,
        string $userAgent,
        private readonly string $url = self::DEFAULT_URL,
        ClientOptions $options = new ClientOptions(timeout: 30, retries: 3, retryDelay: 5),
        ?RateLimiterInterface $rateLimiter = null,
    ) {
        parent::__construct($httpClient, $options, ['User-Agent' => $userAgent], $rateLimiter);
    }

    public function getKey(): string
    {
        return self::KEY;
    }

    public function getLabel(): string
    {
        return 'Company filings (SEC, EDGAR)';
    }

    protected function probe(): RemoteStatus
    {
        return $this->checkHealth($this->addressOf(sprintf('CIK%010d.json', self::CHECKED)));
    }

    /**
     * @param int                    $number the company's at the SEC, its CIK: 1045810, Nvidia
     * @param DateTimeInterface|null $since  what it filed from that moment on; everything when null, a request more
     *                                       for each thousand filings or so
     *
     * @throws RemoteException
     */
    public function getRecord(
        int $number,
        ?DateTimeInterface $since = null
    ): CompanyRecord {
        $record = $this->requestJson('GET', $this->addressOf(sprintf('CIK%010d.json', $number)));

        if (! isset($record['name'], $record['tickers'], $record['filings']['recent'], $record['filings']['files'])) {
            throw new RemoteException(self::KEY, sprintf('The record of the company %d is not one: its format changed.', $number));
        }

        $filings = $this->read($record['filings']['recent'], $since);

        foreach ($record['filings']['files'] as $older) {
            if (null === $since || $older['filingTo'] >= $since->format('Y-m-d')) {
                array_push($filings, ...$this->read($this->requestJson('GET', $this->addressOf($older['name'])), $since));
            }
        }

        usort($filings, static fn (Filing $first, Filing $second): int => $first->acceptedAt <=> $second->acceptedAt);

        return new CompanyRecord($number, $record['name'], $record['tickers'], $filings);
    }

    /**
     * @param array<string, list<mixed>> $columns a page of filings: one list by column
     *
     * @return list<Filing>
     */
    private function read(
        array $columns,
        ?DateTimeInterface $since
    ): array {
        foreach (self::COLUMNS as $column) {
            if (! isset($columns[$column]) || count($columns[$column]) !== count($columns[self::COLUMNS[0]])) {
                throw new RemoteException(self::KEY, sprintf('The filings say nothing of "%s": their format changed.', $column));
            }
        }

        $filings = [];

        foreach ($columns['acceptanceDateTime'] as $index => $accepted) {
            $acceptedAt = new DateTimeImmutable($accepted)->setTimezone(new DateTimeZone('UTC'));

            if (null === $since || $acceptedAt >= $since) {
                $filings[] = new Filing(
                    $columns['accessionNumber'][$index],
                    $columns['form'][$index],
                    array_values(array_filter(explode(',', (string) $columns['items'][$index]))),
                    $acceptedAt,
                );
            }
        }

        return $filings;
    }

    private function addressOf(string $file): string
    {
        return $this->url.'/submissions/'.$file;
    }
}
