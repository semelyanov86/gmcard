<script setup lang="ts">
import PromoTypeIcon from '@/components/main/PromoTypeIcon.vue';
import PromoPicture from '@/components/Promo/PromoPicture.vue';
import PromoDeliveryBadge from '@/components/promoShow/PromoDeliveryBadge.vue';
import { computed } from 'vue';

const props = defineProps<{
    img?: string | null;
    photos?: string[] | null;
    title?: string | null;
    promoTypeIcon?: string | null;
    hasFreeDeliveryBadge?: boolean | null;
}>();

const cover = computed(() => (props.photos ?? []).find(Boolean) ?? props.img);
</script>

<template>
    <div class="promo-image relative w-full overflow-visible rounded-t-3xl">
        <div class="absolute -top-6 left-4 z-10">
            <PromoTypeIcon v-if="props.promoTypeIcon" :icon="props.promoTypeIcon" sizeClass="promo-image-type-badge" alt="Тип акции" />
            <img v-else class="specImgSale promo-image-badge-main" src="/images/png/images/discount.png" alt="Скидка на товар" />
        </div>
        <PromoDeliveryBadge v-if="props.hasFreeDeliveryBadge" />

        <PromoPicture
            data-role="promo-main-gallery-image"
            :path="cover"
            :type-icon="props.promoTypeIcon"
            :alt="props.title || 'Акция'"
            class="h-full w-full rounded-t-3xl"
        />
    </div>
</template>

<style scoped>
.promo-image {
    height: 380px;
}

.promo-image-badge-main {
    height: 90px;
    width: 90px;
}

.promo-image-type-badge {
    height: 90px;
    width: 90px;
}
</style>
