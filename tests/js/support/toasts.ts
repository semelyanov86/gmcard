/** The messages that the user would see, the oldest first. */
export const toasts: string[] = [];

export function useToast() {
    const show = (message: string) => toasts.push(message);

    return { success: show, error: show, info: show, warning: show };
}
