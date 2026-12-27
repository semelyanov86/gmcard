<script setup lang="ts">
import ProfileTabLink from '@/components/Profile/ProfileTabLink.vue';
import { ProfileTab } from '@/types/enums/profile';

interface Props {
    isActive: boolean;
    count?: number;
}

const props = defineProps<Props>();
</script>

<template>
    <ProfileTabLink
        v-bind="props"
        :tab="ProfileTab.Moderation"
        label="Заявки на модерацию"
        :class="[
            'ml-2 h-10 rounded-lg px-6 py-2 text-center text-base font-bold focus:ring-2',
            isActive ? 'bg-secondary text-white' : 'bg-brand-yellow-dark hover:text-brand-orange focus:ring-brand-yellow-dark',
        ]"
    />
</template>
