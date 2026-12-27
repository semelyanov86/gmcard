<script setup lang="ts">
/** Also stands for an editor that could not be loaded, then the async component gives the error. */
defineProps<{ error?: Error }>();
</script>

<template>
    <p v-if="error" role="alert" class="rounded-md border border-red-600 p-4 text-sm text-red-600">
        Редактор не загрузился. Проверьте соединение и обновите страницу. Несохранённые изменения при этом пропадут.
    </p>
    <div v-else role="status" aria-label="Редактор загружается" class="h-60 animate-pulse rounded-md bg-gray-100"></div>
</template>
