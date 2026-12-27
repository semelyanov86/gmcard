<script setup lang="ts">
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import ServiceStatusSection from '@/components/tariff/ServiceStatusSection.vue';
import TariffDetailsSection from '@/components/tariff/TariffDetailsSection.vue';
import TariffRequestNotice from '@/components/tariff/TariffRequestNotice.vue';
import TariffSaleCards from '@/components/tariff/TariffSaleCards.vue';
import type { ContactModel, MenuData } from '@/types';
import type { ServiceStatusBlock } from '@/types/tariff/ServiceStatusBlock';
import type { TariffComparisonRowModel } from '@/types/tariff/TariffComparisonRowModel';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';

const props = withDefaults(
    defineProps<{
        contact: ContactModel;
        serviceStatusBlocks: ServiceStatusBlock[];
        tariffPlans: TariffPlanModel[];
        /** The optional props are absent for the seconds of a deploy when the new assets are served by the previous PHP code */
        comparisonRows?: TariffComparisonRowModel[];
        navbarMenu?: MenuData[];
        /** Null for a guest */
        viewer?: TariffViewerModel | null;
    }>(),
    { comparisonRows: () => [], navbarMenu: () => [], viewer: null },
);
</script>

<template>
    <div class="bg-[#041A41] font-sans text-white">
        <Header :menu-items="navbarMenu" />
        <main class="mainSection py-4 text-white">
            <div class="mx-auto w-full max-w-[1140px]">
                <h1 class="mt-4 mb-10 text-center text-4xl font-bold max-md:mb-6 max-md:text-3xl">Тарифы</h1>
                <ServiceStatusSection :services="props.serviceStatusBlocks" />
                <TariffRequestNotice v-if="props.viewer?.request" :request="props.viewer.request" />
                <template v-if="props.tariffPlans.length > 0">
                    <TariffSaleCards :tariff-plans="props.tariffPlans" :viewer="props.viewer" />
                    <TariffDetailsSection
                        v-if="props.comparisonRows.length > 0"
                        :tariff-plans="props.tariffPlans"
                        :comparison-rows="props.comparisonRows"
                        :viewer="props.viewer"
                    />
                </template>
                <p v-else class="px-4 py-20 text-center">
                    Сейчас нет доступных тарифов. Напишите нам:
                    <a :href="`mailto:${props.contact.email}`" class="underline">{{ props.contact.email }}</a>
                </p>
            </div>
        </main>
        <Footer :contact="props.contact" />
    </div>
</template>
