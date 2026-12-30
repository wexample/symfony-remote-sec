## A company's results

```php
$record = $sec->getRecord(1045810, since: new DateTimeImmutable('-10 days'));

$record->name;                    // "NVIDIA CORP"
$record->tickers;                 // ["NVDA"]
$record->filings;                 // all it filed since then, oldest first

foreach ($record->getResults() as $filing) {
    $filing->acceptedAt;          // 2026-11-17 21:20:51 UTC: when it became public
    $filing->items;               // ["2.02", "9.01"]
    $filing->reference;           // "0001045810-26-000088"
}
```

The last thousand filings come in one request, which takes most companies back several years; without `since`, or with an older one, each page before asks one more.

Results are a form `8-K` whose items hold `2.02`. A company may file one for more than its quarter: Tesla tells its deliveries this way too, at the start of each. **A foreign company has none** — Alibaba, TSMC file a `6-K` whatever they tell —, and a fund has no results at all.

## The number of a company

`getRecord()` takes the number the SEC gives a company, its CIK: 1045810 for Nvidia. It is in the address of its page on `sec.gov`. An application keeps the numbers of the companies it follows, and checks each against the `tickers` of the record: a number mistyped is another company's.
