<script setup lang="ts">
import FlashToaster from '@/components/system/FlashToaster.vue';
import AdaptiveImage from '@/components/ui/AdaptiveImage.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <section class="flex h-full w-full items-center justify-center pt-10 pb-14">
        <div class="bestForm flex w-[500px] flex-col items-center justify-center px-4">
            <FlashToaster />
            <Link :href="route('main')"><AdaptiveImage image-path="logo" alt="GM, на главную" class="h-14 w-14" :critical="true" /></Link>
            <slot />
        </div>
    </section>
</template>
