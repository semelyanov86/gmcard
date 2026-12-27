<script setup lang="ts">
import { onClickOutside } from '@vueuse/core';
import { useId, useTemplateRef } from 'vue';

/** A filter with a list of values under it. The control gets the id for the label. */
defineProps<{
    label: string;
    options: { value: number; label: string }[];
    /** The name of the first item, which removes the filter. */
    allLabel: string;
    emptyMessage?: string;
}>();

const selected = defineModel<number | null>({ required: true });
const isOpen = defineModel<boolean>('open', { required: true });

const id = useId();
const root = useTemplateRef('root');

onClickOutside(root, () => (isOpen.value = false));

function select(value: number | null): void {
    selected.value = value;
    isOpen.value = false;
}
</script>

<template>
    <div ref="root" class="flex items-center gap-3 max-[1201px]:flex-col max-[1201px]:items-stretch max-[1201px]:gap-1" @keydown.esc="isOpen = false">
        <label :for="id" class="text-base text-white">{{ label }}</label>
        <div class="relative w-52 max-[1201px]:w-full">
            <slot :id="id" />
            <img
                src="/images/png/icons/down.png"
                class="pointer-events-none absolute top-1/2 right-4 h-1 w-2 -translate-y-1/2 transition-transform"
                :class="{ 'rotate-180': isOpen }"
                alt=""
            />
            <ul
                v-if="isOpen"
                class="absolute top-full right-0 left-0 z-40 mt-1 max-h-48 overflow-y-auto rounded-b border border-gray-400 bg-white text-black shadow-lg"
            >
                <li v-for="option in [{ value: null, label: allLabel }, ...options]" :key="option.value ?? 'all'">
                    <button
                        type="button"
                        class="w-full cursor-pointer px-4 py-2 text-left hover:bg-gray-200"
                        :class="{ 'bg-brand-yellow-light': option.value === selected }"
                        :aria-current="option.value === selected"
                        @click="select(option.value)"
                    >
                        {{ option.label }}
                    </button>
                </li>
                <li v-if="options.length === 0 && emptyMessage" class="px-4 py-2 text-gray-500">{{ emptyMessage }}</li>
            </ul>
        </div>
    </div>
</template>
