<script setup lang="ts">
import HelpPostLink from '@/components/help/HelpPostLink.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { ContactModel, MenuData } from '@/types';

defineProps<{
    contact: ContactModel;
    /** Absent for the seconds of a deploy when the new assets are served by the previous PHP code */
    navbarMenu?: MenuData[];
    posts: Array<{ id: number; title: string; slug: string }>;
}>();
</script>

<template>
    <SiteLayout :contact="contact" :navbar-menu="navbarMenu">
        <section class="mt-8 rounded-2xl bg-white p-8 max-md:mt-4 max-md:p-4">
            <h1 class="text-4xl font-bold max-md:text-3xl">GM справка</h1>
            <p class="mt-2 text-lg">Один аккаунт для всех сервисов GM</p>
            <ul class="mt-8 grid grid-cols-4 gap-4 max-lg:grid-cols-3 max-md:grid-cols-1 max-md:gap-2">
                <li v-for="post in posts" :key="post.id">
                    <HelpPostLink :post="post" />
                </li>
            </ul>
        </section>
    </SiteLayout>
</template>
