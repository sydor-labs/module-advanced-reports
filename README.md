# Sydor_AdvancedReports

Advanced sales reports for Magento 2 Open Source and Adobe Commerce.

The module keeps its own daily aggregates of sales data, refreshed incrementally in the background, and builds
**report snapshots** on top of them: saved results for a period, scope and set of filters, compared with the
previous period, with rule-based anomaly indicators, export and optional AI explanations. Admin pages never
query `sales_order` directly, so reports stay fast on large order tables. Core tables and core reports are not
changed.

## Features

- **Reports**
  - *Sales Overview* – orders, items, revenue, discounts, refunds, net revenue, average order value,
    cancel and refund rates per day, week or month.
  - *Sales Breakdown* – the same metrics per order status, customer group, payment method, shipping
    method or store view.
  - *Product Performance* – best-selling products with their revenue change against the previous period.
- **Filters**: period, website, store view, order status, customer group, payment and shipping method,
  product type.
- **Snapshots**: one saved report per type, period and filters, with status, data freshness and a warning when
  orders changed after generation. Snapshots can be regenerated, pinned and deleted.
- **Comparison and indicators**: every report is compared with the previous period of the same length;
  configurable rules flag notable revenue, order and average order value changes and growing cancel or refund
  rates.
- **Scheduled reports**: yesterday, last week, last month and month to date, for all stores and optionally
  per website.
- **Export**: CSV (with protection against spreadsheet formula injection), JSON and Excel XML.
- **AI insights (optional)**: a short explanation from a configured AI provider, built only from aggregated metrics.
- **Retention**: tiered lifetimes per report source and period length; pinned reports are kept forever.
- **REST API**: read and delete report snapshots.
- **Granular ACL** for viewing, generating, deleting, exporting, AI insights and rebuilding statistics.

## Requirements

- Magento Open Source / Adobe Commerce 2.4.7 or newer
- PHP 8.3, 8.4 or 8.5

## Installation

Run these commands from the Magento project root. If you previously installed either module under `app/code/`,
move those copies outside `app/code/` before installing with Composer. Advanced Reports requires
`sydor-labs/module-ai-connector`, which Composer installs automatically.

### From GitHub (Composer VCS)

Add both GitHub repositories to the Magento project's Composer configuration.

```bash
composer config repositories.sydor-ai-connector vcs https://github.com/sydor-labs/module-ai-connector.git
composer config repositories.sydor-advanced-reports vcs https://github.com/sydor-labs/module-advanced-reports.git
composer require sydor-labs/module-advanced-reports:^1.0
```

### From Packagist

Once both packages are listed on Packagist, run `composer require sydor-labs/module-advanced-reports:^1.0`.

### Magento setup

```bash
bin/magento module:enable Sydor_AiConnector Sydor_AdvancedReports
bin/magento setup:upgrade
bin/magento cache:clean
```

Build the aggregated data for the existing order history once, from the CLI:

```bash
bin/magento advreports:aggregate --full
```

On large stores run it outside peak hours; it processes the history in one-week chunks per store and does not
lock order tables. After that, cron keeps the data up to date.

## Business value

- **Faster recurring review.** Schedule daily, weekly or monthly Sales Overview snapshots for the whole
  business and individual websites. Each snapshot includes the previous period, so a manager can review
  changes without preparing a second report.
- **Find where to investigate.** When the refund rate rises by the configured threshold, the overview flags
  the change. Sales Breakdown lets operations compare store views or shipping methods to see where the
  increase is concentrated.
- **Keep the figures used in a decision.** Pin the snapshot used for a trading review and export it for
  finance or operations. The snapshot records the figures as generated and shows when order data has changed.

### Comparison with built-in Magento reports

| Area | Built-in Magento reports | Advanced Reports |
|---|---|---|
| Coverage | Dedicated reports for orders, tax, invoicing, shipping, refunds and coupons, plus product reports such as Bestsellers | Sales Overview, Sales Breakdown and Product Performance with sales metrics and changes against the previous period |
| Analysis | Date range, store and status filters in sales reports | Previous period of equal length, indicators with configurable thresholds and breakdowns by status, customer group, payment method, shipping method or store view |
| Freshness | Stored statistics with manual refresh. Orders, invoicing, refunds and bestsellers have nightly aggregation jobs | Incremental recalculation of days affected by changed orders, every five minutes by default |
| Recurring review | Reports generated in Admin, with CSV and Excel XML export for sales reports | Scheduled and on-demand snapshots, pinning, retention rules, CSV, Excel XML and JSON export |
| Explanations | Figures in dedicated report grids | Rule-based indicators and optional AI summaries, risks and suggested checks |

