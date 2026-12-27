<script setup lang="ts">
import AddressContactBlock from '@/components/Promo/AddressContactBlock.vue';
import CategorySelector from '@/components/Promo/CategorySelector.vue';
import ConditionsExampleModal from '@/components/Promo/ConditionsExampleModal.vue';
import DiscountInputBlock from '@/components/Promo/DiscountInputBlock.vue';
import FreeDeliveryBlock from '@/components/Promo/FreeDeliveryBlock.vue';
import GeographySelector from '@/components/Promo/GeographySelector.vue';
import PhotoUploadBlock from '@/components/Promo/PhotoUploadBlock.vue';
import PremiumOptions from '@/components/Promo/PremiumOptions.vue';
import PricingSummary from '@/components/Promo/PricingSummary.vue';
import PromoDescriptionBlock from '@/components/Promo/PromoDescriptionBlock.vue';
import PromoPreview from '@/components/Promo/PromoPreview.vue';
import PromoTitleInput from '@/components/Promo/PromoTitleInput.vue';
import PromoTypeSelector from '@/components/Promo/PromoTypeSelector.vue';
import ScheduleBlock from '@/components/Promo/ScheduleBlock.vue';
import SimpleActionButtonBlock from '@/components/Promo/SimpleActionButtonBlock.vue';
import SocialLinksBlock from '@/components/Promo/SocialLinksBlock.vue';
import ToggleSwitch from '@/components/Promo/ToggleSwitch.vue';
import TwoColumnFormBlock from '@/components/Promo/TwoColumnFormBlock.vue';
import Input from '@/components/primitives/Input.vue';
import PrimaryButton from '@/components/primitives/buttons/PrimaryButton.vue';
import EyeIcon from '@/components/primitives/icons/EyeIcon.vue';
import FileIcon from '@/components/primitives/icons/FileIcon.vue';
import { usePromoForm } from '@/composables/usePromoForm';
import { showFirstError } from '@/lib/formErrors';
import { firstErrorOf, missingForLaunch } from '@/lib/promoForm';
import { toMoneyValueObject, type MoneyValueObject } from '@/types/MoneyValueObject';
import type { PromoFormOptions, PromoFormTarget, PromoFormTexts, PromoFormValues } from '@/types/promo/PromoForm';
import { computed, nextTick, ref, useTemplateRef, watch } from 'vue';

const props = defineProps<{
    /** Read once. To start again with an empty form, the page gives the component another key. */
    initialValues: PromoFormValues;
    options: PromoFormOptions;
    target: PromoFormTarget;
    texts: PromoFormTexts;
    descriptionExample?: string;
    /** The placement of an edited promo that is already paid or published, so it cannot be changed. */
    fixedPlacement?: Pick<PromoFormValues, 'duration_days' | 'show_in_banner'> | null;
}>();

const emit = defineEmits<{ saved: [] }>();

const formElement = useTemplateRef<HTMLElement>('formElement');

const {
    form,
    hasField,
    quote: { price, error, refusal, isLoading, canBeOrdered, refresh },
    preview: { promo: previewedPromo, isLoading: isPreviewLoading, open: openPreview, close: closePreview },
    saveDraft,
    launch,
} = usePromoForm({
    initialValues: props.initialValues,
    promoTypes: () => props.options.promoTypes,
    target: props.target,
    launchFailure: () => props.texts.launchFailure,
    onSaved: () => emit('saved'),
    onRefused: () => nextTick(() => formElement.value && showFirstError(formElement.value)),
});

/** The promo can be published while its form is open. Then the form must not send another placement. */
watch(
    () => props.fixedPlacement,
    (placement) => {
        if (placement) {
            Object.assign(form, placement);
        }
    },
);

const discountMoney = computed({
    get: () => toMoneyValueObject(form.discount),
    set: (value: MoneyValueObject) => {
        form.discount = value.toJSON();
    },
});

const cashbackMoney = computed({
    get: () => toMoneyValueObject(form.cashback),
    set: (value: MoneyValueObject) => {
        form.cashback = value.toJSON();
    },
});

