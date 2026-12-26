<script setup lang="ts">
import TariffPeriodChoice from '@/components/tariff/TariffPeriodChoice.vue';
import { useTariffQuote } from '@/composables/useTariffQuote';
import { PERIOD_NAMES } from '@/lib/tariffPlans';
import { notify, showFlashOnce } from '@/services/notifications';
import type { AppPageProps } from '@/types';
import type { TariffPriceModel } from '@/types/tariff/TariffPriceModel';
import type { TariffOfferModel, TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import type { TariffRequestModel } from '@/types/tariff/TariffViewerModel';
import { useForm } from '@inertiajs/vue3';
import { Modal } from '@inertiaui/modal-vue';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';

const props = defineProps<{
    plan_slug: string;
    plan_name: string;
    is_current: boolean;
    offers: TariffOfferModel[];
    period: TariffPeriod | null;
    price: TariffPriceModel;
    has_promo_code: boolean;
    pending_request: TariffRequestModel | null;
}>();

const { period, promoCode, price, promoCodeError, error, isLoading, isPromoCodeApplied, canBeSent, applyPromoCode, retry } = useTariffQuote({
    url: route('tariff.requests.quote', props.plan_slug),
    period: props.period,
    price: props.price,
});

const isPromoCodeShown = ref(props.has_promo_code);
const promoCodeInput = useTemplateRef<HTMLInputElement>('promoCodeInput');
const form = useForm({});
/** The errors belong to fields that the form gets only when it is sent. */
const errors = computed(() => form.errors as Partial<Record<'plan' | 'period' | 'promo_code' | 'expected_total', string>>);

/** The refusal was about the values that have been sent. */
watch([period, promoCode], () => form.clearErrors());

/** The pressed button disappears, so the focus goes to the field that takes its place. */
async function showPromoCode(): Promise<void> {
    isPromoCodeShown.value = true;
    await nextTick();
    promoCodeInput.value?.focus();
}

function send(): void {
    if (form.processing || !canBeSent.value) {
        return;
    }

    form.transform(() => ({
        period: period.value,
        promo_code: price.value?.promo_code ?? null,
        expected_total: price.value?.expected_total ?? null,
    })).post(route('tariff.requests.store', props.plan_slug), {
        preserveScroll: true,
        onSuccess: ({ props: page }) => showFlashOnce((page as AppPageProps).flash),
        // The price or the promo code has changed since they were shown.
        onError: () => void retry(),
        onNetworkError: () => {
            notify.error('Нет ответа от сервера. Отправьте заявку ещё раз: если она уже принята, вторая не появится.');
        },
    });
}
</script>

<template>
    <Modal :title="`Заявка на тариф «${props.plan_name}»`" max-width="lg" :part-classes="{ panel: 'p-6' }">
        <p v-if="props.is_current" class="mt-4 text-black">Этот тариф у вас уже действует, заявка не нужна.</p>
        <form v-else class="mt-4 flex flex-col gap-5 text-black" @submit.prevent="send">
            <p v-if="props.pending_request" class="rounded-lg bg-amber-100 p-3 text-sm">
                У вас уже есть заявка на тариф «{{ props.pending_request.plan_name }}». Новая заявка заменит её.
            </p>

            <TariffPeriodChoice v-if="props.offers.length > 0" v-model="period" :offers="props.offers" />

            <template v-if="props.offers.length > 0">
                <button
                    v-if="!isPromoCodeShown"
                    type="button"
                    class="self-start text-sm underline decoration-dashed hover:decoration-solid"
                    @click="showPromoCode"
                >
                    У меня есть промокод
                </button>
                <div v-else>
                    <label for="tariff-promo-code" class="mb-2 block text-sm font-bold">Промокод</label>
                    <div class="flex gap-2">
                        <input
                            id="tariff-promo-code"
                            ref="promoCodeInput"
                            v-model="promoCode"
                            type="text"
                            maxlength="40"
                            autocomplete="off"
                            autocapitalize="characters"
                            class="min-w-0 flex-1 rounded-lg border border-gray-300 px-3 py-2 uppercase"
                            :aria-invalid="!!promoCodeError"
                            aria-describedby="tariff-promo-code-hint"
                            @keydown.enter.prevent="applyPromoCode"
                        />
                        <button
                            type="button"
                            class="rounded-lg bg-gray-200 px-4 py-2 text-sm font-bold hover:bg-gray-300 disabled:opacity-50"
                            :disabled="isLoading || isPromoCodeApplied"
                            @click="applyPromoCode"
                        >
                            Применить
                        </button>
                    </div>
                    <p id="tariff-promo-code-hint" class="mt-2 text-sm" aria-live="polite">
                        <span v-if="promoCodeError ?? errors.promo_code" class="text-red-600">{{ promoCodeError ?? errors.promo_code }}</span>
                        <span v-else-if="!isPromoCodeApplied && !isLoading" class="text-gray-600">
                            Нажмите «Применить», чтобы пересчитать стоимость, или очистите поле.
                        </span>
                        <span v-else-if="price?.promo_code" class="text-green-700">Скидка по промокоду {{ price.discount_percent }}%.</span>
                    </p>
                </div>
            </template>

            <div class="rounded-lg bg-slate-100 p-4" aria-live="polite" :aria-busy="isLoading">
                <p v-if="error" class="text-sm text-red-600">
                    {{ error }}
                    <button type="button" class="ml-1 text-blue-700 underline" @click="retry">Повторить</button>
                </p>
                <p
                    v-else-if="props.offers.length > 0"
                    class="flex flex-wrap items-baseline justify-between gap-2"
                    :class="{ 'opacity-50': isLoading }"
                >
                    <span>Стоимость за {{ period ? PERIOD_NAMES[period] : '' }}</span>
                    <span>
                        <s v-if="price?.full_total" class="mr-2 text-gray-500">{{ price.full_total }}</s>
                        <strong class="text-xl">{{ price?.total }}</strong>
                    </span>
                </p>
                <p v-else-if="price?.expected_total === 0">Тариф бесплатный.</p>
                <p v-else>Стоимость тарифа не указана, её сообщит администратор.</p>
            </div>

            <p class="text-sm text-gray-600">
                Деньги на сайте не списываются. Заявку рассмотрит администратор: он уточнит оплату и подключит тариф. До этого действуют ваши текущие
                условия.
            </p>

            <p v-if="errors.plan ?? errors.period ?? errors.expected_total" class="text-sm text-red-600" role="alert">
                {{ errors.plan ?? errors.period ?? errors.expected_total }}
            </p>

            <button
                type="submit"
                class="w-full rounded-lg bg-brand-yellow-dark px-4 py-4 text-sm font-bold text-black transition hover:bg-brand-yellow-light disabled:cursor-not-allowed disabled:opacity-50"
                :disabled="form.processing || !canBeSent"
            >
                {{ form.processing ? 'Отправляем…' : 'Отправить заявку' }}
            </button>
        </form>
    </Modal>
</template>
