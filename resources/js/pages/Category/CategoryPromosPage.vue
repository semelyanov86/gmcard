<script setup lang="ts">
import CategoriesMenu from '@/components/CategoriesMenu.vue';
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import NavBar from '@/components/NavBar.vue';
import FilterBlock from '@/components/main/FilterBlock.vue';
import PopularPromotions from '@/components/main/PopularPromotions.vue';
import PromosNotFound from '@/components/main/PromosNotFound.vue';
import FlashToaster from '@/components/system/FlashToaster.vue';
import type { CategoryModel, CityModel, ContactModel, DiscountFilterOptionModel, MenuData, PromoTypeModel } from '@/types';
import type { PromoFiltersModel } from '@/types/filter/PromoFiltersModel';
import type { PromoCardModel } from '@/types/promo/PromoCardModel';

const props = defineProps<{
    contact: ContactModel;
    navbarMenu: MenuData[];
    categories: CategoryModel[];
    category: { id: number; name: string };
    promos?: PromoCardModel[] | null;
    cities: CityModel[];
    discountFilterOptions: DiscountFilterOptionModel[];
    promoTypes: PromoTypeModel[];
    filters?: PromoFiltersModel;
}>();
</script>
<template>
    <div class="category-promos-page">
        <Header :menu-items="navbarMenu" />
        <FlashToaster />
        <section id="section-1" class="body h-full max-w-full overflow-hidden pb-9">
            <div class="mx-auto w-[1140px] max-[1201px]:w-full max-[1201px]:px-4">
                <NavBar :menu-items="props.navbarMenu" :submit-url="route('categories.promos', props.category.id)" :filters="props.filters" />
                <CategoriesMenu :categories="props.categories" />
                <FilterBlock
                    :cities="props.cities"
                    :discount-filter-options="props.discountFilterOptions"
                    :promo-types="props.promoTypes"
                    :filters="props.filters"
                    :submit-url="route('categories.promos', props.category.id)"
                />
                <h1 class="text-[34px] font-bold text-white max-md:text-3xl">{{ props.category.name }}</h1>

                <PopularPromotions v-if="props.promos?.length" :promos="props.promos" />
                <PromosNotFound
                    v-else
                    :filters="props.filters"
                    :reset-url="route('categories.promos', props.category.id)"
                    empty-title="В этой категории пока нет акций"
                />
            </div>
        </section>
        <Footer :contact="props.contact" />
    </div>
</template>
