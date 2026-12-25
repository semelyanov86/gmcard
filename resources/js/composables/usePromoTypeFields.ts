import type { PromoTypeField, PromoTypeModel } from '@/types';
import { computed } from 'vue';

/** Tells which fields the form shows for the selected type of a promo. */
export function usePromoTypeFields(promoTypes: () => PromoTypeModel[], selectedId: () => number | null) {
    const fields = computed(() => promoTypes().find((type) => type.id === selectedId())?.fields ?? []);

    return { hasField: (field: PromoTypeField) => fields.value.includes(field) };
}
