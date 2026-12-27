<script setup lang="ts">
import CloseIcon from '@/components/primitives/icons/CloseIcon.vue';
import PromoView from '@/components/promoShow/PromoView.vue';
import { usePhotoUrls } from '@/composables/usePhotoUrls';
import type { PromoPage } from '@/types/promo/PromoPage';
import type { PromoPhoto } from '@/types/promo/PromoPhoto';
import { computed, onMounted, useTemplateRef } from 'vue';

const props = defineProps<{
    promo: PromoPage;
    /** The photos of the form in the order of display. */
    photos: PromoPhoto[];
}>();

const emit = defineEmits<{ close: [] }>();

const dialog = useTemplateRef('dialog');
const photoUrls = usePhotoUrls(() => props.photos);
const shownPromo = computed<PromoPage>(() => ({ ...props.promo, photos: photoUrls.value }));

/** A followed link must not replace the page with the unsaved form. */
function keepForm(event: MouseEvent): void {
    const link = (event.target as Element).closest('a');

    if (!link || link.dataset.galleryPhoto !== undefined) {
        return;
    }

    if (link.getAttribute('href')?.startsWith('http')) {
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
    } else if (!/^(mailto|tel):/.test(link.getAttribute('href') ?? '')) {
        event.preventDefault();
    }
}

// The browser itself keeps the focus inside, closes the dialog with Escape and returns the focus to the button.
onMounted(() => dialog.value?.showModal());
</script>

<template>
    <dialog ref="dialog" class="promo-preview" aria-labelledby="promo-preview-title" @close="emit('close')">
        <div class="bg-brand-dark sticky top-0 z-50 flex items-center justify-between gap-4 px-4 py-3 text-white">
            <div>
                <h2 id="promo-preview-title" class="text-lg font-bold">Предпросмотр акции</h2>
                <p class="text-sm opacity-70">Так акцию увидят посетители. Изменения ещё не сохранены.</p>
            </div>
            <button type="button" class="shrink-0 rounded-md p-2 hover:bg-white/10" aria-label="Закрыть предпросмотр" @click="dialog?.close()">
                <CloseIcon />
            </button>
        </div>
        <div class="mx-auto w-full max-w-[1140px] px-4 py-10" @click="keepForm">
            <PromoView :promo="shownPromo" />
        </div>
    </dialog>
</template>

<style scoped>
.promo-preview {
    margin: 0;
    width: 100%;
    max-width: none;
    height: 100%;
    max-height: none;
    overflow-y: auto;
    border: 0;
    padding: 0;
    /* The background of the public page. */
    background: #041a41;
}
</style>

<style>
html:has(.promo-preview[open]) {
    overflow: hidden;
}
</style>
