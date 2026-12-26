<script setup lang="ts">
import TariffInfoButton from '@/components/tariff/TariffInfoButton.vue';
import { comparisonValue, planLook } from '@/lib/tariffPlans';
import type { TariffComparisonRowModel } from '@/types/tariff/TariffComparisonRowModel';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import { computed } from 'vue';

const props = defineProps<{
    row: TariffComparisonRowModel;
    tariffPlans: TariffPlanModel[];
}>();

const cells = computed(() =>
    props.tariffPlans.map((tariff) => ({
        id: tariff.id,
        name: tariff.name,
        isPopular: planLook(tariff).isPopular,
        value: comparisonValue(tariff, props.row.system_name),
    })),
);
</script>

<template>
    <div class="tariff-row features-section">
        <h3 class="features-title text-16">
            {{ props.row.title }}
            <TariffInfoButton v-if="props.row.description" :system-name="props.row.system_name" :title="props.row.title" />
        </h3>
        <div class="tariff-columns">
            <div
                v-for="cell in cells"
                :key="cell.id"
                class="tariff-cell flex min-w-0 flex-col items-center justify-center text-center"
                :class="{ 'tariff-column--popular': cell.isPopular }"
            >
                <span class="sr-only">{{ cell.name }}:</span>
                <span v-if="typeof cell.value === 'string'" class="text-18">{{ cell.value }}</span>
                <img v-else-if="cell.value" src="/images/svg/tarif/check_yz81wi204gqx.svg" alt="Да" class="h-auto w-6" />
                <img v-else src="/images/svg/tarif/minus.svg" alt="Нет" class="h-auto w-6" />
            </div>
        </div>
    </div>
</template>
