<script setup lang="ts">
import TariffComparisonRow from '@/components/tariff/TariffComparisonRow.vue';
import TariffInfoNote from '@/components/tariff/TariffInfoNote.vue';
import TariffPlansHeader from '@/components/tariff/TariffPlansHeader.vue';
import type { TariffComparisonRowModel } from '@/types/tariff/TariffComparisonRowModel';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';
import { computed } from 'vue';

const props = defineProps<{
    tariffPlans: TariffPlanModel[];
    comparisonRows: TariffComparisonRowModel[];
    viewer: TariffViewerModel | null;
}>();

const hasDescriptions = computed(() => props.comparisonRows.some((row) => row.description));
</script>

<template>
    <section class="tariff-section w-full border-t border-[#25385a] px-4 py-3" :style="{ '--tariff-plans': props.tariffPlans.length }">
        <TariffInfoNote v-if="hasDescriptions" />
        <TariffPlansHeader :tariff-plans="props.tariffPlans" :viewer="props.viewer" />
        <TariffComparisonRow v-for="row in props.comparisonRows" :key="row.system_name" :row="row" :tariff-plans="props.tariffPlans" />
        <TariffPlansHeader :tariff-plans="props.tariffPlans" :viewer="props.viewer" is-bottom />
    </section>
</template>

<style>
.tariff-section .tariff-row {
    display: grid;
    grid-template-columns: minmax(0, 3fr) minmax(0, 7fr);
    align-items: center;
    column-gap: 20px;
    padding: 0 16px;
    border-color: #203457;
}

.tariff-section .tariff-columns {
    display: grid;
    grid-template-columns: repeat(var(--tariff-plans), minmax(0, 1fr));
    column-gap: 10px;
    align-self: stretch;
}

.tariff-section .tariff-column--popular {
    background-color: #11254a;
    transition: background-color 0.3s linear;
}

.tariff-section .tariff-cell {
    min-height: 100px;
}

.tariff-section .features-section {
    border-radius: 24px;
    transition: background-color 0.3s linear;
}

.tariff-section .features-section:hover {
    background-color: #10264d;
}

.tariff-section .features-section:hover .tariff-column--popular {
    background-color: #1d2f53;
}

@media (max-width: 1330px) {
    .tariff-section .tariff-row {
        grid-template-columns: minmax(0, 1fr);
        padding: 0;
    }

    .tariff-section .features-section {
        border-bottom: 1px solid #293c5d;
        border-radius: 0;
    }

    .tariff-section .features-title {
        padding: 15px 8px 0;
    }

    .tariff-section .tariff-cell {
        min-height: 72px;
        padding: 12px 4px;
    }
}
</style>
