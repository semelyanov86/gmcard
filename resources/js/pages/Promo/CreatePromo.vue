<script setup lang="ts">
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import MobileMenu from '@/components/MobileMenu.vue';
import NavBar from '@/components/NavBar.vue';
import PromoForm from '@/components/Promo/PromoForm.vue';
import SideNavigation from '@/components/Promo/SideNavigation.vue';
import { newPromoValues } from '@/lib/promoForm';
import { photoFiles } from '@/lib/promoGallery';
import { showFlashOnce } from '@/services/notifications';
import type { AppPageProps } from '@/types';
import type { PromoFormPageProps, PromoFormTarget, PromoFormTexts } from '@/types/promo/PromoForm';
import { usePage } from '@inertiajs/vue3';
import { nextTick, onMounted, ref } from 'vue';
import '../../../css/internal/output.css';

const props = defineProps<PromoFormPageProps & { defaultDescription: string }>();

const page = usePage<AppPageProps>();

/** The server returns to this page, so a saved promo gives way to the next, empty form. */
const formNumber = ref(1);

const target: PromoFormTarget = {
    submitUrl: route('promos.store'),
    quoteUrl: route('promos.placement-quote'),
    requestFields: (photos) => ({ photos: photoFiles(photos) }),
};

const texts: PromoFormTexts = {
    title: 'Создание новой акции, выберите тип акции',
    durationQuestion: 'На какое количество дней будет запущена акция?',
    durationHint: 'Максимум 30 дней.',
    bannerQuestion: 'Желаете чтобы ваша акция так же появлялась и в баннере на главной странице сайта?',
    consent: 'С условиями пользования сервисом и стоимостью ознакомлен и полностью согласен',
    launch: 'Запустить акцию',
    launchFailure: 'Не удалось запустить акцию',
};

/**
 * When a new release comes out before the form is sent, its answer reloads the whole page. The toasts of
 * a loaded page are ready one tick later than the page itself.
 */
onMounted(() => nextTick(() => showFlashOnce(page.props.flash)));
</script>

<template>
    <Header />
    <section id="section-1" class="body h-full max-w-full overflow-hidden pb-9">
        <MobileMenu />

        <div class="2xl:cell_padding mx-auto max-w-6xl 2xl:w-full">
            <NavBar :menu-items="navbarMenu" hide-top-bar />
            <div class="h-px w-full bg-white opacity-10"></div>
            <div class="myBlocks mt-12 flex h-full w-full gap-10">
                <SideNavigation mode="mobile" :menu-items="sidebarMenu" />
                <PromoForm
                    :key="formNumber"
                    :initial-values="newPromoValues(promoTypes, defaultDescription)"
                    :options="props"
                    :target="target"
                    :texts="texts"
                    @saved="formNumber++"
                />
                <SideNavigation mode="desktop" :menu-items="sidebarMenu" />
            </div>
        </div>
    </section>
    <Footer :contact="contact"></Footer>
</template>
