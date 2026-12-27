<script setup lang="ts">
import { onClickOutside } from '@vueuse/core';
import { nextTick, useId, useTemplateRef } from 'vue';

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

function optionButtons(): HTMLElement[] {
    return [...(root.value?.querySelectorAll<HTMLElement>('li button') ?? [])];
}

/** The focus would disappear together with the list, so it goes back to the control. */
function closeByKeyboard(): void {
    document.getElementById(id)?.focus();
    // The control may open the list when it gets the focus, so this is the last step.
    isOpen.value = false;
}

function select(value: number | null, event: MouseEvent): void {
    selected.value = value;

    // Only a click made by a key has no detail. After a tap the focus would open the keyboard of the phone.
    if (event.detail === 0) {
        closeByKeyboard();
    } else {
        isOpen.value = false;
    }
}

/** The arrows walk through the list, so Tab goes straight to the next filter. */
async function moveFocus(step: 1 | -1): Promise<void> {
    isOpen.value = true;
    await nextTick();

    const items = optionButtons();
    const next = items.indexOf(document.activeElement as HTMLElement) + step;

    (items[next] ?? (next < 0 ? document.getElementById(id) : null))?.focus();
}

function closeWhenLeft(event: FocusEvent): void {
    if (event.relatedTarget instanceof Node && !root.value?.contains(event.relatedTarget)) {
        isOpen.value = false;
    }
}
</script>

<template>
    <div
        ref="root"
        class="flex items-center gap-3 max-[1201px]:flex-col max-[1201px]:items-stretch max-[1201px]:gap-1"
        @keydown.esc="closeByKeyboard"
        @keydown.down.prevent="moveFocus(1)"
        @keydown.up.prevent="moveFocus(-1)"
        @focusout="closeWhenLeft"
    >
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
                tabindex="-1"
                class="absolute top-full right-0 left-0 z-40 mt-1 max-h-48 overflow-y-auto rounded-b border border-gray-400 bg-white text-black shadow-lg"
            >
                <li v-for="option in [{ value: null, label: allLabel }, ...options]" :key="option.value ?? 'all'">
                    <button
                        type="button"
                        tabindex="-1"
                        class="w-full cursor-pointer px-4 py-2 text-left hover:bg-gray-200"
                        :class="{ 'bg-brand-yellow-light': option.value === selected }"
                        :aria-current="option.value === selected"
                        @click="select(option.value, $event)"
                    >
                        {{ option.label }}
                    </button>
                </li>
                <li v-if="options.length === 0 && emptyMessage" class="px-4 py-2 text-gray-500">{{ emptyMessage }}</li>
            </ul>
        </div>
    </div>
</template>
