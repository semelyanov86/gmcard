import type { PromoTypeCode } from '@/types';

const COLOR_CLASSES: Record<PromoTypeCode, string> = {
    simple: 'simple_color',
    coupon: 'coupon_color',
    gift: 'gift_color',
    one_plus_one: 'plus_color',
    two_plus_one: 'plus_color',
    cashback: 'cashback_color',
    konkurs: 'konkurs_color',
};

/** The colour of a promo page by the code of the type. Types without own colour are green. */
export function promoTypeColorClass(code?: string | null): string {
    return COLOR_CLASSES[code as PromoTypeCode] ?? 'simple_color';
}
