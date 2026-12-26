<?php

namespace App\Enums;

enum BugSeverity: string
{
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';
    case S4 = 's4';

    public function label(): string
    {
        return match ($this) {
            self::S1 => 'S1 - Critical',
            self::S2 => 'S2 - High',
            self::S3 => 'S3 - Medium',
            self::S4 => 'S4 - Low',
        };
    }

    public function code(): string
    {
        return strtoupper($this->value);
    }

    public function routingSummary(): string
    {
        return match ($this) {
            self::S1 => 'Added to active sprint immediately',
            self::S2 => 'Flagged for PM and PO: plan within 1 working day',
            self::S3, self::S4 => 'Placed at top of backlog with label Needs triage',
        };
    }

    public function priority(): ItemPriority
    {
        return match ($this) {
            self::S1 => ItemPriority::Urgent,
            self::S2 => ItemPriority::High,
            self::S3 => ItemPriority::Medium,
            self::S4 => ItemPriority::Low,
        };
    }
}
