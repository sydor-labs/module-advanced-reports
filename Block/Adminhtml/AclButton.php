<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Block\Adminhtml;

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * Navigation button shown only to admins allowed to use its target; configured through di.xml virtual types.
 */
class AclButton implements ButtonProviderInterface
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly UrlInterface $urlBuilder,
        private readonly string $label,
        private readonly string $route,
        private readonly string $aclResource,
        private readonly string $cssClass = '',
        private readonly int $sortOrder = 10
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    #[\Override]
    public function getButtonData(): array
    {
        if (!$this->authorization->isAllowed($this->aclResource)) {
            return [];
        }

        return [
            'label' => __($this->label),
            'class' => $this->cssClass,
            'on_click' => sprintf("location.href = '%s';", $this->urlBuilder->getUrl($this->route)),
            'sort_order' => $this->sortOrder,
        ];
    }
}
