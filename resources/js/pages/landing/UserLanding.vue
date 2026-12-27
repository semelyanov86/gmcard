<script setup lang="ts">
import PopUpForm from '@/components/popup/PopUpForm.vue';
import FlashToaster from '@/components/system/FlashToaster.vue';
import AdaptiveImage from '@/components/ui/AdaptiveImage.vue';
import { ref } from 'vue';

/** The circles have the same size, but two of the pictures have an empty place around it. */
const STEPS = [
    {
        image: 'discount_images/computer',
        position: 'object-left-bottom',
        text: 'Зарегистрируйтесь в GM или войдите под вашим логином и выберите любимый магазин',
    },
    { image: 'discount_images/basket', position: 'object-right-bottom', text: 'Перейдите в магазин и совершите покупку как обычно' },
    { image: 'discount_images/pay', position: 'object-bottom', text: 'Мы получаем комиссию от магазина и переводим кэшбэк на ваш счет' },
];

const isPopUpVisible = ref(false);

function openPopUp() {
    isPopUpVisible.value = true;
}
</script>

<template>
    <main class="flex min-h-screen flex-col items-center justify-center bg-[url(/images/webp/discount_images/bg.webp)] bg-cover px-4 py-10">
        <FlashToaster />
        <div class="header flex items-center justify-center gap-2">
            <AdaptiveImage image-path="discount_images/logo" alt="Логотип" image-class="h-14 w-14" :critical="true" />
            <span class="text-lg font-bold tracking-[4px] text-white">CARD</span>
        </div>
        <section class="flex flex-col">
            <div class="mt-12 tracking-[3px] max-md:tracking-[1px]">
                <h1 class="text-center text-[40px] leading-tight font-bold text-white max-md:text-[28px]">
                    ВЕРНЁМ ВАМ ДО <span class="bg-brand-yellow-light px-4 text-black">50%</span><br />
                    ОТ СТОИМОСТИ ЛЮБЫХ ПОКУПОК!
                </h1>
                <p class="mt-5 mb-5 text-center text-[20px] font-bold text-brand-yellow-light">7 дней премиума за регистрацию в подарок</p>
            </div>
            <button
                class="mx-auto mb-10 w-full max-w-[320px] cursor-pointer rounded-[50px] bg-brand-yellow-light px-3 py-5 text-[19px] font-bold text-black"
                @click="openPopUp"
            >
                Присоединиться бесплатно
            </button>
            <transition name="fade">
                <PopUpForm v-if="isPopUpVisible" @close="isPopUpVisible = false" />
            </transition>
            <ol class="flex items-start justify-center gap-4 max-md:flex-col max-md:items-center">
                <template v-for="(step, index) in STEPS" :key="step.image">
                    <li v-if="index > 0" class="mt-10 shrink-0 max-md:my-4 max-md:rotate-90" aria-hidden="true">
                        <AdaptiveImage image-path="discount_images/arrow" alt="" />
                    </li>
                    <li class="flex w-[200px] flex-col items-center max-md:w-full max-md:max-w-[280px]">
                        <AdaptiveImage :image-path="step.image" alt="" :image-class="`h-[90px]! w-[90px] object-none ${step.position}`" />
                        <p class="mt-3 text-center text-[14px] text-white">{{ step.text }}</p>
                    </li>
                </template>
            </ol>
            <div class="mt-10">
                <p class="text-center text-[22px] font-bold text-white">
                    А также на сайте можно найти <br />
                    <span class="rounded-sm bg-brand-yellow-light px-1 text-black">бесплатные</span>&#32;купоны и промокоды <br />
                    на скидки до <span class="rounded-sm bg-brand-yellow-light px-1 text-black">100%</span>
                </p>
            </div>
        </section>
    </main>
</template>
