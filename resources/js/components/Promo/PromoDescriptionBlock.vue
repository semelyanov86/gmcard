<script setup lang="ts">
import { Ckeditor } from '@ckeditor/ckeditor5-vue';
import { Bold, ClassicEditor, Essentials, Heading, Italic, Link, List, Paragraph, Undo } from 'ckeditor5';
import { computed, ref } from 'vue';
import ToggleSwitch from './ToggleSwitch.vue';

import 'ckeditor5/ckeditor5.css';

const props = defineProps<{
    description: string;
    conditions: string | null;
    descriptionError?: string;
    conditionsError?: string;
}>();

const emit = defineEmits<{
    openConditionsModal: [];
    'update:description': [value: string];
    'update:conditions': [value: string | null];
}>();

const textEditorOpen = ref(false);

const localDescription = computed({
    get: () => props.description,
    set: (value: string) => emit('update:description', value),
});

const localConditions = computed({
    get: () => props.conditions ?? '',
    set: (value: string) => emit('update:conditions', value === '' ? null : value),
});

const editor = ClassicEditor;
/** The server keeps only what this toolbar offers, see App\Services\Content\RichText. */
const editorConfig = {
    plugins: [Essentials, Bold, Italic, Paragraph, Undo, Link, List, Heading],
    toolbar: {
        items: ['undo', 'redo', '|', 'heading', '|', 'bold', 'italic', '|', 'link', '|', 'bulletedList', 'numberedList'],
    },
    link: {
        defaultProtocol: 'https://',
        allowedProtocols: ['https?', 'mailto', 'tel'],
    },
    licenseKey: 'GPL',
};
</script>

<template>
    <div class="mt-8 flex w-full flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <h3 class="mb-4 font-bold">Описание акции</h3>
        <Ckeditor v-model="localDescription" :editor="editor" :config="editorConfig" />
        <p v-if="descriptionError" class="mt-2 text-sm text-red-600">{{ descriptionError }}</p>
        <div class="my-6">
            <div class="h-px w-full bg-black/30"></div>
            <div class="my-4 flex flex-row items-center justify-between max-md:flex-col max-md:items-start">
                <p class="all_text mr-10 text-black/50 max-md:mr-0 max-md:mb-4">
                    <strong class="text-base text-black">Допополнительные условия.</strong>
                    Если по вашей акции есть какие-то дополнительные условия, о которых вы считаете нужным заявить - вы можете сделать это ниже. Если
                    никаких дополнительных условий нет, то оставьте поле пустым.
                    <span @click="emit('openConditionsModal')" class="ml-3 cursor-pointer text-blue-600 hover:underline">Подробнее</span>
                </p>
                <ToggleSwitch v-model="textEditorOpen" />
            </div>
        </div>
        <div v-show="textEditorOpen" class="mb-4">
            <div class="h-px w-full bg-black/30"></div>
            <Ckeditor v-model="localConditions" :editor="editor" :config="editorConfig" />
            <p v-if="conditionsError" class="mt-2 text-sm text-red-600">{{ conditionsError }}</p>
        </div>
    </div>
</template>

<style>
.ck-editor__editable {
    min-height: 200px;
}
</style>
