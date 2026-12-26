<script setup lang="ts">
import CategoriesMenu from '@/components/CategoriesMenu.vue';
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import DiscountCoupons from '@/components/main/DiscountCoupons.vue';
import NavBar from '@/components/NavBar.vue';
import PromoView from '@/components/promoShow/PromoView.vue';
import type { CategoryModel, ContactModel, MenuData } from '@/types';
import type { PromoPage } from '@/types/promo/PromoPage';
import '../../../css/internal/output.css';

defineProps<{
    contact: ContactModel;
    navbarMenu: MenuData[];
    categories: CategoryModel[];
    promo: PromoPage;
}>();
</script>

<template>
    <div>
        <Header :menu-items="navbarMenu" />

        <section class="body h-full max-w-full pb-9">
            <div class="mx-auto w-[1140px] 2xl:w-full 2xl:px-4">
                <NavBar :menu-items="navbarMenu" />

                <CategoriesMenu :categories="categories" />

                <PromoView :promo="promo" class="mt-12" />

                <DiscountCoupons />
            </div>
        </section>

        <Footer :contact="contact" />
    </div>
</template>
