<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Report;

use DateTimeImmutable;
use Magento\Framework\Exception\InputException;

/**
 * Normalized report parameters: store-local period, scope and dimension filters.
 * Invariants are checked here; unknown store or status values are harmless because they are bound as SQL params.
 */
class ReportFilter
{
    public const string FILTER_ORDER_STATUS = 'order_status';
    public const string FILTER_CUSTOMER_GROUP = 'customer_group_id';
    public const string FILTER_PAYMENT_METHOD = 'payment_method';
    public const string FILTER_SHIPPING_METHOD = 'shipping_method';
    public const string FILTER_PRODUCT_TYPE = 'product_type';
    public const string OPTION_BREAKDOWN = 'breakdown_by';

    /**
     * @param string[] $orderStatuses
     * @param int[] $customerGroupIds
     * @param string[] $paymentMethods
     * @param string[] $shippingMethods
     * @param string[] $productTypes
     */
    private function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly Granularity $granularity,
        public readonly ?int $websiteId,
        public readonly ?int $storeId,
        public readonly array $orderStatuses,
        public readonly array $customerGroupIds,
        public readonly array $paymentMethods,
        public readonly array $shippingMethods,
        public readonly ?Dimension $breakdownBy = null,
        public readonly array $productTypes = []
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @throws InputException
     */
    public static function fromArray(array $data, int $maxRangeDays): self
    {
        $from = self::parseDay($data['from'] ?? null, 'from');
        $to = self::parseDay($data['to'] ?? null, 'to');
        if ($from > $to) {
            throw new InputException(__('The period start must not be later than its end.'));
        }
        $days = self::countDays($from, $to);
        if ($days > $maxRangeDays) {
            throw new InputException(__('The period is too long: %1 days, maximum is %2.', $days, $maxRangeDays));
        }

        $granularity = Granularity::tryFrom((string)($data['granularity'] ?? Granularity::Day->value));
        if ($granularity === null) {
            throw new InputException(__('Unknown granularity "%1".', $data['granularity']));
        }
        $breakdownBy = null;
        if (($data[self::OPTION_BREAKDOWN] ?? '') !== '' && $data[self::OPTION_BREAKDOWN] !== null) {
            $breakdownBy = Dimension::tryFrom((string)$data[self::OPTION_BREAKDOWN])
                ?? throw new InputException(__('Unknown breakdown "%1".', $data[self::OPTION_BREAKDOWN]));
        }

        return new self(
            $from,
            $to,
            $granularity,
            self::optionalId($data['website_id'] ?? null),
            self::optionalId($data['store_id'] ?? null),
            self::stringList($data[self::FILTER_ORDER_STATUS] ?? []),
            self::intList($data[self::FILTER_CUSTOMER_GROUP] ?? []),
            self::stringList($data[self::FILTER_PAYMENT_METHOD] ?? []),
            self::stringList($data[self::FILTER_SHIPPING_METHOD] ?? []),
            $breakdownBy,
            self::stringList($data[self::FILTER_PRODUCT_TYPE] ?? [])
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'granularity' => $this->granularity->value,
            'website_id' => $this->websiteId,
            'store_id' => $this->storeId,
            self::FILTER_ORDER_STATUS => $this->orderStatuses,
            self::FILTER_CUSTOMER_GROUP => $this->customerGroupIds,
            self::FILTER_PAYMENT_METHOD => $this->paymentMethods,
            self::FILTER_SHIPPING_METHOD => $this->shippingMethods,
            self::OPTION_BREAKDOWN => $this->breakdownBy?->value,
            self::FILTER_PRODUCT_TYPE => $this->productTypes,
        ];
    }

    /**
     * Identity of everything except the period, which is stored in its own columns.
     */
    public function hash(): string
    {
        $data = $this->toArray();
        unset($data['from'], $data['to']);
        // Added in later versions: leaving them out when unset keeps hashes of earlier snapshots stable.
        if ($data[self::OPTION_BREAKDOWN] === null) {
            unset($data[self::OPTION_BREAKDOWN]);
        }
        if ($data[self::FILTER_PRODUCT_TYPE] === []) {
            unset($data[self::FILTER_PRODUCT_TYPE]);
        }

        return hash('sha256', (string)json_encode($data));
    }

    /**
     * The period of the same length that ends the day before this one starts.
     */
    public function previousPeriod(): self
    {
        $length = self::countDays($this->from, $this->to);
        $to = (new DateTimeImmutable($this->from))->modify('-1 day');
        $from = $to->modify(sprintf('-%d days', $length - 1));

        return new self(
            $from->format('Y-m-d'),
            $to->format('Y-m-d'),
            $this->granularity,
            $this->websiteId,
            $this->storeId,
            $this->orderStatuses,
            $this->customerGroupIds,
            $this->paymentMethods,
            $this->shippingMethods,
            $this->breakdownBy,
            $this->productTypes
        );
    }

    /**
     * Dimension filters that are set, keyed by FILTER_* constant.
     *
     * @return array<string, array<int, int|string>>
     */
    public function getDimensionFilters(): array
    {
        return array_filter([
            self::FILTER_ORDER_STATUS => $this->orderStatuses,
            self::FILTER_CUSTOMER_GROUP => $this->customerGroupIds,
            self::FILTER_PAYMENT_METHOD => $this->paymentMethods,
            self::FILTER_SHIPPING_METHOD => $this->shippingMethods,
            self::FILTER_PRODUCT_TYPE => $this->productTypes,
        ]);
    }

    /**
     * Keys of every filter and option that is set, to check them against what a report type supports.
     *
     * @return string[]
     */
    public function getUsedOptions(): array
    {
        $options = array_keys($this->getDimensionFilters());
        if ($this->breakdownBy !== null) {
            $options[] = self::OPTION_BREAKDOWN;
        }

        return $options;
    }

    private static function parseDay(mixed $value, string $field): string
    {
        $day = is_string($value) ? DateTimeImmutable::createFromFormat('!Y-m-d', $value) : false;
        if ($day === false || $day->format('Y-m-d') !== $value) {
            throw new InputException(__('"%1" must be a date in YYYY-MM-DD format.', $field));
        }

        return $value;
    }

    private static function countDays(string $from, string $to): int
    {
        return (int)(new DateTimeImmutable($from))->diff(new DateTimeImmutable($to))->days + 1;
    }

    private static function optionalId(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int)$value;
    }

    /**
     * Sorted unique values keep the hash independent of the order options were picked in.
     *
     * @return string[]
     */
    private static function stringList(mixed $values): array
    {
        $list = array_values(array_unique(array_map('strval', array_filter((array)$values, static fn ($value): bool => (string)$value !== ''))));
        sort($list);

        return $list;
    }

    /**
     * @return int[]
     */
    private static function intList(mixed $values): array
    {
        $list = array_values(array_unique(array_map('intval', array_filter((array)$values, 'is_numeric'))));
        sort($list);

        return $list;
    }
}
