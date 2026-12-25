<script setup lang="ts">
import CategoriesMenu from '@/components/CategoriesMenu.vue';
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import MobileMenu from '@/components/MobileMenu.vue';
import NavBar from '@/components/NavBar.vue';
import AddressContactBlock from '@/components/Promo/AddressContactBlock.vue';
import CategorySelector from '@/components/Promo/CategorySelector.vue';
import CityFilterSelector from '@/components/Promo/CityFilterSelector.vue';
import ConditionsExampleModal from '@/components/Promo/ConditionsExampleModal.vue';
import DiscountInputBlock from '@/components/Promo/DiscountInputBlock.vue';
import FreeDeliveryBlock from '@/components/Promo/FreeDeliveryBlock.vue';
import GeographySelector from '@/components/Promo/GeographySelector.vue';
import PhotoUploadBlock from '@/components/Promo/PhotoUploadBlock.vue';
import PremiumOptions from '@/components/Promo/PremiumOptions.vue';
import PricingSummary from '@/components/Promo/PricingSummary.vue';
import PromoDescriptionBlock from '@/components/Promo/PromoDescriptionBlock.vue';
import PromoTitleInput from '@/components/Promo/PromoTitleInput.vue';
import PromoTypeSelector from '@/components/Promo/PromoTypeSelector.vue';
import ScheduleBlock from '@/components/Promo/ScheduleBlock.vue';
import SideNavigation from '@/components/Promo/SideNavigation.vue';
import SimpleActionButtonBlock from '@/components/Promo/SimpleActionButtonBlock.vue';
import SocialLinksBlock from '@/components/Promo/SocialLinksBlock.vue';
import ToggleSwitch from '@/components/Promo/ToggleSwitch.vue';
import TwoColumnFormBlock from '@/components/Promo/TwoColumnFormBlock.vue';
import YouTubeBlock from '@/components/Promo/YouTubeBlock.vue';
import Input from '@/components/primitives/Input.vue';
import PrimaryButton from '@/components/primitives/buttons/PrimaryButton.vue';
import ChevronRightIcon from '@/components/primitives/icons/ChevronRightIcon.vue';
import CloseIcon from '@/components/primitives/icons/CloseIcon.vue';
import EyeIcon from '@/components/primitives/icons/EyeIcon.vue';
import FileIcon from '@/components/primitives/icons/FileIcon.vue';
import { usePlacementQuote } from '@/composables/usePlacementQuote';
import { usePromoTypeFields } from '@/composables/usePromoTypeFields';
import { useSubmissionKey } from '@/composables/useSubmissionKey';
import { galleryChanges } from '@/lib/promoGallery';
import { notify } from '@/services/notifications';
import type {
    CategoryModel,
    CityModel,
    ContactModel,
    DiscountFilterModel,
    MenuData,
    PromoActionButtonModel,
    PromoTypeModel,
    ScheduleModel,
    SocialNetworkModel,
    WeekdayModel,
} from '@/types';
import type { AddressData } from '@/types/address/AddressData';
import { MoneyValueObject } from '@/types/MoneyValueObject';
import type { PromoPhoto, StoredPromoPhoto } from '@/types/promo/PromoPhoto';
import { useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import '../../../css/internal/output.css';

interface PromoFormPayload {
    id: number;
    /** Null when the stored type is unknown and has to be chosen again. */
    promo_type_id: number | null;
    discount: { amount: number | null; currency: string } | null;
    cashback: { amount: number | null; currency: string } | null;
    category_ids: string[];
    city_ids: number[];
    title: string;
    description: string;
    conditions: string | null;
    minimum_order_amount: number | null;
    promo_code: string | null;
    simple_action_button_id?: number | null;
    free_delivery: boolean;
    free_delivery_from: number | null;
    duration_days: number;
    placement_is_fixed: boolean;
    placement_hint: string | null;
    show_in_banner: boolean;
    addresses: AddressData[];
    schedule: ScheduleModel;
    filter_city: string;
    youtube_url: string | null;
    social_links: Record<string, string[]>;
    gallery: StoredPromoPhoto[];
    free_delivery_from_value?: number | null;
    is_draft: boolean;
    use_bonus_balance: boolean;
}

const props = defineProps<{
    contact: ContactModel;
    categories: CategoryModel[];
    cities: CityModel[];
    promoTypes: PromoTypeModel[];
    simpleActionButtons: PromoActionButtonModel[];
    discountFilters: DiscountFilterModel[];
    defaultDescription: string;
    weekdays: WeekdayModel[];
    socialNetworks: SocialNetworkModel[];
    navbarMenu: MenuData[];
    sidebarMenu: MenuData[];
    promo: PromoFormPayload;
}>();

/** The props change after a validation error, the photos of the form do not. */
const openedGallery = [...props.promo.gallery];

const form = useForm({
    promo_type_id: props.promo.promo_type_id,
    discount: props.promo.discount ?? { amount: null as number | null, currency: '%' },
    cashback: props.promo.cashback ?? { amount: null as number | null, currency: '%' },
    category_ids: props.promo.category_ids ?? [],
    title: props.promo.title ?? '',
    description: props.promo.description ?? props.defaultDescription,
    conditions: props.promo.conditions ?? null,
    minimum_order_amount: props.promo.minimum_order_amount ?? null,
    promo_code: props.promo.promo_code ?? '',
    simple_action_button_id: props.promo.simple_action_button_id ?? null,
    free_delivery: props.promo.free_delivery ?? false,
    free_delivery_from: props.promo.free_delivery_from ?? null,
    duration_days: props.promo.duration_days ?? 1,
    show_in_banner: props.promo.show_in_banner ?? false,
    use_bonus_balance: props.promo.use_bonus_balance ?? false,
    addresses: props.promo.addresses ?? [],
    schedule: props.promo.schedule ?? {
        enabled: false,
        days: [],
        timeRange: { enabled: false, start: '00:00', end: '23:59' },
    },
    filter_city: props.promo.filter_city ?? '',
    city_ids: props.promo.city_ids ?? [],
    youtube_url: props.promo.youtube_url ?? '',
    social_links: props.promo.social_links ?? {},
    photos: [...openedGallery] as PromoPhoto[],
    agree_to_terms: true,
    is_draft: props.promo.is_draft ?? false,
});

/** The promo can be published while its form is open. Then its placement is fixed, and the form must not send another one. */
watch(
    () => props.promo.placement_is_fixed,
    (isFixed) => {
        if (isFixed) {
            form.duration_days = props.promo.duration_days;
            form.show_in_banner = props.promo.show_in_banner;
        }
    },
);

const { hasField } = usePromoTypeFields(
    () => props.promoTypes,
    () => form.promo_type_id,
);

const {
    price,
    error: priceError,
    refusal: priceRefusal,
    isLoading: isPriceLoading,
    canBeOrdered,
    refresh: refreshPrice,
} = usePlacementQuote(route('promos.edit.placement-quote', props.promo.id), () => ({
    duration_days: form.duration_days,
    show_in_banner: form.show_in_banner,
    use_bonus_balance: form.use_bonus_balance,
}));

const { keyFor, forgetKey } = useSubmissionKey();

const discountMoney = computed({
    get: () => new MoneyValueObject(form.discount?.amount ?? null, form.discount?.currency ?? '%'),
    set: (value: MoneyValueObject) => {
        form.discount = { amount: value.amount, currency: value.currency };
    },
});

const cashbackMoney = computed({
    get: () => new MoneyValueObject(form.cashback?.amount ?? null, form.cashback?.currency ?? '%'),
    set: (value: MoneyValueObject) => {
        form.cashback = { amount: value.amount, currency: value.currency };
    },
});

const conditionsModalOpen = ref(false);

function handlePreview() {}

function submit(isDraft: boolean, success: string): void {
    form.transform(({ photos, ...data }) => {
        const content = { ...data, gallery: galleryChanges(openedGallery, photos), is_draft: isDraft };

        return {
            ...content,
            // Files cannot be sent with a PUT request on every server, so the method is spoofed.
            _method: 'put',
            expected_money: price.value?.expected_money,
            expected_bonuses: price.value?.expected_bonuses,
            submission_key: keyFor(content),
        };
    }).post(route('promos.update', props.promo.id), {
        preserveScroll: false,
        onSuccess: () => {
            forgetKey();
            notify.success(success);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        onError: (errors) => {
            refreshPrice(errors.placement ?? errors.balance);
            notify.error(Object.values(errors)[0] ?? 'Не удалось сохранить акцию');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        },
        onNetworkError: () => {
            notify.error('Нет ответа от сервера. Отправьте форму ещё раз, не меняя её: если заявка уже принята, вторая не появится.');
        },
    });
}

function handleSaveDraft() {
    submit(true, 'Черновик обновлён');
}

function handleUpdate() {
    submit(false, 'Акция обновлена');
}
</script>

<template>
    <Header />
    <section id="section-1" class="body h-full max-w-full overflow-hidden pb-9">
        <MobileMenu />

        <div class="mx-auto max-w-6xl 2xl:w-full 2xl:px-4">
            <NavBar :menu-items="navbarMenu" />
            <CategoriesMenu :categories="categories" />
            <div class="fixed top-0 left-0 z-50 hidden h-screen w-full overflow-auto bg-white" id="modal_sub">
                <div class="relative m-auto flex h-full w-full flex-col p-6">
                    <CloseIcon id="modal-closeSub" custom-class="w-5 h-5 text-gray-500 font-extrabold absolute right-5 top-5" />
                    <div class="rounded-lg bg-white px-4 py-8">
                        <ul class="mb-6 list-none" id="list_subMenu"></ul>
                    </div>
                </div>
            </div>
            <div class="h-px w-full bg-white opacity-10"></div>
            <div class="filter_block mb-6 hidden h-12 items-center justify-between lg:h-full">
                <h3 class="text_filter text-2xl font-bold text-white">Фильтровать</h3>
                <CityFilterSelector :cities="props.cities" v-model="form.filter_city" />
                <div class="gapper filter_inp relative flex items-center gap-6 lg:flex-col">
                    <label for="shop" class="text-base text-white">Скидки</label>
                    <div class="selected_block relative inline-block h-12">
                        <div
                            id="custom_select"
                            class="custom_select focus:shadow-outline flex h-12 w-52 appearance-none items-center rounded-md border border-white bg-none px-4 py-2 pr-8 leading-tight text-white shadow hover:border-gray-300 focus:outline-none"
                        >
                            <div id="spaner" class="mr-2">Не менее 5%</div>
                            <img
                                src="/images/png/icons/down.png"
                                class="pointer-events-none absolute top-2 right-0 mt-3 mr-2 h-1 w-2"
                                alt="Вверх"
                                id="icons"
                            />
                        </div>
                        <div
                            class="custom-options_1 absolute z-50 mt-1 hidden h-50 w-52 overflow-y-scroll rounded-b border border-gray-400 bg-white shadow-lg"
                        >
                            <div
                                v-for="(filter, index) in props.discountFilters"
                                :key="filter.value"
                                class="custom-option_1 cursor-pointer px-4 py-2 hover:bg-gray-200"
                                :class="{ 'bg-yellow-400': index === 0 }"
                            >
                                {{ filter.label }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="gapper filter_inp relative flex items-center gap-6 lg:flex-col">
                    <label for="sale" class="text-base text-white">Вид акции</label>
                    <div class="selected_block relative inline-block h-12">
                        <div
                            class="custom_selected focus:shadow-outline flex h-12 w-52 appearance-none items-center rounded-md border border-white bg-none px-4 py-2 pr-8 leading-tight text-white shadow hover:border-gray-300 focus:outline-none"
                        >
                            <div id="spaner1" class="mr-2">Все</div>
                            <img
                                src="/images/png/icons/down.png"
                                class="pointer-events-none absolute top-2 right-0 mt-3 mr-2 h-1 w-2"
                                alt="Вверх"
                                id="icons"
                            />
                        </div>
                        <div
                            class="custom-options_2 absolute z-50 mt-1 hidden h-50 w-52 overflow-y-scroll rounded-b border border-gray-400 bg-white shadow-lg"
                        >
                            <div class="custom-option_2 cursor-pointer bg-yellow-400 px-4 py-2 hover:bg-gray-200">Все</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="myBlocks mt-12 flex h-full w-full gap-10">
                <SideNavigation mode="mobile" :menu-items="sidebarMenu" />
                <div class="main_block w-3/4 rounded-2xl bg-blue-950 p-8 md:w-full md:p-4">
                    <h2 class="text-4xl font-bold text-white md:text-3xl">Редактирование акции</h2>
                    <PromoTypeSelector
                        :selectedPromo="form.promo_type_id"
                        :promoTypes="props.promoTypes"
                        @update:selectedPromo="form.promo_type_id = $event"
                    />
                    <p v-if="form.errors.promo_type_id" class="mt-2 text-sm text-red-300">{{ form.errors.promo_type_id }}</p>
                    <DiscountInputBlock
                        :show="hasField('discount')"
                        label="Какой % скидки или суммы в рублях вы готовы предоставить?"
                        v-model="discountMoney"
                        :error="form.errors['discount.amount'] || form.errors['discount.currency']"
                    />
                    <SimpleActionButtonBlock
                        v-if="hasField('action_button')"
                        v-model="form.simple_action_button_id"
                        :buttons="props.simpleActionButtons"
                        :error="form.errors.simple_action_button_id"
                    />
                    <DiscountInputBlock
                        :show="hasField('cashback')"
                        label="Какой % кэшбэка вы готовы предоставить?"
                        v-model="cashbackMoney"
                        :error="form.errors['cashback.amount'] || form.errors['cashback.currency']"
                    />
                    <TwoColumnFormBlock class="m-8" id="tretiy">
                        <template #description>
                            <p class="all_text text-black/50">
                                <strong class="text-base text-black">Если одним из условий является минимальная сумма заказа,</strong> то необходимо
                                указать от какой суммы именно. Если такого условия нет, то оставьте поле пустым.
                            </p>
                        </template>
                        <template #input>
                            <div class="relative">
                                <label for="minimum_order" class="text-sm font-bold">Минимальная сумма заказа</label>
                                <Input
                                    v-model="form.minimum_order_amount"
                                    type="number"
                                    name="minimum_order"
                                    placeholder="1000"
                                    min="0"
                                    step="1"
                                    class="mt-3 w-full pr-8"
                                    :error="!!form.errors.minimum_order_amount"
                                />
                                <span class="absolute right-3 bottom-2 text-black/50">₽</span>
                                <p v-if="form.errors.minimum_order_amount" class="mt-2 text-sm text-red-600">
                                    {{ form.errors.minimum_order_amount }}
                                </p>
                            </div>
                        </template>
                    </TwoColumnFormBlock>
                    <TwoColumnFormBlock :show="hasField('promo_code')" id="vtoroi">
                        <template #description>
                            <h3 class="text-base font-bold">Если для получения скидки необходимо вводить код</h3>
                            <p class="all_text text-black/50">
                                (например интернет-магазин), то вы можете указать его здесь. Если ничего вводить не нужно, то оставьте поле пустым.
                            </p>
                        </template>
                        <template #input>
                            <label for="promo_code" class="text-sm font-bold">Код для скидки</label>
                            <Input
                                v-model="form.promo_code"
                                type="text"
                                name="promo_code"
                                placeholder="NJTON564YNN565N56"
                                class="mt-3 w-full"
                                :error="!!form.errors.promo_code"
                            />
                            <p v-if="form.errors.promo_code" class="mt-2 text-sm text-red-600">{{ form.errors.promo_code }}</p>
                        </template>
                    </TwoColumnFormBlock>
                    <FreeDeliveryBlock
                        :show="hasField('free_delivery')"
                        v-model:freeDelivery="form.free_delivery"
                        v-model:freeDeliveryFrom="form.free_delivery_from"
                    />
                    <PromoTitleInput v-model="form.title" :error="form.errors.title" />
                    <PhotoUploadBlock v-model="form.photos" />
                    <YouTubeBlock v-model="form.youtube_url as string" :error="form.errors.youtube_url" />
                    <PromoDescriptionBlock
                        v-model:description="form.description"
                        v-model:conditions="form.conditions"
                        :descriptionError="form.errors.description"
                        :conditionsError="form.errors.conditions"
                        @openConditionsModal="conditionsModalOpen = true"
                    />
                    <ConditionsExampleModal :isOpen="conditionsModalOpen" @close="conditionsModalOpen = false" />
                    <SocialLinksBlock v-model="form.social_links as Record<string, string[]>" :socialNetworks="props.socialNetworks" />
                    <AddressContactBlock v-model="form.addresses" :errors="form.errors" />
                    <ScheduleBlock v-model="form.schedule as ScheduleModel" :weekdays="props.weekdays" :errors="form.errors" />
                    <GeographySelector v-model="form.city_ids as number[]" :cities="props.cities" :error="form.errors.city_ids" />
                    <div class="mt-8 flex hidden flex-col rounded-2xl bg-white p-4 max-md:flex max-md:p-4" id="">
                        <div class="flex flex-col">
                            <h2 class="font-bold">К каким категориям относится ваша акция?</h2>
                            <button class="mt-2 flex justify-between rounded-lg bg-blue-700 px-8 py-3 text-white">
                                Открыть категории
                                <ChevronRightIcon custom-class="text-white w-6" />
                            </button>
                        </div>
                    </div>
                    <CategorySelector
                        :categories="props.categories"
                        v-model:selectedCategories="form.category_ids as string[]"
                        :error="form.errors.category_ids"
                    />
                    <div class="mt-8 flex flex-row justify-between rounded-2xl bg-white p-8 max-md:flex-col max-md:p-4" id="chetyrnadsat">
                        <p class="w-96 text-black/50 max-md:mb-4 max-md:w-full">
                            <strong class="text-black">На какое количество дней будет работать акция?</strong><br />{{
                                props.promo.placement_hint ?? 'Максимум 30 дней.'
                            }}
                        </p>
                        <div class="flex flex-col gap-2">
                            <div class="flex items-center gap-4">
                                <div v-if="!props.promo.placement_is_fixed" class="relative flex w-44 items-center gap-2 max-md:w-full">
                                    <span class="text-xs opacity-80">1</span>
                                    <input v-model.number="form.duration_days" class="w-36" type="range" min="1" max="30" />
                                    <span class="text-xs opacity-80">30</span>
                                </div>
                                <Input
                                    v-model="form.duration_days"
                                    type="number"
                                    min="1"
                                    max="30"
                                    class="w-16 text-center text-lg"
                                    :disabled="props.promo.placement_is_fixed"
                                    :error="!!form.errors.duration_days"
                                />
                            </div>
                            <p v-if="form.errors.duration_days" class="text-sm text-red-600">{{ form.errors.duration_days }}</p>
                        </div>
                    </div>
                    <div class="mt-8 flex flex-row items-start justify-between rounded-2xl bg-white p-8 max-md:flex-col max-md:p-4" id="pyatnadsat">
                        <div class="max-w-md max-md:mb-4 max-md:w-full">
                            <h3 class="font-bold">Желаете чтобы акция появлялась в баннере на главной странице?</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="all_text text-base" id="notAgree">Нет</span>
                            <ToggleSwitch
                                v-model="form.show_in_banner"
                                label="Показывать в баннере на главной странице"
                                :disabled="props.promo.placement_is_fixed"
                            />
                            <span class="all_text text_opac text-base" id="agree">Да, желаю</span>
                        </div>
                    </div>
                    <p v-if="form.errors.show_in_banner" class="mt-2 text-sm text-red-300">{{ form.errors.show_in_banner }}</p>
                    <PremiumOptions />
                    <PricingSummary
                        v-model:use-bonus-balance="form.use_bonus_balance"
                        :price="price"
                        :error="priceError"
                        :refusal="priceRefusal"
                        :is-loading="isPriceLoading"
                        @retry="refreshPrice()"
                    />
                    <div class="mt-5 flex items-center gap-2">
                        <input v-model="form.agree_to_terms" type="checkbox" id="rules" />
                        <label for="rules" class="all_text text-slate-600"> С условиями пользования сервисом ознакомлен и полностью согласен </label>
                    </div>
                    <div class="mt-5 flex flex-row justify-between gap-3 max-md:flex-col">
                        <div class="flex flex-col gap-3 max-md:w-full">
                            <PrimaryButton @click="handlePreview" full-width>
                                <EyeIcon />
                                <span class="all_text text-white">Предпросмотр акции</span>
                            </PrimaryButton>
                            <PrimaryButton @click="handleSaveDraft" :disabled="form.processing" full-width>
                                <FileIcon />
                                <span class="all_text text-white">Сохранить как черновик</span>
                            </PrimaryButton>
                        </div>
                    </div>
                    <PrimaryButton @click="handleUpdate" :disabled="form.processing || !form.agree_to_terms || !canBeOrdered" large class="mt-5">
                        <span class="text-white">Сохранить изменения</span>
                    </PrimaryButton>
                </div>
                <SideNavigation mode="desktop" :menu-items="sidebarMenu" />
            </div>
        </div>
    </section>
    <Footer :contact="contact"></Footer>
</template>
