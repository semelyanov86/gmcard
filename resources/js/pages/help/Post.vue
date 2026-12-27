<script setup lang="ts">
import HelpPostLink from '@/components/help/HelpPostLink.vue';
import RichText from '@/components/RichText.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { ContactModel, MenuData } from '@/types';
import { Link } from '@inertiajs/vue3';

defineProps<{
    contact: ContactModel;
    /** Absent for the seconds of a deploy when the new assets are served by the previous PHP code */
    navbarMenu?: MenuData[];
    post: { id: number; title: string; content: string; slug: string };
    posts: Array<{ id: number; title: string; slug: string }>;
}>();
</script>

<template>
    <SiteLayout :contact="contact" :navbar-menu="navbarMenu">
        <div class="mt-8 flex items-start gap-8 rounded-2xl bg-white p-8 max-lg:flex-col max-md:mt-4 max-md:p-4">
            <article class="min-w-0 flex-1 max-lg:w-full">
                <Link :href="route('help')" class="text-primary hover:underline">← GM справка</Link>
                <h1 class="mt-3 text-4xl font-bold wrap-anywhere max-md:text-3xl">{{ post.title }}</h1>
                <RichText class="mt-6" :html="post.content" />
            </article>
            <nav class="w-72 shrink-0 max-lg:w-full" aria-label="Разделы справки">
                <ul class="flex flex-col gap-2 max-lg:grid max-lg:grid-cols-3 max-md:grid-cols-1">
                    <li v-for="postItem in posts" :key="postItem.id">
                        <HelpPostLink :post="postItem" :is-current="postItem.id === post.id" />
                    </li>
                </ul>
            </nav>
        </div>
    </SiteLayout>
</template>
