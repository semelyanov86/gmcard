<script setup lang="ts">
import PromoActionButton from '@/components/Profile/PromoActionButton.vue';
import ApproveIcon from '@/components/Promo/icons/ApproveIcon.vue';
import DeleteIcon from '@/components/Promo/icons/DeleteIcon.vue';
import { usePromoActions } from '@/composables/usePromoActions';
import type { ProfilePromo } from '@/types/promo/ProfilePromo';
import { ModalLink } from '@inertiaui/modal-vue';

defineProps<{ promo: ProfilePromo }>();

const { approvePromo } = usePromoActions();
</script>

<template>
    <PromoActionButton
        :as="ModalLink"
        label="Отклонить"
        :href="route('moderation.promos.reject-form', { promo: promo.id, revision: promo.revision })"
    >
        <DeleteIcon />
    </PromoActionButton>
    <PromoActionButton label="Одобрить" @click="approvePromo(promo)"><ApproveIcon /></PromoActionButton>
</template>
