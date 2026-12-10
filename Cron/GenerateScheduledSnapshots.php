<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Cron;

use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AdvancedReports\Model\Report\ReportFilter;
use Sydor\AdvancedReports\Model\ReportType\SalesOverview;
use Sydor\AdvancedReports\Model\SnapshotGenerator;
use Sydor\AdvancedReports\Model\SnapshotSource;

/**
 * Generates Sales Overview snapshots for the configured periods, for all stores and optionally per website.
 * Periods are computed in the default-scope timezone; days inside a snapshot still follow each store's timezone.
 */
class GenerateScheduledSnapshots
{
    public function __construct(
        private readonly Config $config,
        private readonly SnapshotGenerator $generator,
        private readonly StoreManagerInterface $storeManager,
        private readonly TimezoneInterface $timezone,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        if (!$this->config->isScheduleEnabled()) {
            return;
        }

        $today = \DateTimeImmutable::createFromInterface($this->timezone->date())->setTime(0, 0);
        $scopes = [null];
        if ($this->config->isScheduledPerWebsite()) {
            foreach ($this->storeManager->getWebsites() as $website) {
                $scopes[] = (int)$website->getId();
            }
        }

        foreach ($this->config->getScheduledPeriods() as $period) {
            $periodData = $period->toFilterData($today);
            if ($periodData['from'] > $periodData['to']) {
                continue;
            }
            foreach ($scopes as $websiteId) {
                try {
                    $this->generator->generate(
                        SalesOverview::CODE,
                        ReportFilter::fromArray($periodData + ['website_id' => $websiteId], PHP_INT_MAX),
                        SnapshotSource::Cron
                    );
                } catch (\Throwable $e) {
                    // One failing scope must not prevent the remaining scheduled snapshots.
                    $this->logger->error(
                        sprintf('Advanced Reports: scheduled snapshot "%s" failed: %s', $period->value, $e->getMessage()),
                        ['exception' => $e]
                    );
                }
            }
        }
    }
}
