<script setup lang="ts">
import TariffButton from '@/components/tariff/TariffButton.vue';
import { planLook } from '@/lib/tariffPlans';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';

const props = defineProps<{
    tariffPlans: TariffPlanModel[];
    viewer: TariffViewerModel | null;
    /** The same names and buttons are repeated under the table */
    isBottom?: boolean;
}>();
</script>

<template>
    <div class="tariff-row bg-brand-darker" :class="props.isBottom ? 'border-t' : 'topHeader mt-4 border-b'">
        <h2 v-if="!props.isBottom" class="heading py-4">Тарифы и что в них входит</h2>
        <span v-else class="emptyHeading"></span>
        <div class="tariff-columns">
            <div
                v-for="tariff in props.tariffPlans"
                :key="tariff.id"
                class="flex min-w-0 flex-col items-center gap-3 py-4 text-center"
                :class="[{ 'tariff-column--popular': planLook(tariff).isPopular }, props.isBottom ? 'rounded-b-2xl' : 'rounded-t-2xl']"
            >
                <h3 class="max-w-full px-1 text-xl font-bold break-words sm:text-2xl">{{ tariff.name }}</h3>
                <TariffButton :tariff="tariff" :viewer="props.viewer" is-compact />
            </div>
        </div>
    </div>
</template>

<style scoped>
.heading {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.5;
}

.emptyHeading {
    display: none;
}

@media (min-width: 1331px) {
    .topHeader {
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .heading {
        font-size: 36px;
        font-weight: 400;
    }

    .emptyHeading {
        display: block;
    }
}
</style>
