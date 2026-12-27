<script setup lang="ts">
import { formatRubles } from '@/lib/format';
import { PERIOD_NAMES } from '@/lib/tariffPlans';
import type { TariffOfferModel, TariffPeriod } from '@/types/tariff/TariffSubscriptionModel';
import { computed, useId } from 'vue';

const props = defineProps<{
    offers: TariffOfferModel[];
    isDark?: boolean;
}>();

const period = defineModel<TariffPeriod | null>({ required: true });

/** Several plans stand on one page, and each has its own group. */
const groupName = useId();

const priceWithoutDiscount = computed(() => props.offers.find((offer) => offer.period === 'month')?.monthly_price);
</script>

<template>
    <fieldset class="w-full rounded-lg text-sm" :class="props.isDark ? 'bg-[#3d5b92] text-white' : 'bg-tariff-muted text-black'">
        <legend class="sr-only">Срок тарифа</legend>
        <label
            v-for="(offer, index) in props.offers"
            :key="offer.period"
            class="relative flex cursor-pointer flex-wrap items-center justify-between gap-2 px-4 py-4"
            :style="index > 0 ? { borderTop: `1px solid ${props.isDark ? '#5974a3' : '#fff'}` } : undefined"
        >
            <span class="flex items-center gap-2">
                <input v-model="period" type="radio" :name="groupName" :value="offer.period" class="sr-only" />
                <span class="checkmark" :class="{ 'checkmark--light': !props.isDark }"></span>
                <span>{{ PERIOD_NAMES[offer.period] }}</span>
                <span
                    v-if="offer.discount_percent"
                    class="rounded-lg px-3 py-1"
                    :class="props.isDark ? 'bg-tariff-discount text-white' : 'bg-tariff-discount-alt font-bold text-black'"
                >
                    -{{ offer.discount_percent }}%
                </span>
            </span>
            <span class="flex items-center gap-2">
                <s v-if="offer.discount_percent && priceWithoutDiscount" :class="props.isDark ? 'text-tariff-muted-text' : 'text-slate-400'">
                    {{ formatRubles(priceWithoutDiscount) }}
                </s>
                <span>{{ formatRubles(offer.monthly_price) }} в мес.</span>
            </span>
        </label>
    </fieldset>
</template>

<style scoped>
.checkmark {
    position: relative;
    display: inline-block;
    flex-shrink: 0;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background-color: #6d84ad;
    transition: background-color 0.3s;
}

.checkmark--light {
    background-color: #dce4ef;
}

input:checked + .checkmark {
    background-color: #f4d710;
}

input:checked + .checkmark::after {
    content: '';
    position: absolute;
    top: 5px;
    left: 9px;
    width: 7px;
    height: 11px;
    border: solid black;
    border-width: 0 3px 3px 0;
    border-radius: 2px;
    transform: rotate(45deg);
}

input:focus-visible + .checkmark {
    outline: 3px solid #60a5fa;
    outline-offset: 2px;
}
</style>
