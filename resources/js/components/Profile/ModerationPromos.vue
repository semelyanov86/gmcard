<script setup lang="ts">
import ModerationPromosList from '@/components/Moderation/ModerationPromosList.vue';
import { ProfilePromo } from '@/types/promo/ProfilePromo';
import { router } from '@inertiajs/vue3';

const props = defineProps<{
    promos: ProfilePromo[];
}>();

const approvePromo = (promo: ProfilePromo) => {
    router.post(
        route('moderation.promos.approve', promo.id),
        { revision: promo.revision },
        {
            preserveScroll: true,
        },
    );
};
</script>

<template>
    <ModerationPromosList
        title="Заявки на модерацию"
        empty-message="Нет заявок на модерацию"
        empty-sub-message=""
        :promos="props.promos"
        container-id="namoderasii"
        :on-approve="approvePromo"
    />
</template>
