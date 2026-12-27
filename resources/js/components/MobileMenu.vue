<script setup lang="ts">
import LogoutLink from '@/components/LogoutLink.vue';
import type { AppPageProps, MenuData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';

/** The same items as in NavBar, which has no room for them on narrow screens, and the ones of the account. */
defineProps<{ menuItems: MenuData[] }>();

const emit = defineEmits<{ select: [] }>();

const page = usePage<AppPageProps>();
</script>

<template>
    <nav class="max-w-full overflow-hidden bg-brand-darker md:hidden" aria-label="Меню сайта">
        <div class="animated-block w-full rounded-b-md bg-brand-dark-slate px-12 py-4 font-semibold shadow-lg">
            <ul v-if="page.props.auth.user" class="mb-2 flex flex-col border-b border-white/40 pb-2 text-base text-white">
                <li>
                    <Link :href="route('profile')" class="block py-3" @click="emit('select')">Личный кабинет</Link>
                </li>
                <li>
                    <Link :href="route('promos.create')" class="block py-3" @click="emit('select')">Запустить акцию</Link>
                </li>
                <li>
                    <LogoutLink class="block w-full py-3 text-left" />
                </li>
            </ul>
            <ul class="flex flex-col">
                <li v-for="item in menuItems" :key="item.id" class="opacity-85 hover:opacity-100">
                    <a target="_blank" rel="noopener noreferrer" :href="item.url" class="block py-3 text-base text-white" @click="emit('select')">{{
                        item.label
                    }}</a>
                </li>
            </ul>
        </div>
    </nav>
</template>
