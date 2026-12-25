<script setup lang="ts">
import TariffGoButton from '@/components/tariff/TariffGoButton.vue';
import TariffStatusButton from '@/components/tariff/TariffStatusButton.vue';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';

interface Props {
    tariff: TariffPlanModel;
}

const props = defineProps<Props>();
</script>

<template>
    <TariffStatusButton v-if="props.tariff.is_current" />
    <TariffGoButton v-else />
</template>
