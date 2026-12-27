<script setup lang="ts">
import PromoTile from '@/components/Promo/PromoTile.vue';
import type { ProfilePromo } from '@/types/promo/ProfilePromo';
import dayjs from 'dayjs';
import { computed } from 'vue';

/** A promo of the personal account with its actions. */
const props = defineProps<{
    promo: ProfilePromo;
    /** The page of the promo, when the visitor may open it. */
    href?: string | null;
}>();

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
</script>

<template>
    <li class="flex min-w-0 gap-5 rounded-xl border border-white/10 px-5 pt-11 pb-5 touch:flex-col touch:gap-4">
        <div class="flex min-w-0 flex-1 flex-col">
            <PromoTile :promo="promo" :href="href" class="flex-1">
                <p v-if="promo.description" class="mt-1 line-clamp-2 text-sm wrap-anywhere text-black/60">{{ promo.description }}</p>
            </PromoTile>
            <p v-if="placementTerm" class="mt-4 text-sm text-white/70">{{ placementTerm }}</p>
            <p v-if="promo.restartNote" class="mt-2 text-sm text-amber-300">{{ promo.restartNote }}</p>
        </div>
        <div class="flex flex-col items-center gap-4 touch:flex-row touch:flex-wrap touch:gap-2">
            <slot />
        </div>
    </li>
</template>
