const FIELD = 'input:not([type="hidden"]):not([disabled]), select:not([disabled]), textarea:not([disabled]), [contenteditable="true"]';
const CONTROL = `${FIELD}, button:not([disabled]), a[href]`;

/**
 * Scrolls to the first visible error of a form and puts the cursor into its field. Every message about an error has the
 * data-field-error attribute and stands next to its field.
 */
export function showFirstError(form: HTMLElement): void {
    const error = [...form.querySelectorAll<HTMLElement>('[data-field-error]')].find((message) => message.offsetParent !== null);

    if (!error) {
        return;
    }

    let block = error.parentElement;

    while (block && block !== form && !block.querySelector(CONTROL)) {
        block = block.parentElement;
    }

    const control = block === form ? null : (block?.querySelector<HTMLElement>(FIELD) ?? block?.querySelector<HTMLElement>(CONTROL));
    (control ?? error).scrollIntoView({ block: 'center' });
    control?.focus({ preventScroll: true });
}
