<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Enums;

enum NoteAuthorType: string
{
    case System = 'system';
    case Admin = 'admin';
    case Customer = 'customer';

    public function toString(): string
    {
        return (string) __('moonshine-shop::enums.note_author_type.'.$this->value);
    }
}
