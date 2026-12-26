<script setup lang="ts">
import { Modal } from '@inertiaui/modal-vue';

/** Pages opened before a release ask for the window without a row, so there may be nothing to explain. */
const props = withDefaults(defineProps<{ title?: string | null; description?: string | null }>(), { title: null, description: null });
</script>

<template>
    <Modal :title="props.title ?? 'Подробнее об опции'" max-width="md" :part-classes="{ panel: 'p-6' }">
        <img src="/images/svg/pop-up/Info.svg" alt="" class="mx-auto my-6" />
        <p class="break-words whitespace-pre-line text-black">
            {{ props.description ?? 'Подробного описания этой опции пока нет. Задайте вопрос в службу поддержки, контакты есть внизу страницы.' }}
        </p>
    </Modal>
</template>
