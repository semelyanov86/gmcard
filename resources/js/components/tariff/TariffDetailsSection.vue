<script setup lang="ts">
import TariffBooleanRow from '@/components/tariff/TariffBooleanRow.vue';
import TariffBottomPlansSection from '@/components/tariff/TariffBottomPlansSection.vue';
import TariffCashbackRow from '@/components/tariff/TariffCashbackRow.vue';
import TariffFeatureRow from '@/components/tariff/TariffFeatureRow.vue';
import TariffInfoNote from '@/components/tariff/TariffInfoNote.vue';
import TariffNumberRow from '@/components/tariff/TariffNumberRow.vue';
import TariffNumberRowWithInfo from '@/components/tariff/TariffNumberRowWithInfo.vue';
import TariffOwnBannerSlotsRow from '@/components/tariff/TariffOwnBannerSlotsRow.vue';
import TariffPriceRow from '@/components/tariff/TariffPriceRow.vue';
import TariffTopPlansSection from '@/components/tariff/TariffTopPlansSection.vue';
import { TariffBooleanField } from '@/types/tariff/TariffBooleanField';
import type { TariffComparisonRowModel } from '@/types/tariff/TariffComparisonRowModel';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';

const { tariffPlans, comparisonRows } = defineProps<{
    tariffPlans: TariffPlanModel[];
    comparisonRows: TariffComparisonRowModel[];
}>();

const freeTariff = tariffPlans[0];
const proTariff = tariffPlans[1];
const expTariff = tariffPlans[2];

const getFeatureTitle = (systemName: string): string => comparisonRows.find((row) => row.system_name === systemName)?.title ?? '';
</script>

<template>
    <section class="tariff-section w-full border-t border-[#25385a] px-4 py-3 md:px-12 lg:px-32">
        <div class="flex lg:justify-start">
            <TariffInfoNote />
        </div>

        <TariffTopPlansSection :free-tariff="freeTariff" :pro-tariff="proTariff" :exp-tariff="expTariff" />

        <TariffFeatureRow
            :title="getFeatureTitle('custom_promotions')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            system-name="custom_promotions"
        />

        <TariffNumberRowWithInfo
            :title="getFeatureTitle('free_promos_limit')"
            :free-value="freeTariff.ads_count"
            :pro-value="proTariff.ads_count"
            :exp-value="expTariff.ads_count"
        />

        <TariffPriceRow
            :title="getFeatureTitle('extra_ad_price')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            field="extra_ad_price"
        />

        <TariffPriceRow
            :title="getFeatureTitle('banner_price')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            field="banner_price"
        />

        <TariffNumberRow
            :title="getFeatureTitle('banner_slots_total')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            field="banner_slots_total"
        />

        <TariffOwnBannerSlotsRow
            :title="getFeatureTitle('own_banner_slots_total')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
        />

        <TariffCashbackRow :title="getFeatureTitle('cashback_bonus')" :free-tariff="freeTariff" :pro-tariff="proTariff" :exp-tariff="expTariff" />

        <TariffBooleanRow
            :title="getFeatureTitle('auto_schedule_enabled')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            :field="TariffBooleanField.AutoSchedule"
        />

        <TariffBooleanRow
            :title="getFeatureTitle('auto_restart_enabled')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            :field="TariffBooleanField.AutoRestart"
        />

        <TariffBooleanRow
            :title="getFeatureTitle('auto_bump_enabled')"
            :free-tariff="freeTariff"
            :pro-tariff="proTariff"
            :exp-tariff="expTariff"
            :field="TariffBooleanField.AutoBump"
        />

        <TariffBottomPlansSection :free-tariff="freeTariff" :pro-tariff="proTariff" :exp-tariff="expTariff" />
    </section>
</template>

<style>
.info {
    left: 2%;
}

.dark-blue {
    background-color: #11254a;
}

.tariff-info-image {
    transition: 0.3s linear;
}

.tariff-info-image-hover {
    display: none;
    transition: 0.3s linear;
}

.tariff-info-image:hover {
    display: none;
}

.tariff-info-image:hover + .tariff-info-image-hover {
    display: block;
}

.tariff-details {
    position: sticky;
    top: 0;
    z-index: 10;
}

.leading-normal {
    line-height: 1.5;
}

.col-span-1 {
    grid-column: span 1 / span 1;
}

.tariff-status {
    cursor: pointer;
}

.features-section {
    transition: 0.3s linear;
}

.features-section:hover {
    background-color: #10264d;
    .image-itemSec {
        background-color: #1d2f53;
    }
}

.image-itemSec {
    transition: 0.3s linear;
}

.tariff-header {
    text-align: left;
}

.tariff-details {
    position: sticky;
    top: 0;
    z-index: 10;
}

.grid-cols-30-70 {
    grid-template-columns: 30% 70%;
}

@media (max-width: 1330px) {
    .tariff-info-image {
        position: static;
    }

    .tariff-info-image-hover {
        position: static;
    }

    .tariff-details {
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .tariff-details-Bottom {
        display: block;
    }

    .tariff-title {
        margin-top: 15px;
        text-align: left;
        font-weight: bold;
        font-size: 29px;
        br {
            display: none;
        }
    }

    .tariff-plans {
        grid-template-columns: 1fr;
        gap: 20px;
        width: 100%;
        display: flex;
        justify-content: center;
        position: sticky;
        top: 0;
    }

    .tarifFree {
        padding: 0;
        padding-bottom: 10px;
    }

    .tariff-status {
        cursor: pointer;
    }

    .tarifPro {
        background-color: transparent;
        border-bottom: 1px solid #495975;
        padding: 0;
        padding-bottom: 10px;
    }

    .tarifExp {
        padding: 0;
        padding-bottom: 10px;
    }

    .features-section {
        display: grid;
        grid-template-columns: 1fr;
        gap: 16px;
        justify-items: stretch;
        border-bottom: 1px solid #293c5d;
        border-radius: 0;
        text-align: left;
    }

    .features-section:hover {
        background-color: #10264d;
        .image-itemSec {
            background-color: transparent;
        }
    }

    .features-description {
        margin-top: 15px;
        width: 100%;
        text-align: left;
    }

    .features-title {
        display: block;
        br {
            display: none;
        }
    }

    .features-images {
        grid-template-columns: repeat(3, 1fr);
        height: auto;
        width: 100%;
        justify-items: center;
    }

    .image-item {
        height: auto;
        width: auto;
        padding-bottom: 24px;
    }

    .image-itemSec {
        background-color: transparent;
        border-bottom: 1px solid #495975;
    }
    .tariff-details {
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
    }

    .tariff-details-Bottom {
        display: block;
    }

    .features-description {
        margin-top: 15px;
        width: 100%;
    }
}
</style>
