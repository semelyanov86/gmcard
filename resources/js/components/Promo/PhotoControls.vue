<script setup lang="ts">
import ChevronRightIcon from '@/components/primitives/icons/ChevronRightIcon.vue';
import TrashIcon from '@/components/primitives/icons/TrashIcon.vue';

/** Position of the photo in the gallery, 0 is the cover. */
defineProps<{ index: number; count: number }>();

const emit = defineEmits<{ move: [offset: -1 | 1]; remove: [] }>();

const buttonClass = 'rounded-md bg-white p-0.5 text-black/50 hover:text-black';
</script>

<template>
    <div class="absolute top-1 right-1 z-30 flex gap-1">
        <button
            v-if="index > 0"
            type="button"
            :class="buttonClass"
            :aria-label="`Переместить фото ${index + 1} ближе к началу`"
            @click="emit('move', -1)"
        >
            <ChevronRightIcon custom-class="h-6 towardsStart" />
        </button>
        <button
            v-if="index < count - 1"
            type="button"
            :class="buttonClass"
            :aria-label="`Переместить фото ${index + 1} ближе к концу`"
            @click="emit('move', 1)"
        >
            <ChevronRightIcon custom-class="h-6" />
        </button>
        <button type="button" :class="buttonClass" :aria-label="`Удалить фото ${index + 1}`" @click="emit('remove')">
            <TrashIcon />
        </button>
    </div>
</template>

<style scoped>
/* The "rotate-180" utility is defined twice in the project styles and turns the icon by 360 degrees. */
.towardsStart {
    transform: rotate(180deg);
}
</style>
