<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Exception\NoSuchEntityException;
use Sydor\AdvancedReports\Api\ReportTypeInterface;

class ReportTypePool
{
    /**
     * @var array<string, ReportTypeInterface>
     */
    private readonly array $reportTypes;

    /**
     * @param ReportTypeInterface[] $reportTypes
     */
    public function __construct(array $reportTypes = [])
    {
        $byCode = [];
        foreach ($reportTypes as $reportType) {
            $byCode[$reportType->getCode()] = $reportType;
        }
        $this->reportTypes = $byCode;
    }

    /**
     * @throws NoSuchEntityException
     */
    public function get(string $code): ReportTypeInterface
    {
        if (!isset($this->reportTypes[$code])) {
            throw new NoSuchEntityException(__('Unknown report type "%1".', $code));
        }

        return $this->reportTypes[$code];
    }

    /**
     * @return array<string, ReportTypeInterface>
     */
    public function getAll(): array
    {
        return $this->reportTypes;
    }
}
