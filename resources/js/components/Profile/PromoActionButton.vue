<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        /** Names the action for everyone: a tooltip next to the icon, or a visible text where there is no hover. */
        label: string;
        as?: Component | 'button';
    }>(),
    { as: 'button' },
);
</script>

<template>
    <component
        :is="as"
        :type="as === 'button' ? 'button' : undefined"
        class="group relative flex cursor-pointer items-center gap-2 rounded-md text-icon touch:border touch:border-white/20 touch:py-1 touch:pr-3 touch:pl-1 touch:text-sm touch:text-white"
    >
        <slot />
        <span
            class="pointer-events-none absolute top-1/2 right-full z-20 mr-2 -translate-y-1/2 rounded-lg bg-tooltip px-3 py-2 text-sm whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100 touch:pointer-events-auto touch:static touch:mr-0 touch:translate-y-0 touch:bg-transparent touch:p-0 touch:opacity-100"
        >
            {{ label }}
        </span>
    </component>
</template>
