<script setup lang="ts">
import FilterField from '@/components/filter/FilterField.vue';
import type { CityModel } from '@/types';
import { computed, ref, watch } from 'vue';

const props = defineProps<{ cities: CityModel[] }>();

const selected = defineModel<number | null>({ required: true });
const isOpen = ref(false);
const query = ref('');

const selectedName = computed(() => props.cities.find(({ id }) => id === selected.value)?.name ?? '');

/** The cities that start with the typed text go first. Until something is typed, the whole list is shown. */
const options = computed(() => {
    const text = query.value.trim().toLowerCase();
    const cities = text === selectedName.value.toLowerCase() ? props.cities : props.cities.filter(({ name }) => name.toLowerCase().includes(text));

    return cities
        .map(({ id, name }) => ({ value: id, label: name }))
        .sort((a, b) => Number(b.label.toLowerCase().startsWith(text)) - Number(a.label.toLowerCase().startsWith(text)));
});

function handleInput(): void {
    isOpen.value = true;

    if (query.value.trim() === '') {
        selected.value = null;
    }
}

/** A typed text without a choice changes nothing, so the field shows the chosen city again. */
watch([selectedName, isOpen], () => {
    if (!isOpen.value) {
        query.value = selectedName.value;
    }
});

query.value = selectedName.value;
</script>

<template>
    <FilterField
        v-slot="{ id }"
        v-model="selected"
        v-model:open="isOpen"
        label="Ваш город"
        :options="options"
        all-label="Все города"
        empty-message="Город не найден"
    >
        <input
            :id="id"
            v-model="query"
            type="text"
            autocomplete="off"
            placeholder="Выберите город"
            class="h-12 w-full rounded-md border border-white bg-transparent pr-9 pl-4 text-base text-white placeholder:text-white hover:border-gray-300"
            :aria-expanded="isOpen"
            @input="handleInput"
            @focus="isOpen = true"
            @click="isOpen = true"
        />
    </FilterField>
</template>
