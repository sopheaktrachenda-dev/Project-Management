<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'To do',
            self::InProgress => 'In progress',
            self::Review => 'Review',
            self::Done => 'Done',
        };
    }

    public function position(): int
    {
        return match ($this) {
            self::Todo => 1,
            self::InProgress => 2,
            self::Review => 3,
            self::Done => 4,
        };
    }

    /**
     * @return list<self>
     */
    public static function ordered(): array
    {
        return [
            self::Todo,
            self::InProgress,
            self::Review,
            self::Done,
        ];
    }
}
