<script setup lang="ts">
import Footer from '@/components/Footer.vue';
import HelpHeader from '@/components/help/HelpHeader.vue';
import HelpPostLink from '@/components/help/HelpPostLink.vue';
import type { ContactModel } from '@/types';

const { contact, posts } = defineProps<{
    contact: ContactModel;
    posts: Array<{
        id: number;
        title: string;
        slug: string;
    }>;
}>();
</script>

<template>
    <section class="flex min-h-screen w-full flex-col items-center px-4 py-10">
        <HelpHeader />
        <ul class="mt-10 grid w-full max-w-[1100px] grid-cols-4 gap-4 max-lg:grid-cols-3 max-md:grid-cols-1">
            <li v-for="post in posts" :key="post.id">
                <HelpPostLink :post="post" />
            </li>
        </ul>
    </section>
    <Footer :contact="contact"></Footer>
</template>