Adobe documents the built-in report filters, exports and statistics refresh. [Sales reports](https://experienceleague.adobe.com/en/docs/commerce-admin/start/reporting/sales-reports) · [Reports menu](https://experienceleague.adobe.com/en/docs/commerce-admin/start/reporting/reports-menu)

## Configuration

Go to **Stores > Configuration > Sydor > Advanced Reports** in Admin. Settings apply at the default scope.
Magento evaluates cron expressions in the configured Admin time zone.

### Reports and Aggregation

| Group and setting | Default | Effect |
|---|---|---|
| Reports > Maximum Report Period, Days | `731` | Maximum number of days for a manually generated report |
| Aggregation > Incremental Update Schedule | `*/5 * * * *` | Cron recalculates the store-local days affected by changed orders |

### Scheduled Reports

Enable scheduled reports to see the period, website and schedule settings.

| Setting | Default | Effect |
|---|---|---|
| Generate Scheduled Reports | Yes | Enables automatic Sales Overview snapshots |
| Periods | Yesterday, Last Week, Last Month | Select any combination of those periods and Month to Date. Weeks run Monday through Sunday. Month to Date ends yesterday and returns the previous month on the first day of a new month |
| Also Generate per Website | No | Adds a snapshot for each website to the all-store snapshot |
| Schedule | `30 1 * * *` | Runs scheduled snapshot generation at 01:30 daily by default |

### Anomaly Indicators

Each rule compares the report with the preceding period of the same length. Set a change threshold to
`0` to disable that rule. Rates are compared in percentage points.

| Setting | Default | Effect |
|---|---|---|
| Revenue Change, % | `20` | Flags revenue growth or decline at the threshold |
| Orders Count Change, % | `20` | Flags growth or decline in the number of orders at the threshold |
| Average Order Value Change, % | `15` | Flags growth or decline in average order value at the threshold |
| Cancel and Refund Rate Growth, Percentage Points | `5` | Flags an increase of five or more percentage points in either rate by default |
| Minimum Orders | `10` | Suppresses indicators when both periods have fewer orders than the threshold. Set `0` to include periods at any volume |

### AI Insights

Enable AI Insights to see the provider, model and cron settings.

| Setting | Default | Effect |
|---|---|---|
| Enable AI Insights | No | Enables background generation of AI explanations for reports |
| Provider | Claude | Selects Gemini, Claude, OpenAI or Perplexity |
| Model | Unset | Selects a model from the chosen provider's list. **Refresh Models** requests the list manually. Magento reuses the cached list for the current API key and prompts for a refresh after 12 hours |
| Request Timeout, Seconds | `120` | Timeout for one API attempt, with a minimum of five seconds |
| Reports per Cron Run | `10` | Maximum number of queued reports processed in one run |
| Schedule | `*/5 * * * *` | Processes queued AI explanations every five minutes by default |

### Retention

Retention uses days. Set a retention period to `0` to keep the corresponding data indefinitely. Pinned
snapshots are excluded from automatic deletion.

| Setting | Default | Effect |
|---|---|---|
| Manually Generated Reports | `90` | Retention for snapshots generated manually or through the API |
| Scheduled Daily Reports | `90` | Retention for one-day scheduled snapshots |
| Scheduled Weekly Reports | `365` | Retention for scheduled snapshots covering two to seven days |
| Scheduled Monthly and Longer Reports | `0` | Retention for scheduled snapshots covering at least eight days |
| Failed Reports | `7` | Retention for snapshots whose report generation failed |
| Aggregated Data | `0` | Retention for the daily sales and product aggregates. A finite period must be at least twice **Maximum Report Period, Days** so both report periods can be rebuilt |
| Cleanup Schedule | `0 3 * * *` | Runs cleanup at 03:00 daily by default |

Aggregates preserve reporting history when older orders have been archived or deleted.

## Cron

All jobs run in their own cron group `sydor_advreports` (separate process), so long aggregation runs do not
delay core jobs such as emails or indexers. Magento cron must be configured as usual.

| Job | Default schedule | What it does |
|---|---|---|
| `sydor_advreports_refresh_aggregates` | every 5 minutes | Recalculates only the days of orders changed since the previous run; runs a full rebuild when an admin requested one |
| `sydor_advreports_scheduled_snapshots` | 01:30 | Generates the scheduled reports |
| `sydor_advreports_insights` | every 5 minutes | Requests AI explanations for new reports in small batches |
| `sydor_advreports_cleanup` | 03:00 | Applies retention and fails reports stuck in processing for 30 minutes |

Schedules are configurable in **Stores > Configuration > Sydor > Advanced Reports**.

## CLI

```bash
bin/magento advreports:aggregate                                   # incremental update
bin/magento advreports:aggregate --full                            # rebuild the whole history
bin/magento advreports:aggregate --from=2026-01-01 --to=2026-01-31 # rebuild a range of days
```

Days are store-local days. Runs are protected by a lock: a second run started at the same time exits without
doing anything.

## Admin

**Reports > Advanced Reports > Report Snapshots** lists reports with filters, bookmarks and mass delete.
*Generate Report* opens the form; the details page shows totals against the previous period, indicators, the
breakdown table, the AI explanation and buttons to regenerate, pin, export and delete.

### ACL

| Resource | Allows |
|---|---|
| `Sydor_AdvancedReports::snapshot_view` | Listing, details page, REST read |
| `Sydor_AdvancedReports::snapshot_generate` | Generate, regenerate, pin |
| `Sydor_AdvancedReports::snapshot_delete` | Delete, mass delete, REST delete |
| `Sydor_AdvancedReports::export` | Export files |
| `Sydor_AdvancedReports::ai_insights` | See and request AI explanations |
| `Sydor_AdvancedReports::statistics_refresh` | Request a full rebuild of aggregated data |
| `Sydor_AdvancedReports::config` | Configuration section |

## Metrics

Aggregated data stores only additive sums and counters; every ratio is calculated after summing, never
averaged across days. Amounts are converted to the global base currency with `base_to_global_rate`, as core
reports do, so stores with different currencies can be summed.

| Metric | Definition |
|---|---|
| Revenue | `base_grand_total − base_total_canceled` (core "total income") |
| Net revenue | Revenue − refunded |
| Average order value | Revenue / (orders − canceled orders) |
| Cancel rate | Canceled orders / orders |
| Refund rate | Refunded / gross revenue |
| Discount rate | Discounts / subtotal |

Every order belongs to the store-local day it was **created**. Refunds and cancellations made later are
attributed to that day as well, and the incremental update recalculates it.

### Why figures can differ from Magento Reports

- Core Orders reports can use order creation or update date. Advanced Reports assigns orders to their creation date.
- Product revenue is the row total minus discounts of top-level order items, without tax and shipping.

## Using AI Insights

Configure an API key for the chosen provider before using **Refresh Models**. After changing the API key,
refresh the list again. To queue an explanation for an existing snapshot, open it and select **Explain with AI**.

- Only an allowlisted payload is sent: report type, periods, totals, changes against the previous period,
  indicators and per-period or per-dimension rows. No customer data, emails, addresses, IPs, payment details or
  product names leave Magento.
- Requests run in cron, a few reports per run; unchanged figures reuse the previous answer.
- Any provider error is stored on the report and shown on the details page; the report itself keeps working.
- The answer is written in the language of the default locale and is marked as AI-generated.

## REST API

| Method | Route | ACL |
|---|---|---|
| `GET` | `/V1/advreports/snapshots/:snapshotId` | `snapshot_view` |
| `GET` | `/V1/advreports/snapshots?searchCriteria[...]` | `snapshot_view` |
| `DELETE` | `/V1/advreports/snapshots/:snapshotId` | `snapshot_delete` |

`filters`, `report_data`, `comparison`, `indicators` and `ai_insight` are JSON strings: their structure depends
on the report type.

## Extension points

- `Sydor\AdvancedReports\Api\ReportTypeInterface` – add a report type through the `reportTypes` argument of
  `Sydor\AdvancedReports\Model\ReportTypePool` in `di.xml`.
- `Sydor\AdvancedReports\Model\ResourceModel\Aggregate\AbstractAggregate` – add an aggregate through the
  `aggregates` argument of `Sydor\AdvancedReports\Model\Aggregation\AggregateRefresher`; it gets incremental
  refresh, rebuilds, retention and status tracking.
- `Sydor\AdvancedReports\Api\InsightClientInterface` – use another AI provider with a `di.xml` preference.
- `Sydor\AdvancedReports\Api\SnapshotRepositoryInterface` – the service contract for snapshots.

## Known limitations

- Deleting orders or changing a store's timezone is not detected by the incremental update; run
  `bin/magento advreports:aggregate --full` afterwards.
- Scheduled report periods are calculated in the default-scope timezone.
- The Product Performance report keeps the 500 best-selling products of a period; totals include all products.
- Adobe Commerce admin role scopes (restricting roles to websites) are not applied to reports.

## Development

```bash
vendor/bin/phpcs --standard=phpcs.xml.dist
vendor/bin/phpstan analyse
vendor/bin/phpunit                    # unit tests
```

Integration tests live in `Test/Integration` and run with Magento's integration test framework.

## License

MIT, see [LICENSE](LICENSE).
