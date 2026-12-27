<script setup lang="ts">
import PromoTypeIcon from '@/components/main/PromoTypeIcon.vue';
import { photoPathUrl } from '@/lib/promoGallery';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    /** The stored path of the photo. Without it, or when the file is lost, the icon of the promo type is shown. */
    path?: string | null;
    typeIcon?: string | null;
    alt: string;
}>();

const isLost = ref(false);
const url = computed(() => (props.path?.trim() && !isLost.value ? photoPathUrl(props.path) : null));

watch(
    () => props.path,
    () => {
        isLost.value = false;
    },
);
</script>

<template>
    <img v-if="url" :src="url" class="bg-white object-cover" :alt="alt" @error="isLost = true" />
    <div v-else class="flex items-center justify-center bg-linear-to-b from-[#e5ecf0] to-[#c9d8e4]" role="img" :aria-label="`${alt}, без фотографии`">
        <PromoTypeIcon v-if="typeIcon" :icon="typeIcon" size-class="h-24 w-24 opacity-60" alt="" />
        <img v-else src="/images/png/images/discount.png" class="h-24 w-24 opacity-60" alt="" />
    </div>
</template>
