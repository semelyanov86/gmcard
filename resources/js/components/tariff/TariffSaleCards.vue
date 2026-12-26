<script setup lang="ts">
import TariffSaleCard from '@/components/tariff/TariffSaleCard.vue';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';

const props = defineProps<{
    tariffPlans: TariffPlanModel[];
    viewer: TariffViewerModel | null;
}>();
</script>

<template>
    <div>
        <div class="saleWrapper">
            <TariffSaleCard v-for="tariff in props.tariffPlans" :key="tariff.id" :tariff="tariff" :viewer="props.viewer" />
        </div>
        <div class="mobileNote mt-6 mb-6 px-3 text-center text-sm text-[#727e94]">
            <p class="mb-6">Действие платных тарифов распространяется на все наши сервисы платформы</p>
            <p>
                В данный момент мы предоставляем только один сервис. <br />
                Остальные наши сервисы сейчас в разработке
            </p>
        </div>
    </div>
</template>

<style scoped>
/* output.css is not in a layer, so its utilities win over the responsive ones of Tailwind. */
.saleWrapper {
    display: flex;
    gap: 80px 24px;
    padding: 60px 16px 80px;
    overflow-x: auto;
    scrollbar-width: none;
}

.saleWrapper::-webkit-scrollbar {
    display: none;
}

@media (min-width: 1024px) {
    .saleWrapper {
        flex-wrap: wrap;
        justify-content: center;
        padding-right: 0;
        padding-left: 0;
        overflow: visible;
    }

    .mobileNote {
        display: none;
    }
}

@media (max-width: 440px) {
    .saleWrapper {
        padding-bottom: 0;
    }
}
</style>
