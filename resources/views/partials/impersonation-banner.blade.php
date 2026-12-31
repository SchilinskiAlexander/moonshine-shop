{{-- Hinweisbalken, solange ein Admin als Kunde angemeldet ist („Als Kunde anmelden“). Im Layout ganz oben einbinden. --}}
@if (\SchilinskiAlexander\MoonShineShop\Support\Impersonation::active())
    <style nonce="{{ shop_csp_nonce() }}">
        .shop-impersonation { position: sticky; top: 0; z-index: 60; background: #b42a2f; color: #fff; }
        .shop-impersonation__inner { max-width: 80rem; margin: 0 auto; padding: .5rem 1rem; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem 1rem; font-size: .875rem; }
        .shop-impersonation__text { margin: 0; font-weight: 600; }
        .shop-impersonation__form { margin: 0; }
        .shop-impersonation__button { border: 1px solid #fff; background: transparent; color: #fff; padding: .25rem .75rem; font-weight: 700; cursor: pointer; }
    </style>
    <div role="status" class="shop-impersonation">
        <div class="shop-impersonation__inner">
            <p class="shop-impersonation__text">{{ __('moonshine-shop::account.impersonation.banner', ['name' => (string) auth()->user()?->name]) }}</p>
            <form method="post" action="{{ shop_route('account.impersonation.stop') }}" class="shop-impersonation__form">
                @csrf
                <button type="submit" class="shop-impersonation__button">
                    {{ __('moonshine-shop::account.impersonation.stop') }}
                </button>
            </form>
        </div>
    </div>
@endif
