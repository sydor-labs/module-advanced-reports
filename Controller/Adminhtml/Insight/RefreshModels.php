<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Controller\Adminhtml\Insight;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Exception\LocalizedException;
use Sydor\AdvancedReports\Model\Insight\ModelCatalog;
use Sydor\AiConnector\Exception\AiException;
use Sydor\AiConnector\Model\Source\Provider;

class RefreshModels extends Action implements HttpPostActionInterface
{
    public const string ADMIN_RESOURCE = 'Sydor_AdvancedReports::config';

    public function __construct(
        Context $context,
        private readonly JsonFactory $jsonFactory,
        private readonly ModelCatalog $catalog,
        private readonly Provider $providers
    ) {
        parent::__construct($context);
    }

    #[\Override]
    public function execute(): Json
    {
        $result = $this->jsonFactory->create();
        $provider = $this->getRequest()->getParam('provider');
        if (!is_string($provider) || !in_array($provider, $this->providers->getCodes(), true)) {
            return $result->setHttpResponseCode(400)->setData(['message' => __('Select a valid AI provider.')]);
        }

        try {
            return $result->setData($this->catalog->refresh($provider));
        } catch (AiException $e) {
            $message = match ($e->getCode()) {
                401, 403 => __('The provider rejected the credentials. Check the API key in Sydor > AI Providers.'),
                429 => __('The provider rate limit was reached. Try refreshing the models later.'),
                default => __('The provider could not list its models. Try again or check its API settings.'),
            };

            return $result->setHttpResponseCode(502)->setData(['message' => $message]);
        } catch (LocalizedException $e) {
            return $result->setHttpResponseCode(400)->setData(['message' => $e->getMessage()]);
        }
    }
}
