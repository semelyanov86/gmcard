<script setup lang="ts">
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import ServiceStatusSection from '@/components/tariff/ServiceStatusSection.vue';
import TariffDetailsSection from '@/components/tariff/TariffDetailsSection.vue';
import TariffSaleCards from '@/components/tariff/TariffSaleCards.vue';
import type { ContactModel, MenuData } from '@/types';
import type { ServiceStatusBlock } from '@/types/tariff/ServiceStatusBlock';
import type { TariffComparisonRowModel } from '@/types/tariff/TariffComparisonRowModel';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import '../../css/internal/output.css';

const props = withDefaults(
    defineProps<{
        contact: ContactModel;
        serviceStatusBlocks: ServiceStatusBlock[];
        tariffPlans: TariffPlanModel[];
        /** The optional props are absent for the seconds of a deploy when the new assets are served by the previous PHP code */
        comparisonRows?: TariffComparisonRowModel[];
        navbarMenu?: MenuData[];
    }>(),
    { comparisonRows: () => [], navbarMenu: () => [] },
);
</script>

<template>
    <div class="bg-[#041A41] font-sans text-white">
        <Header :menu-items="navbarMenu" />
        <main class="mainSection py-4 text-white">
            <div class="mx-auto w-full max-w-[1140px]">
                <ServiceStatusSection :services="props.serviceStatusBlocks" />
                <TariffSaleCards :tariff-plans="props.tariffPlans" />
                <TariffDetailsSection :tariff-plans="props.tariffPlans" :comparison-rows="props.comparisonRows" />
            </div>
        </main>
        <Footer :contact="props.contact" />
    </div>
</template>
