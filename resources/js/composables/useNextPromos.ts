import type { AppPageProps } from '@/types';
import { router, usePage } from '@inertiajs/vue3';
import { tryOnScopeDispose } from '@vueuse/core';
import { computed, ref } from 'vue';

/** What a page asks for when its list of promos starts again */
export const PROMO_LIST_PROPS = ['promos', 'nextCursor'];

/**
 * The next portion of the list on the page. The server adds it to the shown promos and tells where the following
 * one starts.
 */
export function useNextPromos() {
    const page = usePage<AppPageProps<{ nextCursor?: string | null }>>();
    const hasNext = computed(() => Boolean(page.props.nextCursor));
    /** Any visit counts: the next portion would cancel a filter that is still loading and continue the old list. */
    const isLoading = ref(false);

    const stopListening = [
        router.on('start', ({ detail: { visit } }) => {
            if (!visit.async) {
                isLoading.value = true;
            }
        }),
        router.on('finish', ({ detail: { visit } }) => {
            if (!visit.async) {
                isLoading.value = false;
            }
        }),
    ];
    tryOnScopeDispose(() => stopListening.forEach((stop) => stop()));

    function loadNext(): void {
        if (!hasNext.value || isLoading.value) {
            return;
        }

        router.get(page.url, { cursor: page.props.nextCursor }, { only: PROMO_LIST_PROPS, preserveState: true, preserveScroll: true, replace: true });
    }

    return { hasNext, isLoading, loadNext };
}
