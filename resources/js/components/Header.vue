<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import LogoutLink from '@/components/LogoutLink.vue';
import MobileMenu from '@/components/MobileMenu.vue';
import CloseIcon from '@/components/primitives/icons/CloseIcon.vue';
import MenuIcon from '@/components/primitives/icons/MenuIcon.vue';
import TriangleUpIcon from '@/components/primitives/icons/TriangleUpIcon.vue';
import UserIcon from '@/components/primitives/icons/UserIcon.vue';
import { useLoginForm } from '@/composables/useLoginForm';
import type { AppPageProps, MenuData } from '@/types';
import { LoginButtonType } from '@/types/LoginButtonType';
import { Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ menuItems: MenuData[] }>();

const SERVICES = [
    { name: 'mainface', isCurrent: false },
    { name: 'gmcard', isCurrent: true },
    { name: 'gmwork', isCurrent: false },
];

const page = usePage<AppPageProps>();

const loginModalOpen = ref(false);
const clickedButton = ref<LoginButtonType | null>(null);
const servicesDropdownOpen = ref(false);
const mobileMenuOpen = ref(false);

function openLoginModal(buttonType: LoginButtonType) {
    loginModalOpen.value = true;
    clickedButton.value = buttonType;
    servicesDropdownOpen.value = false;
    mobileMenuOpen.value = false;
}

const { form: loginForm, isPasswordShown, submit: submitLogin } = useLoginForm();

function closeLoginModal() {
    loginModalOpen.value = false;
    clickedButton.value = null;
}

function toggleServicesDropdown() {
    servicesDropdownOpen.value = !servicesDropdownOpen.value;
}

function closeServicesDropdown() {
    servicesDropdownOpen.value = false;
}

function toggleMobileMenu() {
    mobileMenuOpen.value = !mobileMenuOpen.value;
    loginModalOpen.value = false;
}
</script>

