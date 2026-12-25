<script setup lang="ts">
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';

interface Props {
    tariff: TariffPlanModel;
}

const props = defineProps<Props>();
</script>

<template>
    <div
        v-if="props.tariff.is_current"
        class="tariff-status rounded-[12px] bg-[#1d3154] px-4 py-2 text-sm font-bold text-[#8a9cae] md:px-5 md:text-sm lg:px-6 lg:text-base"
    >
        Активен
    </div>
    <div
        v-else
        class="tariff-status rounded-[12px] bg-brand-yellow-dark px-4 py-2 text-sm font-bold text-black md:px-5 md:text-sm lg:px-6 lg:text-base"
    >
        Перейти
    </div>
</template>
