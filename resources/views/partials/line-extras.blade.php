{{--
    Erweiterungen je Position (z. B. Vorschau einer Gestaltung) aus `moonshine-shop.line_item_partials`.
    Jedes Partial erhält `$meta` (verborgene Positionsdaten), `$context` (cart, checkout, order) und `$productId`.
--}}
@foreach ((array) config('moonshine-shop.line_item_partials', []) as $partial)
    @include($partial, ['meta' => $meta ?? [], 'context' => $context, 'productId' => $productId ?? null])
@endforeach
