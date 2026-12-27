<script setup lang="ts">
import { hasText } from '@/lib/promoForm';
import { computed, defineAsyncComponent, ref, watch } from 'vue';
import RichTextEditorLoading from './RichTextEditorLoading.vue';
import ToggleSwitch from './ToggleSwitch.vue';

/** The rest of the form does not wait for the editor. */
const RichTextEditor = defineAsyncComponent({
    loader: () => import('./RichTextEditor.vue'),
    loadingComponent: RichTextEditorLoading,
    errorComponent: RichTextEditorLoading,
    delay: 0,
});

const props = defineProps<{
    description: string;
    conditions: string | null;
    descriptionError?: string;
    conditionsError?: string;
    /** A sample that the owner can start from */
    example?: string;
}>();

const emit = defineEmits<{
    openConditionsModal: [];
    'update:description': [value: string];
    'update:conditions': [value: string | null];
}>();

const textEditorOpen = ref(hasText(props.conditions ?? ''));

/** An error inside a closed block would not be seen. */
watch(
    () => props.conditionsError,
    (error) => (textEditorOpen.value ||= Boolean(error)),
);

const localDescription = computed({
    get: () => props.description,
    set: (value: string) => emit('update:description', value),
});

const localConditions = computed({
    get: () => props.conditions ?? '',
    set: (value: string) => emit('update:conditions', value === '' ? null : value),
});
</script>

<template>
    <div class="mt-8 flex w-full flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <h3 class="mb-4 font-bold">Описание акции</h3>
        <RichTextEditor v-model="localDescription" placeholder="Что вы предлагаете, кому и на каких условиях" />
        <button
            v-if="example && !hasText(description)"
            type="button"
            class="mt-3 cursor-pointer self-start text-blue-600 hover:underline"
            @click="localDescription = example"
        >
            Вставить пример описания
        </button>
        <p v-if="descriptionError" data-field-error class="mt-2 text-sm text-red-600">{{ descriptionError }}</p>
        <div class="my-6">
            <div class="h-px w-full bg-black/30"></div>
            <div class="my-4 flex flex-row items-center justify-between max-md:flex-col max-md:items-start">
                <p class="all_text mr-10 text-black/50 max-md:mr-0 max-md:mb-4">
                    <strong class="text-base text-black">Дополнительные условия.</strong>
                    Если по вашей акции есть какие-то дополнительные условия, о которых вы считаете нужным заявить - вы можете сделать это ниже. Если
                    никаких дополнительных условий нет, то оставьте поле пустым.
                    <span @click="emit('openConditionsModal')" class="ml-3 cursor-pointer text-blue-600 hover:underline">Подробнее</span>
                </p>
                <ToggleSwitch v-model="textEditorOpen" />
            </div>
        </div>
        <div v-show="textEditorOpen" class="mb-4">
            <div class="h-px w-full bg-black/30"></div>
            <RichTextEditor v-model="localConditions" />
            <p v-if="conditionsError" data-field-error class="mt-2 text-sm text-red-600">{{ conditionsError }}</p>
        </div>
    </div>
</template>
