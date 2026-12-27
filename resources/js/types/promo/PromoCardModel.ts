/** Mirrors App\Data\PromoCardData, a promo in the public lists */
export interface PromoCardModel {
    id: number;
    name: string;
    /** The cover on the public disk */
    img: string | null;
    type: string | null;
    promoTypeIcon: string | null;
}
