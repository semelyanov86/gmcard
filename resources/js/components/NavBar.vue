<script setup lang="ts">
import SearchIcon from '@/components/primitives/icons/SearchIcon.vue';
import { PROMO_LIST_PROPS } from '@/composables/useNextPromos';
import type { MenuData } from '@/types';
import type { PromoFiltersModel } from '@/types/filter/PromoFiltersModel';
import { router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        menuItems: MenuData[];
        /** The list of promos on this page. Without it the search opens the main page. */
        submitUrl?: string;
        filters?: PromoFiltersModel;
        /** Leave the page without the bar with the site links and the search. */
        hideTopBar?: boolean;
    }>(),
    {
        hideTopBar: false,
    },
);

const search = ref(props.filters?.search ?? '');

watch(
    () => props.filters,
    (f) => {
        search.value = f?.search ?? '';
    },
    { deep: true },
);

function submitSearch(): void {
    const url = props.submitUrl ?? route('main');
    const s = search.value.trim();
    router.get(
        url,
        {
            city: props.filters?.city ?? undefined,
            min_discount: props.filters?.min_discount ?? undefined,
            promo_type: props.filters?.promo_type ?? undefined,
            search: s !== '' ? s : undefined,
        },
        // From a page without promos the search leads to another one, and Back has to return here.
        props.submitUrl === undefined
            ? {}
            : {
                  preserveState: true,
                  preserveScroll: true,
                  replace: true,
                  only: [...PROMO_LIST_PROPS, 'filters'],
              },
    );
}
</script>

<template>
    <div v-if="!hideTopBar" class="w-full pt-10 max-md:pt-4" id="topBar">
        <div class="mb-4 flex w-full flex-wrap items-center gap-x-6 gap-y-3 rounded-md bg-brand-blue px-5 py-[7px] shadow-2xl max-md:p-2">
            <!-- On a phone the same links are in the menu of the header. -->
            <ul class="flex flex-wrap items-center gap-x-4 gap-y-1 max-md:hidden">
                <li v-for="item in menuItems" :key="item.id" class="cursor-pointer text-[16px] text-white">
                    <a target="_blank" rel="noopener noreferrer" :href="item.url" class="hover:border-b-2 hover:border-white">{{ item.label }}</a>
                </li>
            </ul>
            <form name="search" role="search" class="flex min-w-[260px] flex-1 items-center gap-2" @submit.prevent="submitSearch">
                <input
                    v-model="search"
                    type="search"
                    name="search"
                    autocomplete="off"
                    aria-label="Поиск акций"
                    class="h-[41px] w-full min-w-0 flex-1 rounded-md border-none px-4"
                    placeholder="Что вы хотите найти?"
                />
                <button
                    type="submit"
                    class="group flex h-[41px] shrink-0 items-center justify-center rounded-md bg-brand-yellow-dark px-6 text-[16px] font-bold hover:text-brand-orange focus:ring-2 focus:ring-brand-yellow-dark max-md:px-4"
                >
                    <SearchIcon custom-class="mr-1 group-hover:stroke-brand-orange" />
                    Найти
                </button>
            </form>
        </div>
    </div>
</template>
