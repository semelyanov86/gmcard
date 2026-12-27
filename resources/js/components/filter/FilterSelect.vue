<script setup lang="ts">
import FilterField from '@/components/filter/FilterField.vue';
import { computed, ref } from 'vue';

const props = defineProps<{
    label: string;
    options: { value: number; label: string }[];
    allLabel: string;
    /** Shown while the filter is not used. */
    placeholder: string;
}>();

const selected = defineModel<number | null>({ required: true });
const isOpen = ref(false);
const selectedLabel = computed(() => props.options.find(({ value }) => value === selected.value)?.label);
</script>

<template>
    <FilterField v-slot="{ id }" v-model="selected" v-model:open="isOpen" :label="label" :options="options" :all-label="allLabel">
        <button
            :id="id"
            type="button"
            class="h-12 w-full cursor-pointer truncate rounded-md border border-white pr-9 pl-4 text-left text-white hover:border-gray-300"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            {{ selectedLabel ?? placeholder }}
        </button>
    </FilterField>
</template>
