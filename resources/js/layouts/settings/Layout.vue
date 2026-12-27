<script setup lang="ts">
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { ContactModel, MenuData } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{ contact?: ContactModel; navbarMenu?: MenuData[] }>();

const SECTIONS = [
    { title: 'Профиль', routeName: 'profile.edit' },
    { title: 'Пароль', routeName: 'password.edit' },
    { title: 'Двухфакторная аутентификация', routeName: 'two-factor.settings' },
];
</script>

<template>
    <SiteLayout :contact="contact" :navbar-menu="navbarMenu">
        <div class="mt-8 rounded-2xl bg-white p-8 max-md:mt-4 max-md:p-4">
            <Link :href="route('profile')" class="text-primary hover:underline">← Личный кабинет</Link>
            <h1 class="mt-3 text-4xl font-bold max-md:text-3xl">Настройки</h1>
            <div class="mt-8 flex gap-12 max-lg:flex-col max-lg:gap-6">
                <nav class="w-64 shrink-0 max-lg:w-full" aria-label="Разделы настроек">
                    <ul class="flex flex-col gap-1">
                        <li v-for="section in SECTIONS" :key="section.routeName">
                            <Link
                                :href="route(section.routeName)"
                                class="block rounded-lg px-4 py-2"
                                :class="route().current(section.routeName) ? 'bg-secondary text-white' : 'text-primary hover:bg-slate-100'"
                                :aria-current="route().current(section.routeName) ? 'page' : undefined"
                            >
                                {{ section.title }}
                            </Link>
                        </li>
                    </ul>
                </nav>
                <div class="max-w-xl min-w-0 flex-1 space-y-12">
                    <slot />
                </div>
            </div>
        </div>
    </SiteLayout>
</template>
