/** Files have no enumerable properties, so JSON sees them all as equal. */
function describeFile(_key: string, value: unknown): unknown {
    return value instanceof File ? [value.name, value.size, value.lastModified] : value;
}

function createKey(): string {
    // crypto.randomUUID() exists only on HTTPS pages.
    return Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) => byte.toString(16).padStart(2, '0')).join('');
}

/**
 * Names a request of the promo form, so the server does not apply it twice. When the answer was lost, the same
 * form is sent again with the same key. Another content of the form is another request.
 */
export function useSubmissionKey() {
    let key = createKey();
    let sentContent: string | null = null;

    function keyFor(formData: object): string {
        const content = JSON.stringify(formData, describeFile);

        if (sentContent !== null && sentContent !== content) {
            key = createKey();
        }

        sentContent = content;

        return key;
    }

    /** The request is processed, the next one is new even with the same content. */
    function forgetKey(): void {
        key = createKey();
        sentContent = null;
    }

    return { keyFor, forgetKey };
}
