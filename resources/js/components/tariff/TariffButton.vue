<script setup lang="ts">
import TariffGoButton from '@/components/tariff/TariffGoButton.vue';
import { planStateOf } from '@/lib/tariffPlans';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';
import { computed } from 'vue';

const props = defineProps<{
    tariff: TariffPlanModel;
    viewer: TariffViewerModel | null;
    period?: TariffPeriod | null;
    /** For the narrow columns of the comparison table */
    isCompact?: boolean;
}>();

const state = computed(() => planStateOf(props.tariff, props.viewer));

const status = computed(() => {
    switch (state.value) {
        case 'active':
            return props.isCompact ? 'Активен' : 'Активен ✔';
        case 'default':
            return props.isCompact ? 'По умолчанию' : 'Действует по умолчанию';
        case 'requested':
            return props.isCompact ? 'Заявка' : 'Заявка отправлена';
        default:
            return null;
    }
});
</script>

<template>
    <span
        v-if="status"
        class="inline-block text-center text-sm font-bold"
        :class="
            props.isCompact ? 'compact rounded-xl bg-[#1d3154] text-[#8a9cae]' : 'bg-tariff-muted mt-4 w-full rounded-lg px-4 py-4 text-slate-500'
        "
    >
        {{ status }}
    </span>
    <TariffGoButton
        v-else
        :tariff="props.tariff"
        :is-guest="state === 'guest'"
        :period="props.period"
        class="inline-block bg-brand-yellow-dark text-center text-sm font-bold text-black transition hover:bg-brand-yellow-light focus-visible:ring-4 focus-visible:ring-blue-400 focus-visible:outline-none"
        :class="props.isCompact ? 'compact rounded-xl' : 'mt-4 w-full rounded-lg px-4 py-4'"
    />
</template>

<style scoped>
.compact {
    padding: 8px 16px;
}

@media (max-width: 640px) {
    .compact {
        padding: 8px;
    }
}
</style>
