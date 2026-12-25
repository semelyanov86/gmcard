import type { PromoPhoto, StoredPromoPhoto } from '@/types/promo/PromoPhoto';

type GalleryItem = { id: number; remove?: true } | { file: File };

/** The files of a new promo. */
export function photoFiles(photos: PromoPhoto[]): File[] {
    return photos.flatMap((photo) => ('file' in photo ? [photo.file] : []));
}

/**
 * The gallery of an edited promo in its order. Photos that were in the opened form and
 * are not there any more are listed as removed, because the server keeps the others.
 */
export function galleryChanges(opened: StoredPromoPhoto[], photos: PromoPhoto[]): GalleryItem[] {
    const items = photos.map((photo): GalleryItem => ('file' in photo ? { file: photo.file } : { id: photo.id }));
    const keptIds = new Set(photos.flatMap((photo) => ('id' in photo ? [photo.id] : [])));
    const removed = opened.filter((photo) => !keptIds.has(photo.id)).map((photo): GalleryItem => ({ id: photo.id, remove: true }));

    return [...items, ...removed];
}
