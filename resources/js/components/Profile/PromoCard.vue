<script setup lang="ts">
import Tooltip from '@/components/Profile/Tooltip.vue';
import { ProfilePromo } from '@/types/promo/ProfilePromo';
import dayjs from 'dayjs';
import { computed } from 'vue';

const props = defineProps<{
    promo: ProfilePromo;
}>();

function resolveStorageUrl(path: string): string {
    return path.startsWith('http') ? path : `/storage/${path}`;
}

const coverUrl = computed(() => {
    if (props.promo.photos?.length) {
        return resolveStorageUrl(props.promo.photos[0]);
    }
    if (props.promo.img && props.promo.img.trim() !== '') {
        return resolveStorageUrl(props.promo.img);
    }
    return '/images/png/profile/product6.png';
});

const promoBadgeIcon = computed(() => props.promo.promoTypeIcon || '');

const placementTerm = computed(() => {
    const format = (date?: string | null) => dayjs(date).format('DD.MM.YYYY HH:mm');

    switch (props.promo.status) {
        case 'scheduled':
            return `Начнётся ${format(props.promo.startedAt)}`;
        case 'completed':
            return `Завершена ${format(props.promo.availableTill)}`;
        default:
            return props.promo.availableTill ? `Срок до ${format(props.promo.availableTill)}` : '';
    }
});

function handleImageError(e: Event) {
    const target = e.target as HTMLImageElement;
    if (target) {
        target.src = '/images/png/profile/product6.png';
    }
}
</script>

<template>
    <div>
        <div class="main_card promo-card relative mt-7 rounded-xl">
            <div class="promo-card-image-wrap rounded-t-3xl bg-white">
                <img :src="coverUrl" class="promo-card-image w-full rounded-t-3xl bg-white" alt="Товар" @error="handleImageError" />
            </div>
            <div class="absolute -top-6 left-4 z-10" data-tooltip-target="tooltip-default" type="button">
                <img v-if="promoBadgeIcon" class="promo-card-discount-badge" :src="promoBadgeIcon" :alt="props.promo.type || 'Скидка на товар'" />
            </div>
            <Tooltip id="tooltip-default" text="Скидка" :show="true" />
            <div class="down_block promo-card-content overflow-hidden rounded-b-3xl bg-white text-black">
                <h3 class="line-clamp-2 px-6 py-4">{{ props.promo.description || 'Без описания' }}</h3>
                <div class="promo-card-divider w-full bg-black opacity-10"></div>
                <div class="flex items-center justify-between px-6 py-4">
                    <span class="promo-card-type font-bold">{{ props.promo.type }}</span>
                    <img v-if="promoBadgeIcon" class="promo-card-icon" :src="promoBadgeIcon" :alt="props.promo.type || 'Скидка на товар'" />
                </div>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-between">
            <span class="text-icon text-sm">{{ placementTerm }}</span>
            <!-- <div class="flex items-center gap-1">
                <LikeIcon />
                <span class="text-icon text-sm">{{ props.promo.likes_count || 0 }}</span>
            </div> -->
        </div>
        <p v-if="props.promo.restartNote" class="promo-card-note mt-2 text-sm text-amber-300">{{ props.promo.restartNote }}</p>
    </div>
</template>

<style scoped>
.promo-card {
    width: 262px;
}

.promo-card-note {
    max-width: 262px;
}

.promo-card-discount-badge {
    height: 52px;
    width: 77px;
}

.promo-card-image-wrap {
    height: 260px;
    overflow: hidden;
}

.promo-card-image {
    height: 100%;
    object-fit: cover;
}

.promo-card-content {
    height: 136px;
    font-size: 15px;
}

.promo-card-divider {
    height: 1px;
}

.promo-card-type {
    font-size: 17px;
}

.promo-card-icon {
    height: 26px;
    width: 26px;
}

@media (min-width: 1024px) {
    .promo-card-note {
        max-width: 232px;
    }

    .promo-card {
        width: 232px;
    }

    .promo-card-image-wrap {
        height: 220px;
    }

    .promo-card-content {
        height: 150px;
    }
}
</style>