const missing = computed(() => missingForLaunch(form, hasField));

const conditionsModalOpen = ref(false);
</script>

<template>
    <div ref="formElement" class="main_block min-w-0 flex-1 rounded-2xl bg-blue-950 p-8 max-md:p-4">
        <h1 class="text-4xl font-bold text-white max-md:text-3xl">{{ texts.title }}</h1>
        <PromoTypeSelector :selectedPromo="form.promo_type_id" :promoTypes="options.promoTypes" @update:selectedPromo="form.promo_type_id = $event" />
        <p v-if="form.errors.promo_type_id" data-field-error class="mt-2 text-sm text-red-300">{{ form.errors.promo_type_id }}</p>
        <DiscountInputBlock
            :show="hasField('discount')"
            label="Какой % скидки или суммы в рублях вы готовы предоставить?"
            v-model="discountMoney"
            :error="firstErrorOf(form.errors, 'discount')"
        />
        <SimpleActionButtonBlock
            v-if="hasField('action_button')"
            v-model="form.simple_action_button_id"
            :buttons="options.simpleActionButtons"
            :error="form.errors.simple_action_button_id"
        />
        <DiscountInputBlock
            :show="hasField('cashback')"
            label="Какой % кэшбэка вы готовы предоставить?"
            v-model="cashbackMoney"
            :error="firstErrorOf(form.errors, 'cashback')"
        />
        <TwoColumnFormBlock class="m-8 max-md:mx-0" id="minimum-order">
            <template #description>
                <p class="all_text text-black/50">
                    <strong class="text-base text-black">Если одним из условий является минимальная сумма заказа,</strong> то необходимо указать от
                    какой суммы именно. Если такого условия нет, то оставьте поле пустым.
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
                    <p v-if="form.errors.minimum_order_amount" data-field-error class="mt-2 text-sm text-red-600">
                        {{ form.errors.minimum_order_amount }}
                    </p>
                </div>
            </template>
        </TwoColumnFormBlock>
        <TwoColumnFormBlock :show="hasField('promo_code')" id="promo-code">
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
                <p v-if="form.errors.promo_code" data-field-error class="mt-2 text-sm text-red-600">{{ form.errors.promo_code }}</p>
            </template>
        </TwoColumnFormBlock>
        <FreeDeliveryBlock
            :show="hasField('free_delivery')"
            v-model:freeDelivery="form.free_delivery"
            v-model:freeDeliveryFrom="form.free_delivery_from"
            :error="form.errors.free_delivery_from"
        />
        <PromoTitleInput v-model="form.title" :error="form.errors.title" />
        <PhotoUploadBlock v-model="form.photos" :error="firstErrorOf(form.errors, 'photos', 'gallery')" />
        <PromoDescriptionBlock
            v-model:description="form.description"
            v-model:conditions="form.conditions"
            :descriptionError="form.errors.description"
            :conditionsError="form.errors.conditions"
            :example="descriptionExample"
            @openConditionsModal="conditionsModalOpen = true"
        />
        <ConditionsExampleModal :isOpen="conditionsModalOpen" @close="conditionsModalOpen = false" />
        <SocialLinksBlock v-model="form.social_links" :socialNetworks="options.socialNetworks" :error="firstErrorOf(form.errors, 'social_links')" />
        <AddressContactBlock v-model="form.addresses" :errors="form.errors" />
        <ScheduleBlock v-model="form.schedule" :weekdays="options.weekdays" :errors="form.errors" />
        <GeographySelector v-model="form.city_ids" :cities="options.cities" :error="form.errors.city_ids" />
        <CategorySelector :categories="options.categories" v-model:selectedCategories="form.category_ids" :error="form.errors.category_ids" />
        <div class="mt-8 flex flex-row justify-between rounded-2xl bg-white p-8 max-md:flex-col max-md:p-4">
            <p class="w-96 text-black/50 max-md:mb-4 max-md:w-full">
                <strong class="text-black">{{ texts.durationQuestion }}</strong><br />{{ texts.durationHint }}
            </p>
            <div class="flex flex-col gap-2">
                <div class="flex items-center gap-4">
                    <div v-if="!fixedPlacement" class="relative flex w-44 items-center gap-2 max-md:w-full">
                        <span class="shrink-0 text-xs opacity-80">1</span>
                        <input v-model.number="form.duration_days" class="w-36 min-w-0" type="range" min="1" max="30" />
                        <span class="shrink-0 text-xs opacity-80">30</span>
                    </div>
                    <Input
                        v-model="form.duration_days"
                        type="number"
                        min="1"
                        max="30"
                        class="w-16 text-center text-lg"
                        :disabled="!!fixedPlacement"
                        :error="!!form.errors.duration_days"
                    />
                </div>
                <p v-if="form.errors.duration_days" data-field-error class="text-sm text-red-600">{{ form.errors.duration_days }}</p>
            </div>
        </div>
        <div class="mt-8 flex flex-row items-start justify-between rounded-2xl bg-white p-8 max-md:flex-col max-md:p-4">
            <div class="max-w-md max-md:mb-4 max-md:w-full">
                <h3 class="font-bold">{{ texts.bannerQuestion }}</h3>
            </div>
            <div class="flex items-center gap-2">
                <span class="all_text shrink-0 text-base">Нет</span>
                <ToggleSwitch v-model="form.show_in_banner" label="Показывать в баннере на главной странице" :disabled="!!fixedPlacement" />
                <span class="all_text text_opac shrink-0 text-base">Да, желаю</span>
            </div>
        </div>
        <p v-if="form.errors.show_in_banner" data-field-error class="mt-2 text-sm text-red-300">{{ form.errors.show_in_banner }}</p>
        <PremiumOptions
            v-if="form.premium_options && options.premiumOptionsAccess"
            v-model="form.premium_options"
            :access="options.premiumOptionsAccess"
            :errors="form.errors"
        />
        <PricingSummary
            v-model:use-bonus-balance="form.use_bonus_balance"
            :price="price"
            :error="error"
            :refusal="refusal"
            :is-loading="isLoading"
            @retry="refresh()"
        />
        <div class="mt-5 flex items-center gap-2">
            <input v-model="form.agree_to_terms" type="checkbox" id="agree_to_terms" />
            <label for="agree_to_terms" class="all_text text-white">{{ texts.consent }}</label>
        </div>
        <p v-if="form.errors.agree_to_terms" data-field-error class="mt-2 text-sm text-red-300">{{ form.errors.agree_to_terms }}</p>
        <div class="mt-5 flex flex-row justify-between gap-3 max-md:flex-col">
            <div class="flex flex-col gap-3 max-md:w-full">
                <PrimaryButton @click="openPreview" :aria-busy="isPreviewLoading" full-width>
                    <EyeIcon />
                    <span class="all_text text-white">{{ isPreviewLoading ? 'Готовим предпросмотр…' : 'Предпросмотр акции' }}</span>
                </PrimaryButton>
                <PrimaryButton @click="saveDraft" :disabled="form.processing" full-width>
                    <FileIcon />
                    <span class="all_text text-white">Сохранить как черновик</span>
                </PrimaryButton>
            </div>
        </div>
        <PrimaryButton
            @click="launch"
            :disabled="form.processing || !form.agree_to_terms || !canBeOrdered"
            :aria-describedby="missing.length > 0 ? 'missing-for-launch' : undefined"
            large
            class="mt-5"
        >
            <span class="text-white">{{ texts.launch }}</span>
        </PrimaryButton>
        <p v-if="missing.length > 0" id="missing-for-launch" class="mt-3 text-white">Осталось заполнить: {{ missing.join(', ') }}.</p>
        <p v-else-if="price?.shortage" class="mt-3 text-white">На балансе не хватает {{ price.shortage }}. Акцию можно сохранить как черновик.</p>
        <PromoPreview v-if="previewedPromo" :promo="previewedPromo" :photos="form.photos" @close="closePreview" />
    </div>
</template>
