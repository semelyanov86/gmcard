/** Codes of the system types, see App\Enums\PromoType. Types made in the admin panel have other codes. */
export type PromoTypeCode = 'simple' | 'coupon' | 'gift' | 'one_plus_one' | 'two_plus_one' | 'cashback' | 'konkurs';

/** Fields of the form that only some types have, see App\Enums\PromoTypeField. */
export type PromoTypeField = 'discount' | 'cashback' | 'promo_code' | 'free_delivery' | 'action_button';

export interface PromoTypeModel {
    id: number;
    code: PromoTypeCode | (string & {});
    title: string;
    description: string;
    size: 'large' | 'small';
    fields: PromoTypeField[];
    icon: string | null;
}
