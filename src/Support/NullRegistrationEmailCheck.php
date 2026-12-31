<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Support;

use SchilinskiAlexander\MoonShineShop\Contracts\RegistrationEmailCheck;

final class NullRegistrationEmailCheck implements RegistrationEmailCheck
{
    public function reason(string $email): ?string
    {
        return null;
    }
}
