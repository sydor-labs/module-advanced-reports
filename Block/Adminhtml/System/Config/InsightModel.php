<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Block\Adminhtml\System\Config;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Sydor\AdvancedReports\Model\Config;
use Sydor\AdvancedReports\Model\Insight\ModelCatalog;
use Sydor\AiConnector\Model\Source\Provider;

class InsightModel extends Field
{
    protected $_template = 'Sydor_AdvancedReports::system/config/insight-model.phtml';

    public function __construct(
        Context $context,
        private readonly Config $config,
        private readonly Provider $providers,
        private readonly ModelCatalog $catalog,
        private readonly Json $json,
        SecureHtmlRenderer $secureRenderer,
        array $data = []
    ) {
        parent::__construct($context, $data, $secureRenderer);
    }

    protected function _getElementHtml(AbstractElement $element): string
    {
        $catalogs = [];
        foreach ($this->providers->getCodes() as $provider) {
            $catalogs[$provider] = $this->catalog->getCached($provider);
        }

        $selected = (string)$element->getValue();
        $options = $catalogs[$this->config->getAiProvider()]['options'] ?? [];
        if ($selected !== '' && !in_array($selected, array_column($options, 'value'), true)) {
            $options[] = ['value' => $selected, 'label' => $selected];
        }
        array_unshift($options, ['value' => '', 'label' => __('-- Please Select --')]);
        $element->setValues($options);

        $this->assign('selectHtml', parent::_getElementHtml($element));
        $this->assign('initJson', $this->json->serialize([
            'Sydor_AdvancedReports/js/insight-model' => [
                'providerId' => 'sydor_advreports_ai_provider',
                'url' => $this->getUrl('sydor_advreports/insight/refreshModels'),
                'catalogs' => $catalogs,
            ],
        ]));

        return $this->_toHtml();
    }
}
