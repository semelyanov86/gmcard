import type { TariffPriceModel } from '@/types/tariff/TariffPriceModel';
import type { TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import { useHttp } from '@inertiajs/vue3';
import { tryOnScopeDispose } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

interface TariffQuoteSetup {
    url: string;
    period: TariffPeriod | null;
    /** The price without a promo code that came with the window */
    price: TariffPriceModel;
}

function describeFailure(status: number | null): string {
    switch (status) {
        case 401:
        case 419:
            return 'Сессия истекла. Войдите снова в другой вкладке и повторите расчёт.';
        case 404:
            return 'Тариф больше недоступен. Обновите страницу.';
        case 429:
            return 'Слишком много запросов. Подождите минуту и повторите расчёт.';
        default:
            return 'Не удалось рассчитать стоимость.';
    }
}

/**
 * The price of a request for a tariff plan. The server counts it for every period and promo code, and the sent
 * request returns the price that its user saw.
 */
export function useTariffQuote({ url, period: initialPeriod, price: initialPrice }: TariffQuoteSetup) {
    const http = useHttp<{ period: TariffPeriod | null; promo_code: string | null }, TariffPriceModel>({ period: null, promo_code: null });
    const period = ref(initialPeriod);
    /** What is typed. It changes the price only after the server has accepted it. */
    const promoCode = ref('');
    const price = ref<TariffPriceModel | null>(initialPrice);
    const promoCodeError = ref<string | null>(null);
    const error = ref<string | null>(null);
    const isLoading = ref(false);
    /** The code of the last question. It is asked with again when the period changes or the calculation has failed. */
    let askedCode: string | null = null;
    let latestRequest = 0;

    /** Asks for the price with the code. A refused code is forgotten, and the price is asked for without it. */
    async function load(code: string | null): Promise<void> {
        const request = ++latestRequest;
        let refusals: Record<string, string> = {};
        let failedStatus: number | null = null;
        let answer: TariffPriceModel | void = undefined;

        askedCode = code;
        isLoading.value = true;
        error.value = null;
        http.cancel();
        http.transform(() => ({ period: period.value, promo_code: code }));

        try {
            answer = await http.get(url, {
                onError: (errors) => {
                    refusals = errors as Record<string, string>;
                },
                onHttpException: (response) => {
                    failedStatus = response.status;
                },
            });
        } catch {
            refusals = {};
        }

        // The answer to an older question must not replace the current price.
        if (request !== latestRequest) {
            return;
        }

        if (!answer && refusals.promo_code && code !== null) {
            promoCodeError.value = refusals.promo_code;

            return load(null);
        }

        price.value = answer ?? null;
        error.value = answer ? null : (Object.values(refusals)[0] ?? describeFailure(failedStatus));
        isLoading.value = false;
    }

    function applyPromoCode(): Promise<void> {
        promoCodeError.value = null;

        return load(promoCode.value.trim() || null);
    }

    function retry(): Promise<void> {
        return load(askedCode);
    }

    watch(period, () => {
        promoCodeError.value = null;
        void retry();
    });
    watch(promoCode, (code) => {
        promoCodeError.value = null;

        // An emptied field means that the code is not wanted any more.
        if (code.trim() === '' && askedCode !== null) {
            void applyPromoCode();
        }
    });
    tryOnScopeDispose(() => {
        latestRequest++;
        http.cancel();
    });

    const isPromoCodeApplied = computed(() => promoCode.value.trim().toUpperCase() === (price.value?.promo_code ?? ''));

    return {
        period,
        promoCode,
        price,
        promoCodeError,
        error,
        isLoading,
        isPromoCodeApplied,
        /** The user sees the price of exactly what will be sent. */
        canBeSent: computed(() => !isLoading.value && price.value !== null && isPromoCodeApplied.value),
        applyPromoCode,
        retry,
    };
}
