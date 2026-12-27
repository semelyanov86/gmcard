<script setup lang="ts">
import SectionsButton from '@/components/SectionsButton.vue';
import type { MenuData } from '@/types';
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ menuItems: MenuData[] }>();

/** On narrow screens the list opens by the button, on wide ones it is always there. */
const isOpen = ref(false);
</script>

<template>
    <nav class="w-62 shrink-0 max-lg:order-first max-lg:w-full" aria-label="Мои разделы">
        <SectionsButton v-model="isOpen" controls="promo-sections" class="lg:hidden" />
        <ul
            id="promo-sections"
            class="flex w-full flex-col divide-y divide-black/20 rounded-2xl bg-white py-2 max-lg:mt-2"
            :class="{ 'max-lg:hidden': !isOpen }"
        >
            <li v-for="item in menuItems" :key="item.id" class="flex flex-col">
                <Link
                    :href="item.url"
                    class="mx-4 my-2 px-4 py-2 text-blue-500 underline hover:rounded-lg hover:bg-blue-950 hover:text-white hover:no-underline"
                >
                    {{ item.label }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
