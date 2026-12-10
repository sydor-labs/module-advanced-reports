<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Phrase;

enum SnapshotStatus: string
{
    case Processing = 'processing';
    case Complete = 'complete';
    case Failed = 'failed';

    public function label(): Phrase
    {
        return match ($this) {
            self::Processing => __('Processing'),
            self::Complete => __('Complete'),
            self::Failed => __('Failed'),
        };
    }
}
