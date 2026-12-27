<script setup lang="ts">
import PromoActionButton from '@/components/Profile/PromoActionButton.vue';
import AdminMessageIcon from '@/components/Promo/icons/AdminMessageIcon.vue';
import CompleteIcon from '@/components/Promo/icons/CompleteIcon.vue';
import CopyIcon from '@/components/Promo/icons/CopyIcon.vue';
import DeleteIcon from '@/components/Promo/icons/DeleteIcon.vue';
import EditIcon from '@/components/Promo/icons/EditIcon.vue';
import { usePromoActions } from '@/composables/usePromoActions';
import type { ProfilePromo } from '@/types/promo/ProfilePromo';
import { Link } from '@inertiajs/vue3';

defineProps<{ promo: ProfilePromo }>();

const emit = defineEmits<{ 'show-admin-message': [] }>();

const { deletePromo, completePromo, duplicatePromo } = usePromoActions();
</script>

<template>
    <PromoActionButton label="Удалить" @click="deletePromo(promo)"><DeleteIcon /></PromoActionButton>
    <PromoActionButton :as="Link" label="Редактировать" :href="route('promos.edit', promo.id)"><EditIcon /></PromoActionButton>
    <PromoActionButton label="Сделать копию в черновики" @click="duplicatePromo(promo)"><CopyIcon /></PromoActionButton>
    <PromoActionButton v-if="promo.status === 'active'" label="Завершить акцию" @click="completePromo(promo)"><CompleteIcon /></PromoActionButton>
    <PromoActionButton v-if="promo.status === 'rejected'" label="Сообщение от администрации" @click="emit('show-admin-message')">
        <AdminMessageIcon />
    </PromoActionButton>
</template>
