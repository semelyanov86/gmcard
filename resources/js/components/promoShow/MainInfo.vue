<script setup lang="ts">
import PromoTypeIcon from '@/components/main/PromoTypeIcon.vue';
import PromoTypeAccentLine from '@/components/promoShow/PromoTypeAccentLine.vue';
import PromoTypeActionButton from '@/components/promoShow/PromoTypeActionButton.vue';
import RichText from '@/components/RichText.vue';
import type { PromoPage } from '@/types/promo/PromoPage';

defineProps<{
    promo: PromoPage;
    /** Null when the end is not known. */
    timeLeft: string | null;
    isOver: boolean;
}>();

const emit = defineEmits<{
    'get-promo-code': [event: MouseEvent];
    'show-contacts': [];
}>();
</script>

<template>
    <div class="rounded-3xl border bg-white py-4 shadow-2xl">
        <p v-if="isOver" class="px-6 py-2 font-bold">Акция завершена</p>
        <p v-else class="flex items-center px-6 py-2">
            {{ timeLeft === null && promo.placementDays ? 'Срок акции' : 'До конца акции' }}
            <img src="/images/png/images/alarm.png" class="mx-2 opacity-50" alt="" />
            <strong v-if="timeLeft !== null">{{ timeLeft }}</strong>
            <strong v-else-if="promo.placementDays">{{ promo.placementDays }} дн. с момента публикации</strong>
            <strong v-else>Срок не указан</strong>
        </p>
        <div class="h-px w-full bg-black/20"></div>
        <div class="px-6 py-2">
            <div class="mt-4 flex min-w-0 items-center gap-2">
                <PromoTypeIcon v-if="promo.promoTypeIcon" :icon="promo.promoTypeIcon" sizeClass="w-12 h-12" alt="discount" />
                <img v-else src="/images/png/images/discount.png" class="w-12" alt="discount" />
                <span class="w-[calc(100%-3.5rem)] min-w-0 text-3xl leading-tight font-bold break-words">
                    {{ promo.name || 'Акция' }}
                </span>
            </div>
            <div class="relative flex w-full min-w-0 flex-col items-start">
                <PromoTypeAccentLine :promo-type-code="promo.promoTypeCode" class="absolute left-10 h-full" />
                <h4 class="ml-14 w-[calc(100%-3.5rem)] text-sm font-bold">Дополнительные условия</h4>
                <RichText v-if="promo.extraConditions" :html="promo.extraConditions" class="ml-14 w-[calc(100%-3.5rem)] text-sm" />
                <p v-else class="ml-14 w-[calc(100%-3.5rem)] text-sm">Не указаны</p>
                <h4 class="mt-4 ml-14 w-[calc(100%-3.5rem)] text-sm font-bold">Минимальная сумма</h4>
                <p class="ml-14 w-[calc(100%-3.5rem)] text-sm break-all">
                    {{ promo.salesOrderFrom ? `${promo.salesOrderFrom} рублей` : 'Не указана' }}
                </p>
                <template v-if="promo.schedule">
                    <h4 class="mt-4 ml-14 w-[calc(100%-3.5rem)] text-sm font-bold">Действует</h4>
                    <p class="ml-14 w-[calc(100%-3.5rem)] text-sm">{{ promo.schedule }}</p>
                </template>
            </div>
        </div>
        <div v-if="!isOver" class="w-full px-3">
            <PromoTypeActionButton
                :promo-type-code="promo.promoTypeCode"
                :offers-promo-code="promo.offersPromoCode"
                :custom-label="promo.simpleActionButtonTitle"
                :site-url="promo.siteUrl"
                :has-contacts="promo.addresses.length > 0"
                @get-promo-code="emit('get-promo-code', $event)"
                @show-contacts="emit('show-contacts')"
            />
        </div>
    </div>
</template>
