<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';

/** Opens the list of the sections of the cabinet on the screens where it does not fit beside the page. */
defineProps<{
    /** Name of the open section */
    current?: string;
    count?: number;
    /** Id of the list */
    controls: string;
}>();

const isOpen = defineModel<boolean>({ required: true });
</script>

<template>
    <button
        type="button"
        class="flex min-h-12 w-full items-center justify-between gap-3 rounded-md bg-brand-yellow-dark px-5 py-2 text-left text-black shadow-2xl"
        :aria-expanded="isOpen"
        :aria-controls="controls"
        @click="isOpen = !isOpen"
    >
        <span>
            <span class="font-bold">Мои разделы</span>
            <span v-if="current" class="block text-sm">
                {{ current }}<template v-if="count !== undefined"> ({{ count }})</template>
            </span>
        </span>
        <ChevronDown class="h-5 w-5 shrink-0 transition-transform" :class="{ 'rotate-180': isOpen }" aria-hidden="true" />
    </button>
</template>
