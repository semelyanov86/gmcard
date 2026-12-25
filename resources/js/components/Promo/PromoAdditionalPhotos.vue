<script setup lang="ts">
import PhotoControls from '@/components/Promo/PhotoControls.vue';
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
        <div class="mt-5 flex cursor-pointer items-center justify-center" @click="isOpen = !isOpen">
            <p class="border-b border-dashed border-[#2578cf] text-base text-[#2578cf] max-sm:text-sm">Загрузить дополнительные фотографии</p>
            <ChevronDownIcon :custom-class="`morePhotosChevron ${isOpen ? 'morePhotosChevronOpen' : ''}`" />
        </div>

        <div v-if="isOpen" class="mt-5 flex flex-col">
            <h3 class="text-center font-bold">Дополнительные фото в карточке под спойлером (не обязательно)</h3>
            <p class="all_text mt-5 px-0 text-center text-black/50 sm:px-16">
                Выберите стиль отображения дополнительных фото, увидеть отличия вы сможете при просмотре акции.
            </p>

            <div class="relative mt-4 flex flex-wrap justify-between">
                <div v-for="(index, place) in indexes" :key="index" class="additionalPhotoSlot relative h-full overflow-hidden">
                    <template v-if="!urls[index]">
                        <div class="additionalPhotoPlaceholderBg additionalPhotoThumb relative w-full rounded-2xl" />
                        <div class="additionalPhotoFooter relative flex w-full flex-col items-center">
                            <input
                                type="file"
                                :id="`additionalPhoto${place + 1}`"
                                accept="image/*"
                                class="custom-file-inputs absolute top-4 left-0 w-full focus:border-none focus:outline-none"
                                @change="emit('change', index, $event)"
                            />
                            <label :for="`additionalPhoto${place + 1}`" class="additionalPhotoLabel absolute top-14 text-sm"> Файл не выбран </label>
                        </div>
                    </template>

                    <template v-else>
                        <img :src="urls[index]" class="additionalPhotoThumb w-full rounded-2xl object-cover" alt="Фото" />
                        <PhotoControls :index="index" :count="urls.length" @move="emit('move', index, $event)" @remove="emit('remove', index)" />
                    </template>
                </div>

                <!-- Кнопка добавить 5-й слот -->
                <div
                    v-if="indexes.length === DEFAULT_PLACES"
                    class="additionalPhotoAdd additionalPhotoSlot additionalPhotoAddHoverBorder relative flex flex-col items-center justify-center overflow-hidden rounded-2xl border bg-white hover:cursor-pointer hover:border-dashed"
                    @click="extraPlaceOpened = true"
                >
                    <span class="absolute bottom-8 px-4 text-center text-sm"
                        >Добавить еще место <br />
                        под фото</span
                    >
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.additionalPhotoSlot {
    width: 130px;
}

.additionalPhotoPlaceholderBg {
    background: #e9eef1;
}

.additionalPhotoThumb {
    height: 130px;
}

.additionalPhotoFooter {
    height: 80px;
}

.additionalPhotoAdd {
    height: 200px;
}

.additionalPhotoLabel {
    color: #a1a5a6;
}

.additionalPhotoAddHoverBorder:hover {
    border-color: #0066cb;
}

.morePhotosChevron {
    color: #2578cf;
    width: 20px;
    height: 20px;
    transition: transform 150ms ease;
}

.morePhotosChevronOpen {
    transform: rotate(180deg);
}
</style>
