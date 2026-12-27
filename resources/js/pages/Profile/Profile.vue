<script setup lang="ts">
import AdminMessageContent from '@/components/AdminMessageContent.vue';
import CategoriesMenu from '@/components/CategoriesMenu.vue';
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import ModalWindow from '@/components/ModalWindow.vue';
import NavBar from '@/components/NavBar.vue';
import ProfilePromos from '@/components/Profile/ProfilePromos.vue';
import ProfileSidebar from '@/components/Profile/ProfileSidebar.vue';
import FlashToaster from '@/components/system/FlashToaster.vue';
import { useInitials } from '@/composables/useInitials';
import { formatRubles, pluralize } from '@/lib/format';
import type { AppPageProps, CategoryModel, ContactModel, MenuData, ProfileModel } from '@/types';
import { ProfileTab } from '@/types/enums/profile';
import type { ProfilePromo } from '@/types/promo/ProfilePromo';
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const page = usePage<AppPageProps>();
const { getInitials } = useInitials();

const props = defineProps<{
    contact: ContactModel;
    categories?: CategoryModel[];
    navbarMenu: MenuData[];
    profile?: ProfileModel;
    cityName?: string | null;
    /** This and the next ones are absent for the seconds of a deploy when the new assets are served by the previous PHP code */
    tab?: ProfileTab;
    tabCounts?: Partial<Record<ProfileTab, number>>;
    /** Only of the open tab */
    promos?: ProfilePromo[];
}>();

const activeTab = computed(() => props.tab ?? ProfileTab.Profile);
const promos = computed(() => props.promos ?? []);
const isAdminModalOpen = ref(false);
const selectedRejectedPromo = ref<ProfilePromo | null>(null);

const currentUser = computed(() => page.props.auth.user);
const canModerate = computed(() => currentUser.value?.can?.moderatePromos ?? false);

const openAdminModal = (promo: ProfilePromo) => {
    selectedRejectedPromo.value = promo;
    isAdminModalOpen.value = true;
};

const closeAdminModal = () => {
    isAdminModalOpen.value = false;
    selectedRejectedPromo.value = null;
};

const selectedRejectionReason = computed(() => selectedRejectedPromo.value?.rejectionReason ?? null);
const selectedRejectionMessage = computed(() => selectedRejectedPromo.value?.rejectionMessage ?? null);
</script>

<template>
    <Header :menu-items="navbarMenu" />
    <FlashToaster />
    <section id="section-1" class="body h-full max-w-full overflow-visible pb-9">
        <div class="mx-auto w-[1140px] max-[1201px]:w-full max-[1201px]:px-4">
            <NavBar :menu-items="navbarMenu" />
            <CategoriesMenu :categories="categories" />
            <div class="h-line w-full bg-white opacity-10"></div>
            <div class="my-12 flex gap-6 max-lg:flex-col max-md:my-6">
                <div v-if="activeTab === ProfileTab.Profile" class="min-w-0 flex-1">
                    <div class="flex min-h-[500px] flex-col gap-5 rounded-2xl bg-white p-8 max-md:min-h-0 max-md:p-4">
                        <h1 class="text-5xl font-medium max-md:text-3xl">Личный кабинет</h1>
                        <div class="flex gap-10 border-2 p-8 max-md:flex-col max-md:gap-5 max-md:p-4">
                            <div
                                class="flex h-50 w-50 shrink-0 items-center justify-center rounded-full bg-secondary text-6xl font-bold text-white max-lg:h-28 max-lg:w-28 max-lg:text-4xl"
                                aria-hidden="true"
                            >
                                {{ getInitials(currentUser?.name) }}
                            </div>
                            <div class="flex min-w-0 flex-1 flex-col items-start gap-3">
                                <div class="flex w-full flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                                    <h2 class="min-w-0 text-3xl wrap-anywhere">{{ currentUser?.name }}</h2>
                                    <Link :href="route('profile.edit')" class="text-primary hover:underline">Редактировать</Link>
                                </div>
                                <p class="text-primary">
                                    {{ props.profile?.age ? pluralize(props.profile.age, 'год', 'года', 'лет') : 'Возраст не указан' }}
                                </p>
                                <ul>
                                    <li>
                                        Место работы: <span class="text-primary">{{ props.profile?.job || 'не указано' }}</span>
                                    </li>
                                    <li>
                                        Место проживания: <span class="text-primary">{{ props.cityName || 'не указано' }}</span>
                                    </li>
                                    <li>
                                        Страна: <span class="text-primary">{{ props.profile?.country || 'не указана' }}</span>
                                    </li>
                                </ul>
                                <p class="w-full wrap-anywhere text-primary">{{ currentUser?.email }}</p>
                                <div class="w-full border-t border-b py-2">
                                    <p class="font-semibold">Баланс</p>
                                    <p class="text-header text-3xl">{{ formatRubles(props.profile?.balance ?? 0) }}</p>
                                    <p v-if="props.profile?.reservedBalance" class="mt-1 text-sm text-gray-500">
                                        В резерве за акции на модерации: {{ formatRubles(props.profile.reservedBalance) }}
                                    </p>
                                </div>
                                <Link :href="route('promos.create')" class="rounded-lg bg-primary px-4 py-2 text-white hover:opacity-90"
                                    >Запустить акцию</Link
                                >
                            </div>
                        </div>
                    </div>
                </div>
                <ProfilePromos v-else :key="activeTab" :tab="activeTab" :promos="promos" @show-admin-message="openAdminModal" />
                <ModalWindow :is-open="isAdminModalOpen" title="Сообщение от администрации" @close="closeAdminModal">
                    <AdminMessageContent :rejection-reason="selectedRejectionReason" :rejection-message="selectedRejectionMessage" />
                    <div class="flex items-center justify-center">
                        <button
                            type="button"
                            @click="closeAdminModal"
                            class="hover:bg-blue/80 rounded-lg px-5 py-2.5 text-center text-base font-semibold text-blue-500 shadow focus:ring-4 focus:ring-black/40 focus:outline-none"
                        >
                            ОК
                        </button>
                    </div>
                </ModalWindow>
                <ProfileSidebar :active-tab="activeTab" :counts="props.tabCounts" :can-moderate="canModerate" />
            </div>
        </div>
    </section>
    <Footer :contact="contact"></Footer>
</template>
