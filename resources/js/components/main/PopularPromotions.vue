<script setup lang="ts">
import PromoTile from '@/components/Promo/PromoTile.vue';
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

/** The selection of the home page comes as a whole, a category and a search ask the server for the next portion */
function showMore(): void {
    shown.count += PORTION;

    if (allPromos.value.length < shown.count) {
        loadNext();
    }
}
</script>

<template>
    <div class="mb-12 flex w-full flex-col">
        <ul class="mt-11 promo-grid">
            <li v-for="promo in shownPromos" :key="promo.id" class="flex">
                <PromoTile :promo="promo" :href="route('promo.show', promo.id)" />
            </li>
        </ul>
        <div v-if="hasMore" class="mt-16 flex items-center justify-center">
            <ShowMoreButton :is-loading="isLoading" @click="showMore" />
        </div>
    </div>
</template>
