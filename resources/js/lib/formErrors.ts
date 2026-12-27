const FIELD = 'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [contenteditable="true"]';
const CONTROL = `${FIELD}, button:not([disabled]), a[href]`;

/**
 * Scrolls to the first visible error of a form and puts the cursor into its field. Every message about an error has the
 * data-field-error attribute and stands next to its field, or has the id of the field in it.
 */
export function showFirstError(form: HTMLElement): void {
    const error = [...form.querySelectorAll<HTMLElement>('[data-field-error]')].find((message) => message.offsetParent !== null);

    if (!error) {
        return;
    }

    const control = fieldOf(error, form);
    (control ?? error).scrollIntoView({ block: 'center' });
    control?.focus({ preventScroll: true });
}

function fieldOf(error: HTMLElement, form: HTMLElement): HTMLElement | null {
    if (error.dataset.fieldError) {
        return document.getElementById(error.dataset.fieldError);
    }

    let block = error.parentElement;

    while (block && block !== form && !block.querySelector(CONTROL)) {
        block = block.parentElement;
    }

    return block === form ? null : (block?.querySelector<HTMLElement>(FIELD) ?? block?.querySelector<HTMLElement>(CONTROL) ?? null);
}
