<script setup lang="ts">
import SanatoriumPromotionCard from '@/components/main/SanatoriumPromotionCard.vue';
import ShowMoreButton from '@/components/Promo/ShowMoreButton.vue';
import { useNextPromos } from '@/composables/useNextPromos';
import type { PromoCardModel } from '@/types/promo/PromoCardModel';
import { useRemember } from '@inertiajs/vue3';
import { computed, reactive } from 'vue';

const PORTION = 12;

const props = defineProps<{
    promos?: PromoCardModel[];
}>();

const { hasNext, isLoading, loadNext } = useNextPromos();
/** Kept in the browser history, so a return from a promo shows as many cards as before */
const shown = useRemember(reactive({ count: PORTION }), 'shownPromos') as { count: number };
const allPromos = computed(() => props.promos ?? []);
const shownPromos = computed(() => allPromos.value.slice(0, shown.count));
const hasMore = computed(() => allPromos.value.length > shownPromos.value.length || hasNext.value);

/** The home page gets its whole selection at once, a category asks the server for the next portion */
function showMore(): void {
    shown.count += PORTION;

    if (allPromos.value.length < shown.count) {
        loadNext();
    }
}
</script>

<template>
    <div class="h-px w-full bg-white opacity-10"></div>
    <div class="mt-6 mb-12 flex w-full flex-col">
        <h3 class="popular-title font-bold text-white">Популярные акции</h3>
        <div class="flex flex-wrap justify-between">
            <SanatoriumPromotionCard v-for="promo in shownPromos" :key="promo.id" :promo="promo" />
        </div>
        <div v-if="hasMore" class="mt-16 flex items-center justify-center">
            <ShowMoreButton :is-loading="isLoading" @click="showMore" />
        </div>
        <div class="mt-12 h-px w-full bg-white opacity-10"></div>
    </div>
</template>

<style scoped>
.popular-title {
    font-size: 34px;
}
</style>
