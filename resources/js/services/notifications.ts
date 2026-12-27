import type { Flash } from '@/types';
import { router } from '@inertiajs/vue3';
import { useToast } from 'vue-toastification';

export type NotifyOptions = {
    title?: string;
    timeoutMs?: number;
};

export interface NotificationService {
    success(message: string, options?: NotifyOptions): void;
    error(message: string, options?: NotifyOptions): void;
    info(message: string, options?: NotifyOptions): void;
    warning(message: string, options?: NotifyOptions): void;
}

const toast = useToast();

/** A long message stays until it can be read. */
function timeToRead(message: string, atLeast: number): number {
    return Math.max(atLeast, message.length * 70);
}

export const notify: NotificationService = {
    success(message: string, options?: NotifyOptions) {
        toast.success(options?.title ? `${options.title}: ${message}` : message, {
            timeout: options?.timeoutMs ?? timeToRead(message, 3000),
        });
    },
    error(message: string, options?: NotifyOptions) {
        toast.error(options?.title ? `${options.title}: ${message}` : message, {
            timeout: options?.timeoutMs ?? timeToRead(message, 5000),
        });
    },
    info(message: string, options?: NotifyOptions) {
        toast.info(options?.title ? `${options.title}: ${message}` : message, {
            timeout: options?.timeoutMs ?? timeToRead(message, 3000),
        });
    },
    warning(message: string, options?: NotifyOptions) {
        toast.warning(options?.title ? `${options.title}: ${message}` : message, {
            timeout: options?.timeoutMs ?? timeToRead(message, 4000),
        });
    },
};

/** The history keeps the props of a page, so a shown message is removed from them. Otherwise going back would repeat it. */
export function showFlashOnce({ success, error }: Flash): void {
    if (success) {
        notify.success(success);
    }

    if (error) {
        notify.error(error);
    }

    if (success || error) {
        router.replaceProp('flash', {});
    }
}
