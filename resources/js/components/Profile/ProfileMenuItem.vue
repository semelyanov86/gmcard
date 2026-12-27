<script setup lang="ts">
import ProfileTabLink from '@/components/Profile/ProfileTabLink.vue';
import type { ProfileTab } from '@/types/enums/profile';

interface Props {
    tab: ProfileTab;
    label: string;
    isActive: boolean;
    count?: number;
}

const props = defineProps<Props>();
</script>

<template>
    <ProfileTabLink
        v-bind="props"
        :class="[
            'mx-4 my-2 px-4 py-2 hover:no-underline',
            isActive
                ? 'rounded-lg bg-secondary text-white'
                : 'text-primary underline hover:rounded-lg hover:bg-secondary hover:text-white hover:no-underline',
        ]"
    />
</template>
