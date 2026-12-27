<script setup lang="ts">
import FilterCitySelect from '@/components/filter/FilterCitySelect.vue';
import FilterSelect from '@/components/filter/FilterSelect.vue';
import { PROMO_LIST_PROPS } from '@/composables/useNextPromos';
import type { AppPageProps, CityModel, DiscountFilterOptionModel, PromoTypeModel } from '@/types';
import type { PromoFiltersModel } from '@/types/filter/PromoFiltersModel';
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    cities: CityModel[];
    discountFilterOptions: DiscountFilterOptionModel[];
    promoTypes: PromoTypeModel[];
    filters?: PromoFiltersModel;
    submitUrl: string;
}>();

const page = usePage<AppPageProps<{ filters?: PromoFiltersModel }>>();

const city = ref<number | null>(props.filters?.city ?? null);
const minDiscount = ref<number | null>(props.filters?.min_discount ?? null);
const promoType = ref<number | null>(props.filters?.promo_type ?? null);

const discountOptions = computed(() =>
    props.discountFilterOptions.map(({ minPercent }) => ({ value: minPercent, label: `Не менее ${minPercent}%` })),
);
const typeOptions = computed(() => props.promoTypes.map(({ id, title }) => ({ value: id, label: title })));

function applyFiltersFromRefs(): void {
    const search = page.props.filters?.search?.trim();
    router.get(
        props.submitUrl,
        {
            city: city.value ?? undefined,
            min_discount: minDiscount.value ?? undefined,
            promo_type: promoType.value ?? undefined,
            search: search ? search : undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: [...PROMO_LIST_PROPS, 'filters'],
        },
    );
}

watch([city, minDiscount, promoType], applyFiltersFromRefs);

watch(
    () => props.filters,
    (f) => {
        if (!f) {
            return;
        }
        city.value = f.city ?? null;
        minDiscount.value = f.min_discount ?? null;
        promoType.value = f.promo_type ?? null;
    },
    { deep: true },
);
</script>

<template>
    <section class="relative z-31 mb-6 flex items-center justify-between gap-6 max-[1201px]:flex-col max-[1201px]:items-stretch max-[1201px]:gap-3">
        <h2 class="text-2xl font-bold text-white">Фильтровать</h2>
        <div class="flex gap-8 max-[1201px]:grid max-[1201px]:grid-cols-3 max-[1201px]:gap-4 max-md:grid-cols-1">
            <FilterCitySelect v-model="city" :cities="props.cities" />
            <FilterSelect v-model="minDiscount" label="Скидки" :options="discountOptions" all-label="Любая скидка" placeholder="Выберите скидку" />
            <FilterSelect v-model="promoType" label="Вид акции" :options="typeOptions" all-label="Все" placeholder="Все" />
        </div>
    </section>
</template>
