<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Fields;

use Closure;
use MoonShine\UI\Fields\Number;

/**
 * Zahl, die als Ganzzahl gespeichert und im Admin mit zwei Nachkommastellen
 * bearbeitet wird (Cent ↔ Euro, Basispunkte ↔ Prozent).
 */
abstract class ScaledNumber extends Number
{
    protected int $factor = 100;

    abstract protected function unitSymbol(): string;

    protected function booted(): void
    {
        parent::booted();

        $this->step(0.01)->min(0);

        if ($this->unitSymbol() !== '') {
            $this->suffix($this->unitSymbol());
        }
    }

    protected function reformatFilledValue(mixed $data): mixed
    {
        if ($data === null || $data === '') {
            return null;
        }

        return round(((int) $data) / $this->factor, 2);
    }

    protected function resolvePreview(): string
    {
        $value = $this->toValue();

        if ($value === null || $value === '') {
            return '';
        }

        return trim(number_format((float) $value, 2, ',', '.').' '.$this->unitSymbol());
    }

    protected function resolveOnApply(): ?Closure
    {
        return function (mixed $item): mixed {
            $value = $this->getRequestValue();

            if ($value === false || $value === null || $value === '') {
                if ($this->isNullable()) {
                    data_set($item, $this->getColumn(), null);
                }

                return $item;
            }

            $number = (float) str_replace(',', '.', (string) $value);

            data_set($item, $this->getColumn(), (int) round($number * $this->factor));

            return $item;
        };
    }
}
