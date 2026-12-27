<script setup lang="ts">
import type { PromoFiltersModel } from '@/types/filter/PromoFiltersModel';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    filters?: PromoFiltersModel;
    /** The same list without the query and the filters */
    resetUrl: string;
    /** What to say when nothing was asked for, and there are no promos at all */
    emptyTitle: string;
}>();

const search = computed(() => props.filters?.search ?? null);
const hasFilters = computed(() => Boolean(props.filters?.city || props.filters?.min_discount || props.filters?.promo_type));

const title = computed(() => {
    if (search.value) {
        return `По запросу «${search.value}» ничего не нашлось`;
    }

    return hasFilters.value ? 'С такими фильтрами акций нет' : props.emptyTitle;
});

const advice = computed(() => {
    if (search.value) {
        return hasFilters.value ? 'Попробуйте другое слово или уберите фильтры.' : 'Проверьте, нет ли опечатки, или попробуйте другое слово.';
    }

    return hasFilters.value ? 'Уберите часть фильтров, чтобы увидеть больше акций.' : 'Загляните позже или выберите другую категорию.';
});
</script>

<template>
    <div
        role="status"
        class="mt-8 mb-12 flex flex-col items-center rounded-2xl border border-white/10 bg-white/5 px-12 py-20 text-center max-md:px-4 max-md:py-10"
    >
        <p class="max-w-2xl text-2xl font-bold wrap-anywhere text-white max-md:text-xl">{{ title }}</p>
        <p class="mt-3 max-w-2xl text-lg text-white/80">{{ advice }}</p>
        <Link
            v-if="search || hasFilters"
            :href="resetUrl"
            preserve-scroll
            class="mt-8 rounded-md bg-brand-yellow-dark px-8 py-3 text-lg font-bold text-black hover:opacity-90"
        >
            {{ search && hasFilters ? 'Сбросить поиск и фильтры' : search ? 'Сбросить поиск' : 'Сбросить фильтры' }}
        </Link>
    </div>
</template>
