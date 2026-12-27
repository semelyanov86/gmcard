import type { PromoTypeField, PromoTypeModel } from '@/types';
import { MoneyValueObject } from '@/types/MoneyValueObject';
import type { EditedPromo, PromoFormValues } from '@/types/promo/PromoForm';

export function newPromoValues(promoTypes: PromoTypeModel[]): PromoFormValues {
    const defaultType = promoTypes.find((type) => type.code === 'simple') ?? promoTypes[0];

    return {
        promo_type_id: defaultType?.id ?? null,
        discount: MoneyValueObject.create().toJSON(),
        cashback: MoneyValueObject.create().toJSON(),
        category_ids: [],
        city_ids: [],
        title: '',
        description: '',
        conditions: null,
        minimum_order_amount: null,
        promo_code: '',
        simple_action_button_id: null,
        free_delivery: false,
        free_delivery_from: null,
        duration_days: 1,
        show_in_banner: false,
        use_bonus_balance: false,
        premium_options: { raise_every_hours: null, restart_for_days: null },
        addresses: [],
        schedule: { enabled: false, days: [], timeRange: { enabled: false, start: '00:00', end: '23:59' } },
        social_links: {},
        photos: [],
        agree_to_terms: false,
    };
}

export function editedPromoValues(promo: EditedPromo): PromoFormValues {
    return {
        promo_type_id: promo.promo_type_id,
        discount: promo.discount ?? MoneyValueObject.create().toJSON(),
        cashback: promo.cashback ?? MoneyValueObject.create().toJSON(),
        category_ids: promo.category_ids,
        city_ids: promo.city_ids,
        title: promo.title,
        description: promo.description,
        conditions: promo.conditions,
        minimum_order_amount: promo.minimum_order_amount,
        promo_code: promo.promo_code ?? '',
        simple_action_button_id: promo.simple_action_button_id,
        free_delivery: promo.free_delivery,
        free_delivery_from: promo.free_delivery_from,
        duration_days: promo.duration_days,
        show_in_banner: promo.show_in_banner,
        use_bonus_balance: promo.use_bonus_balance,
        premium_options: promo.premium_options ?? null,
        addresses: promo.addresses,
        schedule: promo.schedule,
        social_links: promo.social_links ?? {},
        photos: [...promo.gallery],
        // The consent is not stored, so the owner gives it again before every launch.
        agree_to_terms: false,
    };
}

/**
 * The discount or the cashback stays in the form when another type is chosen, so that the owner can return to
 * it, but it is sent only while the chosen type has it.
 */
export function withoutHiddenMoney<T extends Pick<PromoFormValues, 'discount' | 'cashback'>>(
    values: T,
    hasField: (field: PromoTypeField) => boolean,
) {
    return {
        ...values,
        discount: hasField('discount') ? values.discount : null,
        cashback: hasField('cashback') ? values.cashback : null,
    };
}

/** Whether a formatted text has any words. */
export function hasText(html: string): boolean {
    return html.replace(/<[^>]*>|&nbsp;/g, '').trim() !== '';
}

/** What the server will ask for before the launch, see App\Http\Requests\Promo\CreatePromoRequest. */
export function missingForLaunch(form: PromoFormValues, hasField: (field: PromoTypeField) => boolean): string[] {
    const requirements: [string, boolean][] = [
        ['вид акции', form.promo_type_id !== null],
        ['текст кнопки', !hasField('action_button') || form.simple_action_button_id !== null],
        ['заголовок', form.title.trim() !== ''],
        ['описание', hasText(form.description)],
        ['город', form.city_ids.length > 0],
        ['категория', form.category_ids.length > 0],
        ['согласие с условиями', form.agree_to_terms],
    ];

    return requirements.filter(([, isMet]) => !isMet).map(([name]) => name);
}

/** The first error of the listed fields or of anything inside of them, like "gallery.0.file". */
export function firstErrorOf(errors: Partial<Record<string, string>>, ...fields: string[]): string | undefined {
    const key = Object.keys(errors).find((name) => fields.some((field) => name === field || name.startsWith(`${field}.`)));

    return key === undefined ? undefined : errors[key];
}
