<script setup lang="ts">
import Footer from '@/components/Footer.vue';
import HelpHeader from '@/components/help/HelpHeader.vue';
import HelpPostLink from '@/components/help/HelpPostLink.vue';
import RichText from '@/components/RichText.vue';
import type { ContactModel } from '@/types';

const { contact, post, posts } = defineProps<{
    contact: ContactModel;
    post: {
        id: number;
        title: string;
        content: string;
        slug: string;
    };
    posts: Array<{
        id: number;
        title: string;
        slug: string;
    }>;
}>();
</script>

<template>
    <section class="flex w-full flex-col items-center px-4 py-10">
        <HelpHeader />
        <div class="mt-10 flex w-full max-w-6xl items-start gap-8 max-lg:flex-col">
            <article class="min-w-0 flex-1 max-lg:w-full">
                <h1 class="text-center text-4xl wrap-anywhere text-[#093a9c] max-md:text-3xl">{{ post.title }}</h1>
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
    </section>
    <Footer :contact="contact" />
</template>
