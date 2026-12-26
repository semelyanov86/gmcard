/** The price of a request as the server counts it, mirrors App\Data\TariffPriceData */
export interface TariffPriceModel {
    /** For the whole period, null when the plan has no price */
    total: string | null;
    /** The same without the promo code, null when there is no discount */
    full_total: string | null;
    promo_code: string | null;
    discount_percent: number | null;
    /** Kopecks. The form sends them back as the price that its user saw */
    expected_total: number | null;
}
