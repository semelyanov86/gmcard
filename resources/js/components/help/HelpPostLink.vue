<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    post: { title: string; slug: string };
    isCurrent?: boolean;
}>();
</script>

<template>
    <Link
        :href="route('help.post', { slug: post.slug })"
        class="flex min-h-32 w-full items-center justify-center border-4 px-4 py-3 text-center text-xl font-bold wrap-anywhere text-[#093a9c] hover:border-[#fae115] hover:bg-white max-md:min-h-20"
        :class="isCurrent ? 'border-[#fae115] bg-white' : 'border-transparent bg-[#ebf0f5]'"
        :aria-current="isCurrent ? 'page' : undefined"
    >
        {{ post.title }}
    </Link>
</template>
