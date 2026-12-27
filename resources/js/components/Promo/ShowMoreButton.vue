<script setup lang="ts">
const props = defineProps<{
    isLoading: boolean;
}>();

const emit = defineEmits<{
    (e: 'click'): void;
}>();
</script>

<template>
    <button
        class="show-more-button flex items-center justify-center rounded-md text-center"
        type="button"
        :disabled="props.isLoading"
        @click="emit('click')"
    >
        {{ props.isLoading ? 'Загружаем…' : 'Показать еще' }}
        <img src="/images/png/images/spiner.png" class="ml-4 h-[16px] w-[16px]" alt="" />
    </button>
</template>

<style scoped>
.show-more-button {
    height: 55px;
    width: 449px;
    max-width: 100%;
    background-color: #f9d914;
}

.show-more-button:disabled {
    cursor: wait;
    opacity: 0.7;
}

.show-more-button:focus-visible {
    outline: 2px solid #f9d914;
    outline-offset: 2px;
}
</style>
