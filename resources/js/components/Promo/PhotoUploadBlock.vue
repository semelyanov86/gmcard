<script setup lang="ts">
import AddPhotoPlaceButton from '@/components/Promo/AddPhotoPlaceButton.vue';
import PhotoControls from '@/components/Promo/PhotoControls.vue';
import PhotoPlace from '@/components/Promo/PhotoPlace.vue';
import PromoAdditionalPhotos from '@/components/Promo/PromoAdditionalPhotos.vue';
import PromoCoverUpload from '@/components/Promo/PromoCoverUpload.vue';
import { usePhotoUrls } from '@/composables/usePhotoUrls';
import type { PromoPhoto } from '@/types/promo/PromoPhoto';
import { ModalLink } from '@inertiaui/modal-vue';
import { computed, ref, useTemplateRef } from 'vue';

/** The first photo is the cover, the next two have their own places, the rest are additional. */
const MAIN_PHOTOS = 3;

/** The photos in the order of display, without gaps. */
const photos = defineModel<PromoPhoto[]>({ required: true });

defineProps<{ error?: string }>();

const urls = usePhotoUrls(() => photos.value);

const coverUpload = useTemplateRef('coverUpload');
const thirdPlaceOpened = ref(false);
const optionalPlaces = computed(() => (thirdPlaceOpened.value || photos.value.length >= MAIN_PHOTOS ? [1, 2] : [1]));

/** Replaces the photo at the index. A file for an empty place goes to the end of the gallery. */
function setPhoto(index: number, file: File) {
    const next = [...photos.value];
    next[Math.min(index, next.length)] = { file };
    photos.value = next;
}

function movePhoto(index: number, offset: -1 | 1) {
    const next = [...photos.value];
    [next[index], next[index + offset]] = [next[index + offset], next[index]];
    photos.value = next;
}

function removePhoto(index: number) {
    photos.value = photos.value.filter((_, i) => i !== index);
}

function handleFileChange(index: number, event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    input.value = '';

    if (!file) {
        return;
    }

    // The first photo becomes the cover whatever place it was chosen in, so it is cropped like a cover.
    if (photos.value.length === 0) {
        coverUpload.value?.crop(file);
    } else {
        setPhoto(index, file);
    }
}
</script>

<template>
    <div class="mt-8 flex w-full flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <div class="mb-8 flex w-full flex-row justify-between max-md:flex-col">
            <div>
                <h3 class="text-base font-bold">Загрузите привлекательное изображение для вашей акции</h3>
                <p class="all_text text-black/50">Фотографии можно не добавлять. Первая из них станет обложкой акции.</p>
            </div>
            <div class="flex items-center gap-2 max-md:mt-4">
                <img src="/images/png/constructor/picture-sale.png" class="h-6 w-8" alt="Картинка" />
                <ModalLink :href="route('promos.photo-help')" :navigate="true" class="text-left text-sm font-semibold text-blue-600 hover:underline">
                    У меня нет фото,<br class="max-sm:hidden" />
                    что делать?
                </ModalLink>
            </div>
        </div>
        <div class="grid grid-cols-3 gap-4 max-[460px]:grid-cols-1 max-md:grid-cols-2">
            <PromoCoverUpload ref="coverUpload" :photo-url="urls[0] ?? null" @select="setPhoto(0, $event)">
                <PhotoControls v-if="urls[0]" :index="0" :count="urls.length" @move="movePhoto(0, $event)" @remove="removePhoto(0)" />
            </PromoCoverUpload>

            <PhotoPlace
                v-for="index in optionalPlaces"
                :key="index"
                :input-id="`uploadImage${index + 1}`"
                :label="`Фото ${index + 1} (необязательно)`"
                :url="urls[index]"
                @change="handleFileChange(index, $event)"
            >
                <PhotoControls v-if="urls[index]" :index="index" :count="urls.length" @move="movePhoto(index, $event)" @remove="removePhoto(index)" />
            </PhotoPlace>

            <AddPhotoPlaceButton v-if="optionalPlaces.length === 1" @click="thirdPlaceOpened = true" />
        </div>

        <PromoAdditionalPhotos :urls="urls" :first-index="MAIN_PHOTOS" @change="handleFileChange" @move="movePhoto" @remove="removePhoto" />
        <p v-if="error" data-field-error class="mt-2 text-sm text-red-600">{{ error }}</p>
    </div>
</template>
