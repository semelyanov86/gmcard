import type { PromoCardModel } from './PromoCardModel';

/** Mirrors App\Data\PromoListItemData, a promo in the personal account */
export interface ProfilePromo extends PromoCardModel {
    /** Beginning of the text without formatting */
    description?: string | null;
    /** See App\Enums\Promo\PromoState */
    status?: 'draft' | 'moderation' | 'rejected' | 'scheduled' | 'active' | 'completed';
    startedAt?: string | null;
    /** End of the placement, empty until it has a start. */
    availableTill?: string | null;
    /** Version of the promo that a moderator decides about. */
    revision?: number;
    rejectionReason?: string | null;
    rejectionMessage?: string | null;
    /** Why the completed promo was not restarted by itself */
    restartNote?: string | null;
}
