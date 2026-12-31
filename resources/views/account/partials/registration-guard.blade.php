{{-- Spamschutz von Registrierung und Kasse: Honeypot, Zeitstempel, JavaScript-Nachweis (siehe RegistrationGuard). --}}
@php($guardTimestamp = \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::timestamp())
<style nonce="{{ shop_csp_nonce() }}">.shop-guard-trap { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }</style>
<div aria-hidden="true" class="shop-guard-trap">
    <label for="reg-{{ \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::HONEYPOT_FIELD }}">Website</label>
    <input type="text" id="reg-{{ \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::HONEYPOT_FIELD }}" name="{{ \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::HONEYPOT_FIELD }}" value="" tabindex="-1" autocomplete="off">
</div>
<input type="hidden" name="{{ \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::TIMESTAMP_FIELD }}" value="{{ $guardTimestamp }}">
<input type="hidden" name="{{ \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::JS_FIELD }}" value="" data-human="{{ \SchilinskiAlexander\MoonShineShop\Support\RegistrationGuard::jsToken($guardTimestamp) }}">
<script nonce="{{ shop_csp_nonce() }}">
    // Erst bei echter Bedienung setzen: Bots ohne Browser schicken das Feld leer.
    (() => {
        const field = document.currentScript.previousElementSibling;
        const set = () => { field.value = field.dataset.human; };
        ['pointerdown', 'keydown', 'focusin', 'touchstart'].forEach((type) => field.form?.addEventListener(type, set, { once: true }));
        field.form?.addEventListener('submit', set);
    })();
</script>
<noscript><p class="text-sm">{{ $guardNoscript ?? __('moonshine-shop::account.guard.no_js') }}</p></noscript>
