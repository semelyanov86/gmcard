import { notify } from '@/services/notifications';
import type { PromoFormValues } from '@/types/promo/PromoForm';
import type { PromoPage } from '@/types/promo/PromoPage';
import { useHttp, type InertiaForm } from '@inertiajs/vue3';
import { tryOnScopeDispose } from '@vueuse/core';
import { ref } from 'vue';

const FAILURE = 'Не удалось открыть предпросмотр';

function describeFailure(status: number | null): string {
    switch (status) {
        case 401:
        case 419:
            return `${FAILURE}: сессия истекла. Войдите снова в другой вкладке, форма сохранится.`;
        case 403:
        case 404:
            return `${FAILURE}: акция больше недоступна.`;
        default:
            return `${FAILURE}. Попробуйте ещё раз.`;
    }
}

/**
 * Shows the current values of the form as the page of the promo. The server formats them with the same code as
 * on saving, but saves nothing. The photos are not sent, the page takes them from the form.
 */
export function usePromoPreview(url: () => string, form: InertiaForm<PromoFormValues>) {
    const http = useHttp<Record<string, never>, PromoPage>({});
    const promo = ref<PromoPage | null>(null);
    const isLoading = ref(false);
    let shownErrors: (keyof PromoFormValues)[] = [];
    let isDisposed = false;

    /** The errors of a refused launch stay. Without names the form would clear them too. */
    function forgetShownErrors(): void {
        if (shownErrors.length > 0) {
            form.clearErrors(...shownErrors);
            shownErrors = [];
        }
    }

    async function open(): Promise<void> {
        if (isLoading.value) {
            return;
        }

        isLoading.value = true;
        forgetShownErrors();
        http.transform(() => ({ ...form.data(), photos: [] }));

        let failedStatus: number | null = null;

        try {
            await http.post(url(), {
                onSuccess: (response) => {
                    promo.value = response;
                },
                onError: (errors) => {
                    shownErrors = Object.keys(errors) as (keyof PromoFormValues)[];
                    form.setError(errors as Partial<Record<keyof PromoFormValues, string>>);
                    notify.error(`${FAILURE}: ${Object.values(errors)[0]}`);
                },
                onHttpException: (response) => {
                    failedStatus = response.status;
                },
            });
        } catch {
            if (!isDisposed) {
                notify.error(describeFailure(failedStatus));
            }
        } finally {
            isLoading.value = false;
        }
    }

    function close(): void {
        promo.value = null;
    }

    tryOnScopeDispose(() => {
        isDisposed = true;
        http.cancel();
    });

    return { promo, isLoading, open, close };
}
