import type { ProfilePromo } from '@/types/promo/ProfilePromo';
import { router } from '@inertiajs/vue3';
import { confirm } from '@inertiaui/modal-vue';

/** What people can do with a promo in the personal account. Actions that cannot be undone ask first, with the name of the promo. */
export function usePromoActions() {
    async function deletePromo(promo: ProfilePromo): Promise<void> {
        if (await isConfirmed(promo, 'Удалить акцию?', 'Удалить', 'destructive')) {
            router.delete(route('promos.destroy', promo.id), { preserveScroll: true });
        }
    }

    async function completePromo(promo: ProfilePromo): Promise<void> {
        if (await isConfirmed(promo, 'Завершить акцию раньше срока?', 'Завершить', 'destructive')) {
            router.post(route('promos.complete', promo.id));
        }
    }

    function duplicatePromo(promo: ProfilePromo): void {
        router.post(route('promos.duplicate', promo.id), {}, { preserveScroll: true });
    }

    /** The server refuses the approval when the owner has changed the promo after the moderator saw it. */
    async function approvePromo(promo: ProfilePromo): Promise<void> {
        const { revision } = promo;

        if (await isConfirmed(promo, 'Одобрить акцию?', 'Одобрить', 'default')) {
            router.post(route('moderation.promos.approve', promo.id), { revision }, { preserveScroll: true });
        }
    }

    return { deletePromo, completePromo, duplicatePromo, approvePromo };
}

function isConfirmed(promo: ProfilePromo, title: string, confirmText: string, variant: 'default' | 'destructive'): Promise<boolean> {
    return confirm({ title, description: `«${promo.name || 'Без названия'}»`, confirmText, cancelText: 'Отмена', variant });
}
