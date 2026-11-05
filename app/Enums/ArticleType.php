<?php

namespace App\Enums;

enum ArticleType: string
{
    case Travel = 'travel';
    case Note = 'note';

    /** URL segment used by the admin and the frontend. */
    public function segment(): string
    {
        return match ($this) {
            self::Travel => 'travel',
            self::Note => 'notes',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Travel => 'Travel stories',
            self::Note => 'Notes',
        };
    }
}
