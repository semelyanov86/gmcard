<script setup lang="ts">
import PhotoControls from '@/components/Promo/PhotoControls.vue';
import PromoAdditionalPhotos from '@/components/Promo/PromoAdditionalPhotos.vue';
import PromoCoverUpload from '@/components/Promo/PromoCoverUpload.vue';
import type { PromoPhoto } from '@/types/promo/PromoPhoto';
import { ModalLink } from '@inertiaui/modal-vue';
import { computed, onBeforeUnmount, ref, useTemplateRef } from 'vue';

/** The first photo is the cover, the next two have their own places, the rest are additional. */
const MAIN_PHOTOS = 3;

/** The photos in the order of display, without gaps. */
const photos = defineModel<PromoPhoto[]>({ required: true });

defineProps<{ error?: string }>();

const previewUrls = new Map<File, string>();
const urls = computed(() => photos.value.map(photoUrl));

const coverUpload = useTemplateRef('coverUpload');
const thirdPlaceOpened = ref(false);
const optionalPlaces = computed(() => (thirdPlaceOpened.value || photos.value.length >= MAIN_PHOTOS ? [1, 2] : [1]));

onBeforeUnmount(() => {
    previewUrls.forEach((url) => URL.revokeObjectURL(url));
});

function photoUrl(photo: PromoPhoto): string {
    if ('path' in photo) {
        return photo.path.startsWith('http') ? photo.path : `/storage/${photo.path}`;
    }

    const url = previewUrls.get(photo.file) ?? URL.createObjectURL(photo.file);
    previewUrls.set(photo.file, url);

    return url;
}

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
    <div class="mt-8 flex w-full flex-col rounded-2xl bg-white p-8 md:p-4">
        <div class="mb-8 flex w-full flex-row justify-between max-md:flex-col">
            <div>
                <h3 class="text-base font-bold">Загрузите привлекательное изображение для вашей акции</h3>
                <p class="all_text text-black/50">Обязательна только 1 (первая) фотография, остальные по желанию.</p>
            </div>
            <div class="flex items-center gap-2 max-md:mt-4">
                <img src="/images/png/constructor/picture-sale.png" class="h-6 w-8" alt="Картинка" />
                <ModalLink :href="route('promos.photo-help')" :navigate="true" class="text-left text-sm font-semibold text-blue-600 hover:underline">
                    У меня нет фото,<br class="max-sm:hidden" />
                    что делать?
                </ModalLink>
            </div>
        </div>
        <div class="flex flex-wrap justify-between gap-2">
            <PromoCoverUpload ref="coverUpload" :photo-url="urls[0] ?? null" @select="setPhoto(0, $event)">
                <PhotoControls v-if="urls[0]" :index="0" :count="urls.length" @move="movePhoto(0, $event)" @remove="removePhoto(0)" />
            </PromoCoverUpload>

            <div
                v-for="index in optionalPlaces"
                :key="index"
                class="file_upload files_img relative flex h-56 w-56 flex-col items-center justify-center overflow-hidden rounded-2xl bg-slate-100"
            >
                <div class="relative z-10 flex h-full w-full flex-col items-center justify-center">
                    <h2 v-if="!urls[index]" class="text-sm font-bold lg:text-base">Обложка (необязательно)</h2>
                    <label v-if="!urls[index]" :for="`uploadImage${index + 1}`" class="text-sm text-gray-400">Файл не выбран</label>
                    <input
                        type="file"
                        :id="`uploadImage${index + 1}`"
                        accept="image/*"
                        :aria-label="urls[index] ? `Заменить фото ${index + 1}` : undefined"
                        :class="
                            urls[index]
                                ? 'absolute inset-0 z-20 opacity-0 focus:border-none focus:outline-none'
                                : 'files_inp custom-file-input absolute bottom-10 left-10 focus:border-none focus:outline-none'
                        "
                        @change="handleFileChange(index, $event)"
                    />
                </div>
                <template v-if="urls[index]">
                    <img :src="urls[index]" :alt="`Обложка ${index + 1}`" class="absolute inset-0 z-0 h-full w-full rounded-2xl object-cover" />
                    <PhotoControls :index="index" :count="urls.length" @move="movePhoto(index, $event)" @remove="removePhoto(index)" />
                </template>
            </div>

            <div
                v-if="optionalPlaces.length === 1"
                class="file_uploadPlus files_img relative flex h-56 w-56 flex-col items-center justify-center overflow-hidden rounded-2xl border bg-white p-8 hover:cursor-pointer hover:border-dashed hover:border-blue-700"
                @click="thirdPlaceOpened = true"
            >
                <span class="textPlus absolute bottom-10 text-center"
                    >Добавить еще место <br />
                    под фото</span
                >
            </div>
        </div>

        <PromoAdditionalPhotos :urls="urls" :first-index="MAIN_PHOTOS" @change="handleFileChange" @move="movePhoto" @remove="removePhoto" />
        <p v-if="error" class="mt-2 text-sm text-red-600">{{ error }}</p>
    </div>
</template>
