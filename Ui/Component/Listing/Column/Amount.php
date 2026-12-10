<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Ui\Component\Listing\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Sydor\AdvancedReports\Model\Report\ValueFormatter;

class Amount extends Column
{
    /**
     * @param array<string, mixed> $components
     * @param array<string, mixed> $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly ValueFormatter $formatter,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * @param array<string, mixed> $dataSource
     * @return array<string, mixed>
     */
    #[\Override]
    public function prepareDataSource(array $dataSource): array
    {
        $field = $this->getData('name');
        foreach ($dataSource['data']['items'] ?? [] as $index => $item) {
            $dataSource['data']['items'][$index][$field] = $this->formatter->format($item[$field] ?? null, 'amount');
        }

        return $dataSource;
    }
}
