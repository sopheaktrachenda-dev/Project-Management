<?php

namespace App\Enums;

enum ProjectProfile: string
{
    case Lite = 'lite';
    case Standard = 'standard';
    case Formal = 'formal';

    public function label(): string
    {
        return match ($this) {
            self::Lite => 'Lite',
            self::Standard => 'Standard',
            self::Formal => 'Formal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Lite => 'Small, short internal projects. Sprints page is hidden.',
            self::Standard => 'Balanced agile delivery with backlog, board, and sprints.',
            self::Formal => 'High-criticality, contracted, or external customer delivery.',
        };
    }

    public function supportsSprints(): bool
    {
        return $this !== self::Lite;
    }
}
