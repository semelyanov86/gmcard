<script setup lang="ts">
import { PERIOD_NAMES } from '@/lib/tariffPlans';
import { notify, showFlashOnce } from '@/services/notifications';
import type { AppPageProps } from '@/types';
import type { TariffRequestModel } from '@/types/tariff/TariffViewerModel';
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps<{ request: TariffRequestModel }>();

const isCancelling = ref(false);

const terms = computed(() => {
    const { period, total, promo_code: promoCode } = props.request;

    return [period && PERIOD_NAMES[period], total, promoCode && `промокод ${promoCode}`].filter(Boolean).join(', ');
});

function cancel(): void {
    if (isCancelling.value) {
        return;
    }

    isCancelling.value = true;
    router.delete(route('tariff.requests.destroy', props.request.id), {
        preserveScroll: true,
        onSuccess: ({ props: page }) => showFlashOnce((page as AppPageProps).flash),
        onNetworkError: () => {
            notify.error('Нет ответа от сервера. Обновите страницу, чтобы проверить заявку.');
        },
        onFinish: () => {
            isCancelling.value = false;
        },
    });
}
</script>

<template>
    <section class="mx-4 mt-6 rounded-2xl bg-[#11254a] p-5 text-sm text-white lg:mx-0" aria-label="Заявка на тариф">
        <div v-if="props.request.status === 'pending'" class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-base font-bold">
                    Заявка на тариф «{{ props.request.plan_name }}»<template v-if="terms"> ({{ terms }})</template> ждёт решения администратора
                </p>
                <p class="mt-1 text-slate-300">Тариф изменится, когда администратор его подключит. Деньги на сайте не списываются.</p>
            </div>
            <button
                type="button"
                class="rounded-lg border border-white/40 px-4 py-2 font-bold hover:bg-white/10 disabled:opacity-50"
                :disabled="isCancelling"
                @click="cancel"
            >
                Отменить заявку
            </button>
        </div>
        <div v-else>
            <p class="text-base font-bold">Заявка на тариф «{{ props.request.plan_name }}» отклонена</p>
            <p v-if="props.request.rejection_reason" class="mt-1 break-words whitespace-pre-line text-slate-300">
                Причина: {{ props.request.rejection_reason }}
            </p>
            <p class="mt-1 text-slate-300">Вы можете отправить новую заявку.</p>
        </div>
    </section>
</template>
