<?php

declare(strict_types=1);

namespace Sydor\AdvancedReports\Model;

use Magento\Framework\Phrase;

/**
 * Who asked for the snapshot; retention rules differ per source.
 */
enum SnapshotSource: string
{
    case Manual = 'manual';
    case Cron = 'cron';
    case Api = 'api';

    public function label(): Phrase
    {
        return match ($this) {
            self::Manual => __('Manual'),
            self::Cron => __('Scheduled'),
            self::Api => __('API'),
        };
    }
}
