import type { PlacementPrice } from '@/types/promo/PlacementPrice';
import { useHttp } from '@inertiajs/vue3';
import { tryOnScopeDispose, useDebounceFn } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

interface PlacementOrder {
    /** An emptied input gives a string. */
    duration_days: number | string;
    show_in_banner: boolean;
    use_bonus_balance: boolean;
}

export interface PlacementQuoteError {
    message: string;
    canRetry: boolean;
}

const TYPING_PAUSE_MS = 300;

function describeFailure(status: number | null): PlacementQuoteError {
    switch (status) {
        case 401:
        case 419:
            return { message: 'Сессия истекла. Войдите снова в другой вкладке и повторите расчёт, форма сохранится.', canRetry: true };
        case 403:
        case 404:
            return { message: 'Акция больше недоступна. Обновите список акций.', canRetry: false };
        default:
            return { message: 'Не удалось рассчитать стоимость.', canRetry: true };
    }
}

/**
 * Asks the server what the placement costs whenever its days, banner or payment change. The submitted form
 * returns this price, and the server refuses it when the price has changed meanwhile.
 */
export function usePlacementQuote(url: string, order: () => PlacementOrder) {
    const http = useHttp<Record<keyof PlacementOrder, number | string>, PlacementPrice>({
        duration_days: 1,
        show_in_banner: 0,
        use_bonus_balance: 0,
    });
    const price = ref<PlacementPrice | null>(null);
    const error = ref<PlacementQuoteError | null>(null);
    /** Why the server refused the sent form. Shown until the order changes or is sent again. */
    const refusal = ref<string | null>(null);
    const isLoading = ref(true);
    let latestRequest = 0;

    async function load(): Promise<void> {
        const request = ++latestRequest;
        const { duration_days, show_in_banner, use_bonus_balance } = order();
        const finish = (newPrice: PlacementPrice | null, newError: PlacementQuoteError | null) => {
            // The answer to an older question must not replace the current price.
            if (request === latestRequest) {
                price.value = newPrice;
                error.value = newError;
                isLoading.value = false;
            }
        };

        isLoading.value = true;
        http.cancel();
        http.transform(() => ({ duration_days, show_in_banner: Number(show_in_banner), use_bonus_balance: Number(use_bonus_balance) }));

        let failedStatus: number | null = null;

        try {
            await http.get(url, {
                onSuccess: (response) => finish(response, null),
                onError: (errors) => finish(null, { message: Object.values(errors)[0] ?? '', canRetry: false }),
                onHttpException: (response) => {
                    failedStatus = response.status;
                },
            });
        } catch {
            finish(null, describeFailure(failedStatus));
        }
    }

    function refresh(refusalReason: string | null = null): void {
        refusal.value = refusalReason;
        void load();
    }

    const loadAfterTyping = useDebounceFn(load, TYPING_PAUSE_MS);

    watch(
        () => Object.values(order()).join(),
        () => {
            latestRequest++;
            isLoading.value = true;
            refusal.value = null;
            void loadAfterTyping();
        },
    );
    tryOnScopeDispose(() => {
        latestRequest++;
        http.cancel();
    });
    void load();

    return {
        price,
        error,
        refusal,
        isLoading,
        /** The price belongs to what is chosen in the form, and the owner has enough money for it. */
        canBeOrdered: computed(() => !isLoading.value && price.value !== null && price.value.shortage === null),
        refresh,
    };
}
