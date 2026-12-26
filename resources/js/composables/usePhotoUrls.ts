import { photoPathUrl } from '@/lib/promoGallery';
import type { PromoPhoto } from '@/types/promo/PromoPhoto';
import { tryOnScopeDispose } from '@vueuse/core';
import { computed, watch } from 'vue';

/**
 * Addresses of the photos of a form in the order of display. A chosen file gets a temporary address, which lives
 * while the file is in the gallery and the component is on the page.
 */
export function usePhotoUrls(photos: () => PromoPhoto[]) {
    const temporaryUrls = new Map<File, string>();

    function temporaryUrl(file: File): string {
        const url = temporaryUrls.get(file) ?? URL.createObjectURL(file);
        temporaryUrls.set(file, url);

        return url;
    }

    function releaseExcept(used: Set<File>): void {
        temporaryUrls.forEach((url, file) => {
            if (!used.has(file)) {
                URL.revokeObjectURL(url);
                temporaryUrls.delete(file);
            }
        });
    }

    // The images are already replaced on the page when the addresses of the previous ones stop working.
    watch(photos, (current) => releaseExcept(new Set(current.flatMap((photo) => ('file' in photo ? [photo.file] : [])))), { flush: 'post' });
    tryOnScopeDispose(() => releaseExcept(new Set()));

    return computed(() => photos().map((photo) => ('file' in photo ? temporaryUrl(photo.file) : photoPathUrl(photo.path))));
}
