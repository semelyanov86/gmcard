<script setup lang="ts">
import CategoriesMenu from '@/components/CategoriesMenu.vue';
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import DiscountCoupons from '@/components/main/DiscountCoupons.vue';
import NavBar from '@/components/NavBar.vue';
import PromoView from '@/components/promoShow/PromoView.vue';
import type { CategoryModel, ContactModel, MenuData } from '@/types';
import { ProfileTab } from '@/types/enums/profile';
import type { PromoPage } from '@/types/promo/PromoPage';
import { Link } from '@inertiajs/vue3';

defineProps<{
    /** A moderator looks at a promo that nobody else can open yet. */
    isModeration?: boolean;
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
            <div class="mx-auto w-[1140px] max-[1201px]:w-full max-[1201px]:px-4">
                <NavBar :menu-items="navbarMenu" />

                <CategoriesMenu :categories="categories" />

                <div
                    v-if="isModeration"
                    class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-brand-yellow-light px-4 py-3 text-black"
                >
                    <p>Акция ждёт модерации, посетители её пока не видят.</p>
                    <Link :href="route('profile', { tab: ProfileTab.Moderation })" class="font-bold underline">К заявкам на модерацию</Link>
                </div>

                <PromoView :promo="promo" class="mt-12" />

                <DiscountCoupons />
            </div>
        </section>

        <Footer :contact="contact" />
    </div>
</template>
