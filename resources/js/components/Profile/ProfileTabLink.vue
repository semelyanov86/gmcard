<script setup lang="ts">
import { PROMO_LIST_PROPS } from '@/composables/useNextPromos';
import { ProfileTab } from '@/types/enums/profile';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    tab: ProfileTab;
    label: string;
    isActive: boolean;
    /** Number of the promos in the tab */
    count?: number;
}>();

const href = computed(() => route('profile', props.tab === ProfileTab.Profile ? {} : { tab: props.tab }));
/** The flash message is asked for too, otherwise the browser would keep the shown one with the new tab */
const tabProps = [...PROMO_LIST_PROPS, 'tab', 'tabCounts', 'flash', 'meta'];
</script>

<template>
    <Link :href="href" :only="tabProps" :aria-current="props.isActive ? 'page' : undefined" preserve-state preserve-scroll>
        {{ props.label }}<template v-if="props.count !== undefined"> ({{ props.count }})</template>
    </Link>
</template>
