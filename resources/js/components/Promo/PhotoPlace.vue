<script setup lang="ts">
/** A place for one photo. The whole card opens the choice of a file, the slot is for the controls of a chosen photo. */
defineProps<{
    inputId: string;
    /** What the place is for, "Обложка" or "Фото 2". */
    label: string;
    url?: string | null;
}>();

const emit = defineEmits<{ change: [event: Event] }>();
</script>

<template>
    <div
        class="group relative flex aspect-square min-w-0 flex-col items-center justify-center gap-1 overflow-hidden rounded-2xl bg-slate-100 p-3 text-center has-focus-visible:ring-2 has-focus-visible:ring-blue-700"
    >
        <img v-if="url" :src="url" :alt="label" class="absolute inset-0 h-full w-full object-cover" />
        <template v-else>
            <img src="/images/png/constructor/picture-sale.png" class="mb-2 w-12" alt="" />
            <span class="text-sm font-bold">{{ label }}</span>
            <span class="text-sm text-[#0066cb] group-hover:underline">Выбрать фото</span>
        </template>
        <input
            :id="inputId"
            type="file"
            accept="image/*"
            class="absolute inset-0 z-10 h-full w-full cursor-pointer opacity-0"
            :aria-label="url ? `Заменить: ${label}` : `Выбрать: ${label}`"
            @change="emit('change', $event)"
        />
        <slot />
    </div>
</template>
