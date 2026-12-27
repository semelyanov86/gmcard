<script setup lang="ts">
import ShowMoreButton from '@/components/Promo/ShowMoreButton.vue';
import { useNextPromos } from '@/composables/useNextPromos';

const { hasNext, isLoading, loadNext } = useNextPromos();
</script>

<template>
    <div v-if="hasNext" class="mt-10 flex items-center justify-center">
        <ShowMoreButton :is-loading="isLoading" @click="loadNext" />
    </div>
</template>
