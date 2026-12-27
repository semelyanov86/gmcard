import { Fancybox } from '@fancyapps/ui';

import '@fancyapps/ui/dist/fancybox/fancybox.css';

/** Few visitors open the photos, so import this module only when they do. */
export function showPhotos(links: HTMLAnchorElement[], startIndex: number): void {
    Fancybox.fromNodes(links, {
        startIndex,
        triggerEl: links[startIndex],
        // Closing a photo would go back in the history, and Inertia would open the page anew. The form around a preview would be lost.
        Hash: false,
    });
}

export function closePhotos(): void {
    Fancybox.destroy();
}
