<script setup lang="ts">
import PromoTypeIcon from '@/components/main/PromoTypeIcon.vue';
import PromoPicture from '@/components/Promo/PromoPicture.vue';
import type { PromoCardModel } from '@/types/promo/PromoCardModel';
import { Link } from '@inertiajs/vue3';

/** The card of a promo in the public lists and in the personal account. The slot is for the lines under the name. */
defineProps<{
    promo: PromoCardModel;
    /** Without it the card is not a link. */
    href?: string | null;
}>();
</script>

<template>
    <component :is="href ? Link : 'div'" :href="href ?? undefined" class="relative flex w-full flex-col text-black">
        <div class="absolute -top-6 left-4 z-10">
            <PromoTypeIcon :icon="promo.promoTypeIcon" alt="" />
        </div>
        <PromoPicture :path="promo.img" :type-icon="promo.promoTypeIcon" :alt="promo.name || 'Акция'" class="h-50 w-full rounded-t-xl" />
        <div class="flex flex-1 flex-col rounded-b-3xl bg-white">
            <div class="min-h-[79px] flex-1 px-6 py-4 text-[15px]">
                <h3 class="line-clamp-2 wrap-anywhere">{{ promo.name || 'Без названия' }}</h3>
                <slot />
            </div>
            <div class="flex h-14 items-center justify-between gap-3 border-t border-black/10 px-6">
                <span class="text-[17px] font-bold">{{ promo.type }}</span>
                <PromoTypeIcon :icon="promo.promoTypeIcon" size-class="h-6.5 w-6.5" alt="" />
            </div>
        </div>
    </component>
</template>
