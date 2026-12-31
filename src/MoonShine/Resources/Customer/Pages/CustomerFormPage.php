<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\Pages;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use SchilinskiAlexander\MoonShineShop\MoonShine\Resources\Customer\CustomerResource;

/**
 * Felder kommen aus `CustomerResource::formFields()`, hier nur die Validierung.
 *
 * @extends FormPage<CustomerResource, Model>
 */
class CustomerFormPage extends FormPage
{
    protected function rules(DataWrapperContract $item): array
    {
        $user = $item->getOriginal();

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique($user->getTable(), 'email')->ignore($user->getKey())],
        ];
    }
}
