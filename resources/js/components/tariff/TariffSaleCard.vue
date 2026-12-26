<script setup lang="ts">
import TariffButton from '@/components/tariff/TariffButton.vue';
import TariffFeatureItem from '@/components/tariff/TariffFeatureItem.vue';
import TariffGoButton from '@/components/tariff/TariffGoButton.vue';
import TariffPeriodChoice from '@/components/tariff/TariffPeriodChoice.vue';
import { planLook, planStateOf } from '@/lib/tariffPlans';
import type { TariffPlanModel } from '@/types/tariff/TariffPlanModel';
import type { TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import type { TariffViewerModel } from '@/types/tariff/TariffViewerModel';
import { computed, ref } from 'vue';

const props = defineProps<{
    tariff: TariffPlanModel;
    viewer: TariffViewerModel | null;
}>();

const look = computed(() => planLook(props.tariff));
const offers = computed(() => props.tariff.subscription.offers);
const features = computed(() => props.tariff.features.filter((feature) => feature.category === 'included' && feature.is_included));

const chosenPeriod = ref<TariffPeriod | null>(null);

/** The first offer until the user chooses, and again when the chosen one is not sold any more. */
const period = computed({
    get: () => (offers.value.find((offer) => offer.period === chosenPeriod.value) ?? offers.value[0])?.period ?? null,
    set: (value) => {
        chosenPeriod.value = value;
    },
});

const state = computed(() => planStateOf(props.tariff, props.viewer));
const canUsePromoCode = computed(() => offers.value.length > 0 && state.value !== 'active' && state.value !== 'default');
</script>

<template>
    <article class="saleBlock relative flex-shrink-0 rounded-3xl p-4" :class="look.isDark ? 'bg-[#0b3277] text-white' : 'bg-white text-black'">
        <div class="flex flex-col items-center">
            <div class="relative">
                <img :src="look.image" alt="" class="planImage" :style="{ filter: `drop-shadow(${look.glow})` }" />
                <img v-if="look.isPopular" src="/images/svg/saleBlocks/Hint.svg" class="popular-img" alt="Популярно" />
            </div>
            <h2 class="tariffName mt-4 text-center font-bold break-words">{{ props.tariff.name }}</h2>
            <p class="mt-2 text-center text-sm text-slate-400">{{ look.tagline ?? props.tariff.description }}</p>
            <div class="mt-4 w-full">
                <TariffPeriodChoice v-if="offers.length > 0" v-model="period" :offers="offers" :is-dark="look.isDark" />
                <p
                    v-else
                    class="w-full rounded-lg px-4 py-4 text-center text-sm"
                    :class="look.isDark ? 'bg-[#3d5b92] text-white' : 'bg-tariff-muted text-slate-500'"
                >
                    <template v-if="props.tariff.subscription.is_free">Базовый тариф всегда <br />бесплатно для каждого 😉</template>
                    <template v-else>Стоимость не указана, <br />её сообщит администратор</template>
                </p>
                <TariffButton :tariff="props.tariff" :viewer="props.viewer" :period="period" />
            </div>
            <TariffGoButton
                v-if="canUsePromoCode"
                :tariff="props.tariff"
                :is-guest="state === 'guest'"
                :period="period"
                with-promo-code
                class="promoCodeLink mt-4 text-sm"
                :class="{ 'promoCodeLink--dark': look.isDark }"
            >
                У меня есть промокод
            </TariffGoButton>
        </div>
        <div class="mt-4 h-px" :class="look.isDark ? 'bg-[#234685]' : 'bg-gray-200'"></div>
        <div v-if="features.length > 0" class="p-1 pb-4 sm:p-5">
            <h3 class="mt-4 text-sm font-bold">Что входит:</h3>
            <ul class="mt-2 space-y-2">
                <TariffFeatureItem v-for="feature in features" :key="feature.id" :text="feature.display_name" :is-dark="look.isDark" />
            </ul>
        </div>
    </article>
</template>

<style scoped>
.saleBlock {
    width: 360px;
    transition:
        transform 0.3s ease,
        box-shadow 0.3s ease;
}

.saleBlock:hover {
    transform: translateY(-10px);
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
}

.planImage {
    width: 6rem;
    height: 6rem;
    margin-top: -3rem;
}

.popular-img {
    position: absolute;
    bottom: 40%;
    left: 114%;
    width: 100%;
    height: auto;
    max-width: none;
}

.tariffName {
    max-width: 100%;
    font-size: 2.25rem;
    line-height: 2.5rem;
}

.promoCodeLink {
    color: #64748b;
    text-decoration: underline dashed;
    text-underline-offset: 3px;
}

.promoCodeLink--dark {
    color: #fff;
    text-decoration-color: #6d84ad;
}

.promoCodeLink:hover {
    text-decoration-style: solid;
}

@media (max-width: 440px) {
    .saleBlock {
        width: 310px;
        padding: 2px 25px;
    }

    .planImage {
        width: 5rem;
        height: 5rem;
        margin-top: -1.5rem;
    }
}
</style>
