<script setup lang="ts">
import { Ckeditor } from '@ckeditor/ckeditor5-vue';
import { Bold, ClassicEditor, Essentials, Heading, Italic, Link, List, Paragraph, Undo } from 'ckeditor5';

import 'ckeditor5/ckeditor5.css';
import russian from 'ckeditor5/translations/ru.js';

/** Takes most of the code of the promo form, so import it only through defineAsyncComponent(). */
const html = defineModel<string>({ required: true });

const props = defineProps<{ placeholder?: string }>();

/** The server keeps only what this toolbar offers, see App\Services\Content\RichText. */
const config = {
    plugins: [Essentials, Bold, Italic, Paragraph, Undo, Link, List, Heading],
    toolbar: {
        items: ['undo', 'redo', '|', 'heading', '|', 'bold', 'italic', '|', 'link', '|', 'bulletedList', 'numberedList'],
        // On a phone the buttons go to the next line. The menu of the hidden ones was cut by the edge of the form.
        shouldNotGroupWhenFull: true,
    },
    link: {
        defaultProtocol: 'https://',
        allowedProtocols: ['https?', 'mailto', 'tel'],
    },
    placeholder: props.placeholder,
    language: 'ru',
    translations: [russian],
    licenseKey: 'GPL',
};
</script>

<template>
    <Ckeditor v-model="html" :editor="ClassicEditor" :config="config" />
</template>

<style>
.ck-editor__editable {
    min-height: 200px;
}
</style>
