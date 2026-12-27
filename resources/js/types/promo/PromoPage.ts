import type { PromoAddressItem } from '@/types/promo/PromoAddressItem';

/** What visitors see of a promo, see App\Data\PromoShowData. */
export interface PromoPage {
    /** Null in the preview of a new promo. */
    id: number | null;
    name: string;
    description: string;
    /** The moment with its offset. Null when the end is not known. */
    availableTill: string | null;
    /** Ordered days of a promo that is not published yet. */
    placementDays: number | null;
    img: string | null;
    photos: string[];
    promoTypeIcon: string | null;
    promoTypeCode: string | null;
    simpleActionButtonTitle: string | null;
    extraConditions: string | null;
    salesOrderFrom: number | null;
    hasFreeDeliveryBadge: boolean | null;
    socialLinks: Record<string, string[]>;
    /** Where the buttons lead. Null when the owner did not enter a site. */
    siteUrl: string | null;
    addresses: PromoAddressItem[];
    /** The type of the promo has a promo code, even if the owner did not enter it. */
    offersPromoCode: boolean;
    promoCode: string | null;
    schedule: string | null;
    isCompleted: boolean;
}
