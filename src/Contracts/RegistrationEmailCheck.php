<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\Contracts;

/**
 * Prüft bei der Registrierung, ob eine E-Mail-Adresse nach Spam aussieht
 * (z. B. Wegwerf-Postfächer, typische Bot-Muster).
 *
 * Standard: alle Adressen erlaubt.
 */
interface RegistrationEmailCheck
{
    /**
     * Grund für die Ablehnung, sonst null.
     */
    public function reason(string $email): ?string;
}
