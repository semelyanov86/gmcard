import { ref } from 'vue';

/** What the visitor has to know after a click. "blocked" means that the code is copied, but the browser did not open the site. */
export type PromoCodeResult = 'copied' | 'opened' | 'blocked' | 'failed';

/**
 * Copies the selected element. It works on pages without HTTPS and when the access to the clipboard is denied. After
 * a failure the element stays selected, so that it can be copied by hand.
 */
function copySelected(element: HTMLElement): boolean {
    const selection = window.getSelection();
    selection?.selectAllChildren(element);
    const isCopied = document.execCommand('copy');

    if (isCopied) {
        selection?.removeAllRanges();
    }

    return isCopied;
}

/** useClipboard() of VueUse reports a success after a failed copying too, so it cannot be used here. */
async function copyText(text: string, element: HTMLElement): Promise<boolean> {
    try {
        await navigator.clipboard.writeText(text);

        return true;
    } catch {
        return copySelected(element);
    }
}

/** The two actions with a promo code. The page stays open in both, a site opens in its own tab. */
export function usePromoCode() {
    const result = ref<PromoCodeResult | null>(null);

    async function copy(code: string, element: HTMLElement): Promise<void> {
        result.value = null;
        result.value = (await copyText(code, element)) ? 'copied' : 'failed';
    }

    /** Without the code the site is useless, so a failure keeps the visitor here. */
    async function copyAndOpen(code: string, element: HTMLElement, siteUrl: string): Promise<void> {
        await copy(code, element);

        if (result.value !== 'copied') {
            return;
        }

        // With "noopener" the browser would not tell whether it opened the tab.
        const tab = window.open(siteUrl, '_blank');

        if (tab) {
            tab.opener = null;
        }

        result.value = tab ? 'opened' : 'blocked';
    }

    return { result, copy, copyAndOpen };
}
