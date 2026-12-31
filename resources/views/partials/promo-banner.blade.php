{{--
    Aktionsbanner mit Countdown (Rabattregel mit Bannertext, solange sie läuft).
    Im Layout einbinden: @include('moonshine-shop::partials.promo-banner')
    Klasse `promo-banner` für eigene Anpassungen; `$class` ergänzt Klassen (z. B. Lage im Kopf).
--}}
@php
    $promo = \SchilinskiAlexander\MoonShineShop\Support\Promotions::banner();
    $countdownEnd = $promo?->banner_countdown && $promo->ends_at !== null && $promo->ends_at->isFuture() ? $promo->ends_at : null;
    $units = [
        'day' => trans_choice('moonshine-shop::shop.promo.day', 1),
        'days' => trans_choice('moonshine-shop::shop.promo.day', 2),
        'hours' => __('moonshine-shop::shop.promo.hours'),
        'minutes' => __('moonshine-shop::shop.promo.minutes'),
        'seconds' => __('moonshine-shop::shop.promo.seconds'),
        'prefix' => __('moonshine-shop::shop.promo.remaining'),
    ];
@endphp
@if ($promo !== null)
    @php($tag = filled($promo->banner_url) ? 'a' : 'p')
    <{{ $tag }} @if ($tag === 'a') href="{{ $promo->banner_url }}" @endif
        data-promo-banner
        class="promo-banner flex min-w-0 flex-wrap items-center justify-center gap-x-3 gap-y-1 border-2 border-frame bg-white px-3 py-1.5 text-center text-sm text-gray-900 no-underline {{ $class ?? '' }}">
        <span class="label shrink-0 bg-signal px-1.5 py-0.5 text-signal-ink">{{ __('moonshine-shop::shop.promo.label') }}</span>
        <span class="font-semibold">{{ $promo->banner_text }}</span>
        @if ($countdownEnd !== null)
            <span class="tabular font-semibold text-signal-text" role="timer"
                  data-promo-countdown="{{ $countdownEnd->getTimestamp() }}"
                  data-promo-units='@json($units)'>{{ \SchilinskiAlexander\MoonShineShop\Support\Promotions::remaining($countdownEnd) }}</span>
        @endif
    </{{ $tag }}>

    @if ($countdownEnd !== null)
        <script nonce="{{ shop_csp_nonce() }}">
            (() => {
                const el = document.querySelector('[data-promo-countdown]');
                if (!el) { return; }
                const end = Number(el.dataset.promoCountdown) * 1000;
                const u = JSON.parse(el.dataset.promoUnits);
                const tick = () => {
                    let s = Math.floor((end - Date.now()) / 1000);
                    if (s <= 0) {
                        // Aktion vorbei: Banner ausblenden (Preise gelten ab dem nächsten Seitenaufruf).
                        el.closest('[data-promo-banner]')?.remove();
                        clearInterval(timer);
                        return;
                    }
                    const d = Math.floor(s / 86400); s -= d * 86400;
                    const h = Math.floor(s / 3600); s -= h * 3600;
                    const m = Math.floor(s / 60); s -= m * 60;
                    const parts = d > 0
                        ? [d + ' ' + (d === 1 ? u.day : u.days), h + ' ' + u.hours, m + ' ' + u.minutes]
                        : [h + ' ' + u.hours, m + ' ' + u.minutes, s + ' ' + u.seconds];
                    el.textContent = u.prefix + ' ' + parts.join(' ');
                };
                const timer = setInterval(tick, 1000);
                tick();
            })();
        </script>
    @endif
@endif
