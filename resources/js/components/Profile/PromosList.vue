<script setup lang="ts">
import PromoActions from '@/components/Profile/PromoActions.vue';
import PromoCard from '@/components/Profile/PromoCard.vue';
import NextPromosButton from '@/components/Promo/NextPromosButton.vue';
import { ProfilePromo } from '@/types/promo/ProfilePromo';

interface ActionsConfig {
    showDelete?: boolean;
    showEdit?: boolean;
    showComplete?: boolean;
    showRaise?: boolean;
    showAdminMessage?: boolean;
    onDelete?: (promoId: number) => void;
    onComplete?: (promoId: number) => void;
    onAdminMessage?: (promo: ProfilePromo) => void;
}

interface Props {
    title: string;
    emptyMessage: string;
    emptySubMessage?: string;
    promos: ProfilePromo[];
    containerId: string;
    actionsConfig?: ActionsConfig;
}

const props = withDefaults(defineProps<Props>(), {
    actionsConfig: () => ({
        showDelete: true,
        showEdit: true,
        showComplete: false,
        showRaise: false,
    }),
});
</script>

<template>
    <div class="bg-promo-container min-w-0 flex-1 rounded-2xl p-10 max-md:p-4" :id="props.containerId">
        <h2 class="mb-5 text-4xl text-white">{{ props.title }}</h2>

        <div v-if="!props.promos || props.promos.length === 0" class="py-10 text-center text-white">
            <p class="text-xl">{{ props.emptyMessage }}</p>
            <p v-if="props.emptySubMessage" class="mt-2 text-gray-400">{{ props.emptySubMessage }}</p>
        </div>

        <div v-else class="flex flex-wrap justify-between gap-4">
            <div v-for="promo in props.promos" :key="promo.id" class="flex min-w-[300px] gap-5 rounded-xl border border-white/10 bg-none px-5 pb-5">
                <PromoCard :promo="promo" />
                <PromoActions
                    :promo-id="promo.id"
                    :show-delete="props.actionsConfig?.showDelete ?? true"
                    :show-edit="props.actionsConfig?.showEdit ?? true"
                    :show-complete="(props.actionsConfig?.showComplete ?? false) && promo.status === 'active'"
                    :show-raise="props.actionsConfig?.showRaise ?? false"
                    :show-admin-message="props.actionsConfig?.showAdminMessage ?? false"
                    :on-delete="props.actionsConfig?.onDelete ? () => props.actionsConfig?.onDelete?.(promo.id) : undefined"
                    :on-complete="props.actionsConfig?.onComplete ? () => props.actionsConfig?.onComplete?.(promo.id) : undefined"
                    :on-admin-message="props.actionsConfig?.onAdminMessage ? () => props.actionsConfig?.onAdminMessage?.(promo) : undefined"
                />
            </div>
        </div>

        <NextPromosButton />
    </div>
</template>
