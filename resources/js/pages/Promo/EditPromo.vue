<script setup lang="ts">
import CategoriesMenu from '@/components/CategoriesMenu.vue';
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import NavBar from '@/components/NavBar.vue';
import PromoForm from '@/components/Promo/PromoForm.vue';
import SideNavigation from '@/components/Promo/SideNavigation.vue';
import { editedPromoValues } from '@/lib/promoForm';
import { galleryChanges } from '@/lib/promoGallery';
import type { EditedPromo, PromoFormPageProps, PromoFormTarget, PromoFormTexts } from '@/types/promo/PromoForm';
import { computed } from 'vue';
import '../../../css/internal/output.css';

const props = defineProps<PromoFormPageProps & { promo: EditedPromo }>();

/** The props change after a validation error, the opened form does not. */
const initialValues = editedPromoValues(props.promo);
const openedGallery = props.promo.gallery;

const target: PromoFormTarget = {
    submitUrl: route('promos.update', props.promo.id),
    quoteUrl: route('promos.edit.placement-quote', props.promo.id),
    previewUrl: () => route('promos.edit.preview', props.promo.id),
    // Files cannot be sent with a PUT request on every server, so the method is spoofed.
    requestFields: (photos) => ({ gallery: galleryChanges(openedGallery, photos), _method: 'put' }),
};

const fixedPlacement = computed(() =>
    props.promo.placement_is_fixed ? { duration_days: props.promo.duration_days, show_in_banner: props.promo.show_in_banner } : null,
);

const texts = computed<PromoFormTexts>(() => ({
    title: 'Редактирование акции',
    durationQuestion: 'На какое количество дней будет работать акция?',
    durationHint: props.promo.placement_hint ?? 'Максимум 30 дней.',
    bannerQuestion: 'Желаете чтобы акция появлялась в баннере на главной странице?',
    consent: 'С условиями пользования сервисом ознакомлен и полностью согласен',
    ...(props.promo.is_draft
        ? { launch: 'Запустить акцию', launchFailure: 'Не удалось запустить акцию' }
        : { launch: 'Сохранить изменения', launchFailure: 'Не удалось сохранить акцию' }),
}));
</script>

<template>
    <Header :menu-items="navbarMenu" />
    <section id="section-1" class="body h-full max-w-full overflow-hidden pb-9">
        <div class="mx-auto max-w-6xl 2xl:w-full 2xl:px-4">
            <NavBar :menu-items="navbarMenu" />
            <CategoriesMenu :categories="categories" />
            <div class="h-px w-full bg-white opacity-10"></div>
            <div class="myBlocks mt-12 flex h-full w-full gap-10">
                <SideNavigation mode="mobile" :menu-items="sidebarMenu" />
                <PromoForm :initial-values="initialValues" :options="props" :target="target" :texts="texts" :fixed-placement="fixedPlacement" />
                <SideNavigation mode="desktop" :menu-items="sidebarMenu" />
            </div>
        </div>
    </section>
    <Footer :contact="contact"></Footer>
</template>
