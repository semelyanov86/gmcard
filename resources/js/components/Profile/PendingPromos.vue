<script setup lang="ts">
import PromosList from '@/components/Profile/PromosList.vue';
import { usePromoActions } from '@/composables/usePromoActions';
import { ProfilePromo } from '@/types/promo/ProfilePromo';

const props = defineProps<{
    promos: ProfilePromo[];
}>();

const { deletePromo } = usePromoActions();
</script>

<template>
    <PromosList
        title="Мои акции на модерации"
        empty-message="Сейчас ни одна ваша акция не ждёт модерации"
        empty-sub-message="После отправки акция появится здесь."
        :promos="props.promos"
        container-id="pendingPromo"
        :actions-config="{
            showDelete: true,
            showEdit: true,
            onDelete: deletePromo,
        }"
    />
</template>
