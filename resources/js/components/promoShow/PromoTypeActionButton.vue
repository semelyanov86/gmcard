<script setup lang="ts">
import { promoTypeColorClass } from '@/lib/promoTypes';
import { computed } from 'vue';

const props = defineProps<{
    promoTypeCode: string | null;
    customLabel: string | null;
    siteUrl: string | null;
    hasContacts: boolean;
}>();

const emit = defineEmits<{
    'get-promo-code': [event: MouseEvent];
    'show-contacts': [];
}>();

const GO_TO_SITE_CODES = ['gift', 'one_plus_one', 'two_plus_one', 'cashback', 'konkurs'];
const BLACK_TEXT_CODES = ['coupon', 'gift'];

const code = computed(() => props.promoTypeCode ?? '');
const leadsToSite = computed(() => GO_TO_SITE_CODES.includes(code.value));
const buttonClass = computed(() => [
    'mt-5 inline-block w-full rounded-xl py-4 text-center text-lg opacity-80 hover:opacity-100',
    promoTypeColorClass(code.value),
    BLACK_TEXT_CODES.includes(code.value) ? 'text-black' : 'text-white',
]);
</script>

<template>
    <button v-if="!leadsToSite" type="button" :class="buttonClass" @click="emit('get-promo-code', $event)">
        {{ customLabel?.trim() || 'Получить промокод' }}
    </button>
    <a v-else-if="siteUrl" :href="siteUrl" target="_blank" rel="noopener noreferrer" :class="buttonClass">Перейти на сайт</a>
    <button v-else-if="hasContacts" type="button" :class="buttonClass" @click="emit('show-contacts')">Контакты</button>
</template>

<style scoped>
.konkurs_color {
    background-color: #001c86;
}

.coupon_color {
    background-color: #f4d710;
}

.gift_color {
    background-color: #bbe4ff;
}

.cashback_color {
    background-color: #e55a5a;
}

.plus_color {
    background-color: rgba(0, 0, 0, 0.9);
}

.simple_color {
    background-color: #0ca563;
}
</style>
