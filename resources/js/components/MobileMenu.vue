<script setup lang="ts">
import type { MenuData } from '@/types';

/** The same items as in NavBar, which is hidden on narrow screens. */
defineProps<{ menuItems: MenuData[] }>();

const emit = defineEmits<{ select: [] }>();
</script>

<template>
    <nav class="bg-brand-darker max-w-full overflow-hidden" aria-label="Меню сайта">
        <div class="animated-block bg-brand-dark-slate w-full rounded-b-md px-12 py-4 font-semibold shadow-lg">
            <ul class="flex flex-col">
                <li v-for="item in menuItems" :key="item.id" class="py-3 opacity-85 hover:opacity-100">
                    <a target="_blank" rel="noopener noreferrer" :href="item.url" class="text-base text-white" @click="emit('select')">{{
                        item.label
                    }}</a>
                </li>
            </ul>
        </div>
    </nav>
</template>
