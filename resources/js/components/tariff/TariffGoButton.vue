<script setup lang="ts">
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import { Link } from '@inertiajs/vue3';
import { ModalLink } from '@inertiaui/modal-vue';
import { computed } from 'vue';

const props = defineProps<{
    tariff: TariffPlanModel;
    isGuest: boolean;
    period?: TariffPeriod | null;
    withPromoCode?: boolean;
}>();

/** The route is absent for the seconds of a deploy when the previous PHP code serves the new assets. */
const canRequest = route().has('tariff.requests.create');

const href = computed(() => {
    if (!canRequest) {
        return route('tarif.plans');
    }

    if (props.isGuest && props.tariff.subscription.is_free) {
        return route('register');
    }

    return route('tariff.requests.create', {
        tariffPlan: props.tariff.slug,
        ...(props.period ? { period: props.period } : {}),
        ...(props.withPromoCode ? { promo_code: 1 } : {}),
    });
});

/** A guest leaves the page: the server asks to sign in and then returns to the window of the plan. */
const linkComponent = computed(() => (canRequest && !props.isGuest ? ModalLink : Link));
</script>

<template>
    <component :is="linkComponent" :href="href">
        <slot>{{ props.isGuest && props.tariff.subscription.is_free ? 'Начать бесплатно' : 'Оставить заявку' }}</slot>
        <span class="sr-only">, тариф {{ props.tariff.name }}</span>
    </component>
</template>
