<script setup lang="ts">
import PromoTypeIcon from '@/components/main/PromoTypeIcon.vue';
import type { PromoTypeCode, PromoTypeModel } from '@/types';
import { ref } from 'vue';

/** Numbers of the tiles in the CSS classes. They are not the ids of the types. */
const TILE_NUMBERS: Record<PromoTypeCode, number> = {
    simple: 1,
    coupon: 2,
    gift: 3,
    one_plus_one: 4,
    two_plus_one: 5,
    cashback: 6,
    konkurs: 7,
};

interface Props {
    selectedPromo: number | null;
    promoTypes: PromoTypeModel[];
}

interface Emits {
    (e: 'update:selectedPromo', value: number): void;
}

const props = defineProps<Props>();
const emit = defineEmits<Emits>();

const hoveredPromo = ref<number | null>(null);
const activeTooltip = ref<number | null>(null);

function selectPromo(id: number) {
    emit('update:selectedPromo', id);
}

/** A type made in the admin panel has no picture in the CSS, so its tile shows the uploaded icon. */
function tileNumber(type: PromoTypeModel): number | undefined {
    return TILE_NUMBERS[type.code as PromoTypeCode];
}

function getPictureClasses(type: PromoTypeModel): string {
    const isSelected = props.selectedPromo === type.id;
    const number = tileNumber(type);

    if (number === undefined) {
        return isSelected ? 'bg-yellow-400' : 'border border-gray-300';
    }

    if (isSelected) {
        return `bgColor${number}`;
    }

    if (hoveredPromo.value === type.id) {
        return number === 1 ? 'bgColor1' : `promo_hover${number}`;
    }

    return `promo_image${number}`;
}

function getPromoClasses(type: PromoTypeModel): string {
    const sizeClasses = type.size === 'large' ? 'promo_blocks promo-block-large' : 'promo_blocks2 promo-block-small';

    return `${sizeClasses} max-sm:h-40! max-sm:w-full! rounded-2xl relative flex justify-center cursor-pointer ${getPictureClasses(type)}`;
}

function showTooltip(id: number) {
    activeTooltip.value = id;
}

function hideTooltip() {
    activeTooltip.value = null;
}
</script>

<template>
    <div class="mt-4 flex flex-wrap justify-between gap-4 rounded-2xl bg-white p-8 max-md:gap-2 max-md:p-4 max-sm:grid max-sm:grid-cols-2">
        <div
            v-for="promo in promoTypes"
            :key="promo.id"
            :id="`promo${promo.id}`"
            :class="getPromoClasses(promo)"
            @mouseenter="hoveredPromo = promo.id"
            @mouseleave="hoveredPromo = null"
            @click="selectPromo(promo.id)"
        >
            <PromoTypeIcon
                v-if="!tileNumber(promo) && promo.icon"
                :icon="promo.icon"
                :alt="promo.title"
                size-class="mt-8 max-h-16 w-16 self-start object-contain"
            />
            <span class="text-bottom absolute bottom-4 text-base font-bold">{{ promo.title }}</span>
            <button
                type="button"
                :aria-label="`Что такое «${promo.title}»`"
                :aria-describedby="activeTooltip === promo.id ? `promo-hint-${promo.id}` : undefined"
                @click.stop="showTooltip(promo.id)"
                @focus="showTooltip(promo.id)"
                @blur="hideTooltip"
                @mouseenter="showTooltip(promo.id)"
                @mouseleave="hideTooltip"
                class="absolute top-2 right-4 cursor-pointer rounded-full bg-white px-2 py-0.5 text-xs hover:bg-gray-100"
            >
                ?
            </button>
            <div
                v-show="activeTooltip === promo.id"
                :id="`promo-hint-${promo.id}`"
                role="tooltip"
                class="absolute top-8 left-0 z-10 inline-block w-80 rounded-lg bg-gray-900 px-3 py-2 text-sm font-medium text-white shadow-sm max-lg:fixed max-lg:inset-x-4 max-lg:top-auto max-lg:bottom-4 max-lg:w-auto"
            >
                {{ promo.description }}
            </div>
        </div>
    </div>
</template>
