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

/** The first photo is the cover, which is already shown above. */
const galleryPhotoUrls = computed(() => (props.photos ?? []).slice(1).map(photoPathUrl));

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
    <div class="rounded-b-3xl bg-white px-0 py-1 max-[1201px]:px-4">
        <template v-if="galleryPhotoUrls.length > 0">
            <div class="mx-10 mt-4 mb-5 flex justify-end max-md:mx-4">
                <button
                    type="button"
                    class="promo-gallery-toggle flex cursor-pointer items-center gap-2 rounded-md px-3 py-2 text-left text-xs max-[1000px]:w-full"
                    aria-controls="promo-gallery"
                    :aria-expanded="showGallery"
                    @click="toggleGallery"
                >
                    <img src="/images/png/constructor/picture-sale.png" class="w-10" alt="" />
                    <span>{{ showGallery ? 'Скрыть' : 'Показать ещё' }} {{ galleryPhotoUrls.length }} фото</span>
                    <svg
                        :class="['ml-auto h-4 w-4 transition-transform', { 'rotate-180': showGallery }]"
                        viewBox="0 0 1024 1024"
                        xmlns="http://www.w3.org/2000/svg"
                        aria-hidden="true"
                    >
                        <path d="M903.232 256l56.768 50.432L512 768 64 306.432 120.768 256 512 659.072z" fill="currentColor" />
                    </svg>
                </button>
            </div>
            <div class="h-px w-full bg-black/20"></div>
            <div v-show="showGallery" id="promo-gallery" ref="gallery" class="mx-10 my-5 flex flex-wrap gap-4 max-md:mx-4">
                <a
                    v-for="(photoUrl, i) in galleryPhotoUrls"
                    :key="photoUrl + i"
                    :href="photoUrl"
                    data-gallery-photo
                    :data-caption="`Фото ${i + 2}`"
                    @click.exact.prevent="showPhoto(i)"
                >
                    <img class="h-[110px] w-[110px] rounded-md object-cover" :src="photoUrl" :alt="`Фото ${i + 2}`" />
                </a>
            </div>
            <div v-show="showGallery" class="h-px w-full bg-black/20"></div>
        </template>
        <div class="mx-10 my-6 max-md:mx-4">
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

.promo-text {
    letter-spacing: 0.5px;
}
</style>
