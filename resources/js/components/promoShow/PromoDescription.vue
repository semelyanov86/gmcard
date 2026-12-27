<script setup lang="ts">
import PromoSocialLinks from '@/components/promoShow/PromoSocialLinks.vue';
import RichText from '@/components/RichText.vue';
import { photoPathUrl } from '@/lib/promoGallery';
import { computed, onUnmounted, ref, useTemplateRef } from 'vue';

const props = defineProps<{
    description?: string | null;
    socialLinks?: Record<string, string[] | null> | null;
    photos?: string[] | null;
}>();

const showGallery = ref(false);

const galleryPhotoUrls = computed(() => (props.photos ?? []).map(photoPathUrl));
const photosCount = computed(() => (props.photos ?? []).length);
const remainingPhotosCount = computed(() => photosCount.value);

const gallery = useTemplateRef<HTMLElement>('gallery');
let viewer: typeof import('@/lib/photoViewer') | null = null;

async function loadViewer() {
    return (viewer ??= await import('@/lib/photoViewer'));
}

const toggleGallery = () => {
    showGallery.value = !showGallery.value;

    if (showGallery.value) {
        // Only a head start: a failure matters when a photo is opened, and then it is handled.
        loadViewer().catch(() => {});
    }
};

async function showPhoto(index: number): Promise<void> {
    try {
        const { showPhotos } = await loadViewer();

        // The visitor may have left the page in the meantime.
        if (gallery.value) {
            showPhotos([...gallery.value.querySelectorAll('a')], index);
        }
    } catch {
        window.open(galleryPhotoUrls.value[index], '_blank', 'noopener');
    }
}

onUnmounted(() => viewer?.closePhotos());
</script>

<template>
    <div class="rounded-b-3xl bg-white px-0 py-1 2xl:px-4">
        <div class="masrginsBlock m-10 mt-4 mb-5 flex items-center justify-end">
            <div class="btnAndLike flex items-center gap-2">
                <div @click="toggleGallery" class="promo-gallery-toggle hover:bg-opacity-50 flex cursor-pointer items-center rounded-md px-2 py-2">
                    <img src="/images/png/constructor/picture-sale.png" alt="More Photo" class="w-10" />
                    <span class="ml-2 text-xs">
                        Показать
                        <br />
                        еще {{ remainingPhotosCount }} фото
                    </span>
                    <svg
                        :class="['icon ml-4 h-4 w-4 transition-transform', showGallery ? 'rotate-180' : '']"
                        viewBox="0 0 1024 1024"
                        xmlns="http://www.w3.org/2000/svg"
                    >
                        <path d="M903.232 256l56.768 50.432L512 768 64 306.432 120.768 256 512 659.072z" fill="currentColor" />
                    </svg>
                </div>
            </div>
        </div>
        <div class="h-px w-full bg-black/20"></div>
        <div v-show="showGallery" id="galBlock" ref="gallery" class="mx-10 mt-5 mb-5 flex flex-wrap justify-start gap-4">
            <a
                v-for="(photoUrl, i) in galleryPhotoUrls"
                :key="photoUrl + i"
                class="relative flex items-center justify-center"
                :href="photoUrl"
                data-gallery-photo
                :data-caption="`Фото ${i + 1}`"
                @click.exact.prevent="showPhoto(i)"
            >
                <img class="moreImgAfterBtn promo-gallery-thumb rounded-md object-cover" :src="photoUrl" />
                <div class="absolute flex hidden h-full w-full items-center justify-center rounded-md bg-black/80">
                    <img src="/images/png/sale/maximize.svg" class="w-16" alt="max" />
                </div>
            </a>
        </div>
        <div v-show="showGallery" id="border_line" class="h-px w-full bg-black/20"></div>
        <div class="masrginsBlock m-10 flex flex-col gap-4">
            <RichText v-if="props.description" :html="props.description" class="promo-text" />
            <p v-else class="promo-text">Описание акции отсутствует</p>
        </div>
        <PromoSocialLinks :links="props.socialLinks || null" />
    </div>
</template>

<style scoped>
.promo-gallery-toggle {
    background-color: #e5ecf0;
}

.promo-gallery-thumb {
    height: 110px;
    width: 110px;
}

.promo-text {
    letter-spacing: 0.5px;
}
</style>
