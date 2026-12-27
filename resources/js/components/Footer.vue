<script setup lang="ts">
import AdaptiveImage from '@/components/ui/AdaptiveImage.vue';
import type { AppPageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps<{
    contact: { email: string };
}>();

const page = usePage<AppPageProps>();

/** The policy is linked as soon as it is written in the help. */
const documents = computed(() => [
    ...(page.props.hasPrivacyPolicy ? [{ slug: 'privacy-policy', title: 'Политика защиты персональной информации' }] : []),
    { slug: 'user-agreement', title: 'Пользовательское соглашение' },
    { slug: 'community-rules', title: 'Правила сообщества' },
]);

const currentYear = new Date().getFullYear();
</script>

<template>
    <section class="footer relative z-0 bg-brand-footer">
        <footer class="relative overflow-hidden bg-brand-footer-bg">
            <div class="relative mx-auto w-full max-w-[1140px] py-9 max-[1201px]:px-4">
                <AdaptiveImage image-path="hand-footer" image-class="hand absolute -bottom-2 -left-20 z-10" alt="" />
                <div class="relative z-20 flex justify-between gap-10 lg:ml-[350px]">
                    <div>
                        <p class="text-lg font-bold text-white opacity-60">Служба поддержки GM</p>
                        <ul class="mt-4 flex flex-wrap items-center gap-x-7 gap-y-4 text-[16px]">
                            <li>
                                <a :href="`mailto:${props.contact.email}`" class="flex items-center border-b-2 border-b-white/30"
                                    ><AdaptiveImage image-path="icons/email" image-class="mr-[14px] opacity-50" alt="" />{{ props.contact.email }}</a
                                >
                            </li>
                            <li>
                                <Link :href="route('help')" class="border-b-2 border-b-white/30">Помощь</Link>
                            </li>
                        </ul>
                        <ul class="mt-11 flex flex-wrap gap-x-6 gap-y-3 text-sm">
                            <li v-for="document in documents" :key="document.slug">
                                <a
                                    :href="route('help.post', { slug: document.slug })"
                                    class="opacity-60 hover:opacity-100"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    >{{ document.title }}</a
                                >
                            </li>
                        </ul>
                    </div>
                    <ul class="block list-none max-md:hidden">
                        <li class="mb-6 text-lg font-bold text-white opacity-60">Мы работаем с</li>
                        <li class="flex gap-5">
                            <ul class="flex gap-5">
                                <li>
                                    <ul class="flex flex-col">
                                        <li><AdaptiveImage image-path="icons/visa" image-class="mt-1 mb-11 h-[14px] w-[47px]" alt="Visa" /></li>
                                        <li><AdaptiveImage image-path="icons/sberbank" image-class="mb-11" alt="Сбер Банк" /></li>
                                        <li><AdaptiveImage image-path="icons/alfa" alt="Альфа Банк" /></li>
                                    </ul>
                                </li>
                                <li class="h-full"></li>
                                <li>
                                    <ul class="flex flex-col">
                                        <li><AdaptiveImage image-path="icons/master" image-class="mb-8" alt="MasterCard" /></li>
                                        <li><AdaptiveImage image-path="icons/robbo" image-class="mb-9" alt="Robbo" /></li>
                                        <li><AdaptiveImage image-path="icons/yandex" alt="Яндекс" /></li>
                                    </ul>
                                </li>
                                <li></li>
                                <li>
                                    <ul class="flex flex-col">
                                        <li><AdaptiveImage image-path="icons/maestro" image-class="mb-10" alt="Maestro" /></li>
                                        <li><AdaptiveImage image-path="icons/webmoney" image-class="mb-9" alt="Webmoney" /></li>
                                        <li><AdaptiveImage image-path="icons/qiwi" alt="Qiwi" /></li>
                                    </ul>
                                </li>
                            </ul>
                        </li>
                        <li class="mt-11 text-end text-sm text-white opacity-60">И другие</li>
                    </ul>
                </div>
                <div class="my-8 h-[1px] w-full bg-white opacity-10"></div>
                <div class="relative z-20 flex flex-wrap items-center justify-between gap-4 px-1">
                    <div class="flex items-center gap-[16px]">
                        <AdaptiveImage image-path="gm-logo-2" alt="GM" image-class="h-[26px] w-[26px]" />
                        <span class="text-sm text-white opacity-60">GM 2014–{{ currentYear }}</span>
                    </div>
                    <ul class="flex flex-wrap items-center gap-x-10 gap-y-2 font-bold">
                        <li>
                            <Link class="text-brand-yellow-darker hover:opacity-80" :href="route('business.landing')">+ Партнерская программа</Link>
                        </li>
                        <li>
                            <Link class="text-brand-yellow-darker hover:opacity-80" :href="route('business.landing')">+ Добавить магазин</Link>
                        </li>
                    </ul>
                </div>
            </div>
        </footer>
    </section>
</template>

<style scoped>
.footer {
    color: #ffffff;
}
</style>
