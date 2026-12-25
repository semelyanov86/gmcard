<script setup lang="ts">
import Tooltip from '@/components/Profile/Tooltip.vue';
import ApproveIcon from '@/components/Promo/icons/ApproveIcon.vue';
import DeleteIcon from '@/components/Promo/icons/DeleteIcon.vue';
import { ModalLink } from '@inertiaui/modal-vue';

interface Props {
    promoId: number;
    revision?: number;
    onApprove?: () => void;
}

const props = defineProps<Props>();
</script>

<template>
    <div class="mt-7 flex flex-col items-center gap-4">
        <ModalLink
            :href="route('moderation.promos.reject-form', { promo: props.promoId, revision: props.revision })"
            data-tooltip-target="tooltip-reject"
            data-tooltip-placement="top"
            class="relative"
        >
            <DeleteIcon />
        </ModalLink>
        <Tooltip id="tooltip-reject" text="Отклонить" :show="true" />

        <button type="button" data-tooltip-target="tooltip-approve" data-tooltip-placement="top" class="relative" @click="props.onApprove?.()">
            <ApproveIcon />
        </button>
        <Tooltip id="tooltip-approve" text="Одобрить" :show="true" />
    </div>
</template>