<template>
    <header id="header" class="flex h-[60px] w-full items-center overflow-visible bg-brand-dark">
        <div class="relative mx-auto flex w-full max-w-[1140px] items-center justify-between overflow-visible px-4">
            <div class="relative flex items-center">
                <Link href="/">
                    <img src="/images/png/gm-logo-2.png" alt="Логотип" />
                </Link>
                <Link :href="route('main')"><h3 class="ml-3 text-xl font-bold text-white hover:border-b-2 hover:border-white">Скидки</h3></Link>
                <div class="height-60 ml-4 w-[1px] bg-brand-dark-blue"></div>
                <div class="relative ml-3 flex items-center">
                    <button
                        @click="toggleServicesDropdown"
                        class="block text-base whitespace-nowrap text-white hover:opacity-80 max-sm:text-sm"
                        type="button"
                    >
                        Все сервисы
                    </button>
                    <img
                        @click="toggleServicesDropdown"
                        src="/images/png/icons/down.png"
                        class="margin-left-10 height-5 width-8 mr-1 cursor-pointer"
                    />
                    <div v-show="servicesDropdownOpen" @click="closeServicesDropdown" class="fixed inset-0 z-40"></div>
                    <div
                        v-show="servicesDropdownOpen"
                        class="absolute top-9 -left-12 z-50 w-64 overflow-hidden rounded-xl border border-black/10 bg-white shadow-xl"
                    >
                        <ul class="p-2 text-sm text-gray-800">
                            <li
                                v-for="service in SERVICES"
                                :key="service.name"
                                class="flex w-full items-center justify-between rounded-lg px-3 py-2 font-semibold"
                                :class="service.isCurrent ? 'bg-hover text-black' : 'text-gray-500'"
                                :aria-current="service.isCurrent ? 'true' : undefined"
                            >
                                <span>{{ service.name }}</span>
                                <span
                                    class="rounded-full px-2 py-0.5 text-[11px]"
                                    :class="service.isCurrent ? 'bg-brand-yellow-dark text-black' : 'bg-gray-100 text-gray-500'"
                                >
                                    {{ service.isCurrent ? 'Вы здесь' : 'В разработке' }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="relative ml-3 flex items-center md:hidden">
                <Link v-if="page.props.auth.user" :href="route('profile')" class="rounded-lg p-2 text-gray-300" aria-label="Личный кабинет">
                    <UserIcon custom-class="h-6 w-6" />
                </Link>
                <button v-else type="button" class="rounded-lg p-2 text-gray-300" aria-label="Войти" @click="openLoginModal(LoginButtonType.Mobile)">
                    <UserIcon custom-class="h-6 w-6" />
                </button>
                <TriangleUpIcon
                    v-show="loginModalOpen && clickedButton === LoginButtonType.Mobile"
                    custom-class="absolute right-12 -bottom-4 h-4 w-4 text-white"
                />
                <button
                    @click="toggleMobileMenu"
                    type="button"
                    class="ml-1 inline-flex items-center rounded-lg p-2 text-gray-300"
                    aria-controls="mobile-menu"
                    :aria-expanded="mobileMenuOpen"
                    aria-label="Меню сайта"
                >
                    <MenuIcon custom-class="h-6 w-6" />
                </button>
            </div>
            <ul class="relative flex list-none items-center overflow-visible max-md:hidden">
                <li
                    v-if="!page.props.auth.user"
                    class="mr-3 rounded-lg bg-red-600 px-2 py-1 text-sm font-semibold whitespace-nowrap text-white max-lg:hidden"
                >
                    Размещение 0&nbsp;₽
                </li>
                <li>
                    <Link
                        :href="route('promos.create')"
                        class="block rounded-md bg-brand-yellow-dark px-3 py-2 text-black hover:text-brand-orange focus:ring-2 focus:ring-brand-yellow-dark"
                        >Запустить акцию</Link
                    >
                </li>
                <li class="height-60 ml-4 w-[1px] bg-brand-dark-blue" aria-hidden="true"></li>
                <template v-if="page.props.auth.user">
                    <li>
                        <Link :href="route('profile')" class="ml-3 block rounded-md bg-brand-dark-navy px-2 py-2">
                            <img src="/images/png/icons/reg.png" alt="Личный кабинет" />
                        </Link>
                    </li>
                    <li>
                        <LogoutLink class="ml-4 text-base text-white hover:underline" />
                    </li>
                </template>
                <template v-else>
                    <li class="relative">
                        <button type="button" class="ml-4 text-base text-white hover:underline" @click="openLoginModal(LoginButtonType.Login)">
                            Вход
                        </button>
                        <TriangleUpIcon
                            v-show="loginModalOpen && clickedButton === LoginButtonType.Login"
                            custom-class="absolute right-0 -bottom-10 h-7 w-6 text-white"
                        />
                    </li>
                    <li>
                        <Link
                            :href="route('register')"
                            class="ml-3 block rounded-md bg-brand-blue-dark px-3 py-2 text-base text-white focus:ring-1 focus:ring-brand-blue-dark"
                            >Регистрация</Link
                        >
                    </li>
                </template>
            </ul>
            <div v-show="loginModalOpen" @click="closeLoginModal" class="fixed inset-0 z-40"></div>
            <div
                v-show="loginModalOpen"
                id="userDropdown"
                class="absolute top-16 right-4 z-50 w-[350px] max-w-[calc(100%-2rem)] rounded-lg bg-white shadow-md md:top-[70px] md:right-10"
            >
                <div class="relative p-5">
                    <CloseIcon
                        @click="closeLoginModal"
                        id="closeDrop"
                        custom-class="absolute top-6 right-6 h-8 w-8 cursor-pointer text-gray-400 opacity-50 hover:opacity-100"
                    />
                    <div class="width-220 relative text-gray-900">
                        <h2 class="text-3xl font-bold text-black">Войти в GM</h2>
                        <p class="text-base font-medium">Выполните вход для доступа ко всей системе сайтов GM</p>
                    </div>
                    <form @submit.prevent="submitLogin" class="mt-3 w-full">
                        <div class="flex flex-col">
                            <label for="header-login-email" class="mb-1 text-sm text-gray-900">Email</label>
                            <input
                                id="header-login-email"
                                name="email"
                                v-model="loginForm.email"
                                class="rounded-sm border-gray-300 outline-none focus:ring-1 focus:ring-brand-blue"
                                type="email"
                                required
                                autocomplete="username"
                                placeholder="Адрес эл. почты"
                            />
                            <InputError :message="loginForm.errors.email" />
                        </div>
                        <div class="mt-2 flex flex-col">
                            <label for="header-login-password" class="mb-1 text-sm text-gray-900">Пароль</label>
                            <div class="relative">
                                <input
                                    id="header-login-password"
                                    name="password"
                                    v-model="loginForm.password"
                                    minlength="8"
                                    class="w-full rounded-sm border-gray-300 pr-24 outline-none focus:ring-1 focus:ring-brand-blue"
                                    :type="isPasswordShown ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    placeholder="Пароль"
                                />
                                <button
                                    type="button"
                                    class="absolute right-3 bottom-2 cursor-pointer font-medium text-black hover:border-b-2 hover:border-black"
                                    @click="isPasswordShown = !isPasswordShown"
                                >
                                    {{ isPasswordShown ? 'Скрыть' : 'Показать' }}
                                </button>
                            </div>
                            <InputError :message="loginForm.errors.password" />
                        </div>
                        <div class="mt-3 flex items-center justify-between">
                            <button
                                type="submit"
                                :disabled="loginForm.processing"
                                class="rounded-md bg-brand-blue-darker px-16 py-3 text-base font-bold text-white focus:bg-brand-gray-medium focus:ring-2 focus:ring-brand-gray disabled:opacity-50"
                            >
                                Войти
                            </button>
                            <a :href="route('password.request')" class="text-brand-gray hover:border-b-2 hover:border-b-brand-gray">Забыли пароль?</a>
                        </div>
                    </form>
                    <div class="my-3">
                        <div class="ml-3 flex items-center">
                            <span class="w-full text-base text-brand-gray">Войти через</span>
                            <div class="height-1 width-200 bg-brand-gray-medium opacity-50"></div>
                        </div>
                        <div class="mt-2 flex items-center gap-4">
                            <a :href="route('auth.google.redirect')">
                                <img src="/images/svg/social/google_c.svg" alt="Войти через Google" class="h-8 w-8" />
                            </a>
                            <a :href="route('auth.yandex.redirect')">
                                <img src="/images/svg/social/logo_yandex.png" alt="Войти через Яндекс" class="h-9 w-9 object-contain" />
                            </a>
                        </div>
                    </div>
                </div>
                <div class="flex w-full items-center justify-between bg-brand-light-bg px-4 py-4">
                    <span class="text-lg font-bold">Еще не в GM?</span>
                    <Link :href="route('register')" class="rounded-md bg-white px-12 py-3 text-base font-bold text-black shadow-lg hover:shadow-sm"
                        >Регистрация</Link
                    >
                </div>
            </div>
        </div>
    </header>
    <MobileMenu v-show="mobileMenuOpen" id="mobile-menu" :menu-items="menuItems" @select="mobileMenuOpen = false" />
</template>
