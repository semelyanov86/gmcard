export interface ProfilePromo {
    id: number;
    name?: string | null;
    img?: string | null;
    photos?: string[] | null;
    description?: string | null;
    type?: string | null;
    discount?: string | null;
    promoTypeId?: number | null;
    promoTypeIcon?: string | null;
    /** See App\Enums\Promo\PromoState */
    status?: 'draft' | 'moderation' | 'rejected' | 'scheduled' | 'active' | 'completed';
    startedAt?: string | null;
    /** End of the placement, empty until it has a start. */
    availableTill?: string | null;
    /** Version of the promo that a moderator decides about. */
    revision?: number;
    likes_count?: number;
    rejectionReason?: string | null;
    rejectionMessage?: string | null;
    /** Why the completed promo was not restarted by itself */
    restartNote?: string | null;
}
