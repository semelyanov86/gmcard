<script setup lang="ts">
import AddPhotoPlaceButton from '@/components/Promo/AddPhotoPlaceButton.vue';
import PhotoControls from '@/components/Promo/PhotoControls.vue';
import PhotoPlace from '@/components/Promo/PhotoPlace.vue';
import ChevronDownIcon from '@/components/primitives/icons/ChevronDownIcon.vue';
import { computed, ref } from 'vue';

const DEFAULT_PLACES = 4;

const props = defineProps<{
    /** Addresses of all photos of the gallery. */
    urls: string[];
    /** Index of the first additional photo in the gallery. */
    firstIndex: number;
}>();

const emit = defineEmits<{
    change: [index: number, event: Event];
    move: [index: number, offset: -1 | 1];
    remove: [index: number];
}>();

const isOpen = ref(props.urls.length > props.firstIndex);
const extraPlaceOpened = ref(false);

const indexes = computed(() => {
    const places = Math.max(extraPlaceOpened.value ? DEFAULT_PLACES + 1 : DEFAULT_PLACES, props.urls.length - props.firstIndex);

    return Array.from({ length: places }, (_, place) => props.firstIndex + place);
});
</script>

<template>
    <div>
        <button
            type="button"
            class="mx-auto mt-5 flex cursor-pointer items-center justify-center gap-1 text-[#2578cf]"
            :aria-expanded="isOpen"
            @click="isOpen = !isOpen"
        >
            <span class="border-b border-dashed border-[#2578cf] text-base max-sm:text-sm">Загрузить дополнительные фотографии</span>
            <ChevronDownIcon :custom-class="`h-5 w-5 transition-transform ${isOpen ? 'rotate-180' : ''}`" />
        </button>

        <div v-if="isOpen" class="mt-5 flex flex-col">
            <h3 class="text-center font-bold">Дополнительные фото в карточке под спойлером (не обязательно)</h3>
            <p class="all_text mt-5 px-0 text-center text-black/50 sm:px-16">
                Выберите стиль отображения дополнительных фото, увидеть отличия вы сможете при просмотре акции.
            </p>

            <div class="mt-4 grid grid-cols-[repeat(auto-fill,minmax(130px,1fr))] gap-4">
                <PhotoPlace
                    v-for="(index, place) in indexes"
                    :key="index"
                    :input-id="`additionalPhoto${place + 1}`"
                    :label="`Фото ${index + 1}`"
                    :url="urls[index]"
                    @change="emit('change', index, $event)"
                >
                    <PhotoControls
                        v-if="urls[index]"
                        :index="index"
                        :count="urls.length"
                        @move="emit('move', index, $event)"
                        @remove="emit('remove', index)"
                    />
                </PhotoPlace>

                <AddPhotoPlaceButton v-if="indexes.length === DEFAULT_PLACES" @click="extraPlaceOpened = true" />
            </div>
        </div>
    </div>
</template>
