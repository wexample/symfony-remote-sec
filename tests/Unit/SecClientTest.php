<?php

namespace Wexample\SymfonyRemoteSec\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Wexample\PhpApi\Common\ClientOptions;
use Wexample\PhpRemote\Exception\RemoteException;
use Wexample\PhpRemote\Interface\RateLimiterInterface;
use Wexample\SymfonyRemote\DependencyInjection\WexampleSymfonyRemoteExtension;
use Wexample\SymfonyRemote\Tests\Traits\TestCase\RemoteTestCaseTrait;
use Wexample\SymfonyRemoteSec\Class\Filing;
use Wexample\SymfonyRemoteSec\DependencyInjection\WexampleSymfonyRemoteSecExtension;
use Wexample\SymfonyRemoteSec\Service\SecClient;

class SecClientTest extends TestCase
{
    use RemoteTestCaseTrait;

    /** @var list<string> */
    private array $asked = [];

    /**
     * A page of filings, newest first as the SEC gives them.
     *
     * @param list<array{string, string, string}> $filings the moment, the form, the items of each
     *
     * @return array<string, list<string>>
     */
    private static function page(array $filings): array
    {
        return [
            'accessionNumber' => array_map(static fn (array $filing): string => '0001045810-'.substr($filing[0], 2, 2).'-000088', $filings),
            'filingDate' => array_map(static fn (array $filing): string => substr($filing[0], 0, 10), $filings),
            'acceptanceDateTime' => array_column($filings, 0),
            'form' => array_column($filings, 1),
            'items' => array_column($filings, 2),
        ];
    }

    /**
     * @param array<string, mixed> $changed
     *
     * @return array<string, array<string, mixed>> by file
     */
    private static function record(array $changed = []): array
    {
        return [
            'CIK0001045810.json' => $changed + [
                'cik' => '0001045810',
                'name' => 'NVIDIA CORP',
                'tickers' => ['NVDA'],
                'filings' => [
                    'recent' => self::page([
                        ['2026-11-17T21:20:51.000Z', '8-K', '2.02,9.01'],
                        ['2026-11-17T21:35:00.000Z', '10-Q', ''],
                        ['2026-09-03T12:00:00.000Z', '8-K/A', '2.02'],
                        ['2026-08-26T20:21:19.000Z', '8-K', '1.02,2.02,9.01'],
                        ['2026-06-24T20:15:00.000Z', '8-K', '5.02'],
                    ]),
                    'files' => [['name' => 'CIK0001045810-submissions-001.json', 'filingCount' => 2, 'filingFrom' => '1998-03-06', 'filingTo' => '2020-12-11']],
                ],
            ],
            'CIK0001045810-submissions-001.json' => self::page([
                ['2020-08-19T20:21:46.000Z', '8-K', '2.02,9.01'],
                ['1998-03-06T05:00:00.000Z', 'S-1', ''],
            ]),
        ];
    }

    /**
     * @param array<string, array<string, mixed>>|null $files
     */
    private function client(?array $files = null): SecClient
    {
        $files ??= self::record();

        return self::build(new MockHttpClient(function (string $method, string $url) use ($files): MockResponse {
            $this->asked[] = basename($url);

            return isset($files[basename($url)]) ? new JsonMockResponse($files[basename($url)]) : new MockResponse('', ['http_code' => 404]);
        }));
    }

    private static function build(HttpClientInterface $httpClient): SecClient
    {
        return new SecClient($httpClient, 'test/1.0', options: new ClientOptions(retries: 1, retryDelay: 0));
    }

    public function testItFollowsTheNormOfTheRemotes(): void
    {
        $this->assertRemoteIsNamed(self::build(new MockHttpClient([])));
        $this->assertRemoteChecksOnce(self::build(...));
    }

    public function testACompanySaysWhenItToldItsResults(): void
    {
        $record = $this->client()->getRecord(1045810);

        $this->assertSame('NVIDIA CORP', $record->name);
        $this->assertSame(['NVDA'], $record->tickers);
        $this->assertCount(7, $record->filings);
        $this->assertSame('S-1', $record->filings[0]->form);
        $this->assertSame([], $record->filings[0]->items);
        $this->assertSame(
            ['2020-08-19 20:21:46', '2026-08-26 20:21:19', '2026-11-17 21:20:51'],
            array_map(static fn (Filing $filing): string => $filing->acceptedAt->format('Y-m-d H:i:s'), $record->getResults())
        );
        $this->assertSame('0001045810-26-000088', $record->getResults()[2]->reference);
        $this->assertSame(['CIK0001045810.json', 'CIK0001045810-submissions-001.json'], $this->asked);
    }

    public function testNoOlderPageIsAskedThanWhatIsWanted(): void
    {
        $record = $this->client()->getRecord(1045810, new DateTimeImmutable('2026-11-17 21:20:51 UTC'));

        $this->assertSame(['8-K', '10-Q'], array_column($record->filings, 'form'));
        $this->assertSame(['CIK0001045810.json'], $this->asked);

        $this->assertCount(6, $this->client()->getRecord(1045810, new DateTimeImmutable('2020-01-01'))->filings);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideChangedRecords(): iterable
    {
        yield 'no name' => [['name' => null]];
        yield 'no filings' => [['filings' => []]];
        yield 'a column missing' => [['filings' => ['recent' => array_diff_key(self::page([['2026-11-17T21:20:51.000Z', '8-K', '2.02']]), ['items' => true]), 'files' => []]]];
        yield 'a column shorter' => [['filings' => ['recent' => ['items' => []] + self::page([['2026-11-17T21:20:51.000Z', '8-K', '2.02']]), 'files' => []]]];
    }

    /**
     * @param array<string, mixed> $changed
     */
    #[DataProvider('provideChangedRecords')]
    public function testARecordThatDoesNotReadIsAChangedFormat(array $changed): void
    {
        $this->expectException(RemoteException::class);
        $this->expectExceptionMessage('format changed');
        $this->client(self::record($changed))->getRecord(1045810);
    }

    public function testANumberThatIsNoneIsAFailure(): void
    {
        $this->expectException(RemoteException::class);
        $this->expectExceptionMessage('404');
        $this->client()->getRecord(1);
    }

    public function testTheExtensionBuildsItFromTheBundlesConfigurationWithItsQuota(): void
    {
        $limiter = new class () implements RateLimiterInterface {
            public function acquire(): void
            {
            }
        };

        $client = $this->buildRemoteService(
            new WexampleSymfonyRemoteSecExtension(),
            SecClient::class,
            ['user_agent' => 'Company admin@example.com', 'options' => ['retries' => 4]],
            prepare: static fn (ContainerBuilder $container) => $container->register(WexampleSymfonyRemoteExtension::SERVICE_RATE_LIMITER_PREFIX.SecClient::KEY, $limiter::class),
        );

        $this->assertEquals(new ClientOptions(timeout: 30, retries: 4, retryDelay: 5), new ReflectionProperty($client, 'options')->getValue($client));
        $this->assertSame(['User-Agent' => 'Company admin@example.com'], new ReflectionProperty($client, 'headers')->getValue($client));
        $this->assertInstanceOf($limiter::class, new ReflectionProperty($client, 'rateLimiter')->getValue($client));
    }
}
