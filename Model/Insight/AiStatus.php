<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model\Insight;

use Magento\Framework\Phrase;

enum AiStatus: string
{
    case Pending = 'pending';
    case Complete = 'complete';
    case Failed = 'failed';

    public function label(): Phrase
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Complete => __('Complete'),
            self::Failed => __('Failed'),
        };
    }
}
