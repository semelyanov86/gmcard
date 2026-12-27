<script setup lang="ts">
defineProps<{
    modelValue: boolean;
    disabled?: boolean;
    /** The accessible name, when no text belongs to the switch. */
    label?: string;
    /** The id of the text that explains the switch */
    describedBy?: string;
}>();

defineEmits<{
    'update:modelValue': [value: boolean];
}>();
</script>

<template>
    <label class="toggle-switch relative inline-flex shrink-0 items-center" :class="disabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'">
        <input
            type="checkbox"
            :checked="modelValue"
            :disabled="disabled"
            :aria-label="label"
            :aria-describedby="describedBy"
            @change="$emit('update:modelValue', ($event.target as HTMLInputElement).checked)"
            class="peer sr-only"
        />
        <div
            class="toggle-bg relative h-7 w-14 rounded-full border border-gray-200 bg-gray-200 peer-checked:border-blue-600 peer-checked:bg-blue-600 peer-focus:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-blue-400 peer-focus-visible:ring-offset-2"
        ></div>
    </label>
</template>

<style scoped>
.toggle-bg::after {
    content: '';
    position: absolute;
    top: 0.0625rem;
    left: 0.125rem;
    height: 1.5rem;
    width: 1.5rem;
    border-radius: 9999px;
    border: 1px solid rgb(209, 213, 219);
    background-color: white;
    transition: transform 0.2s ease-in-out;
}

.peer:checked ~ .toggle-bg::after {
    transform: translateX(1.55rem);
    border-color: white;
}
</style>
