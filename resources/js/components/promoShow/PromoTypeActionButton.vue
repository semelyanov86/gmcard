<script setup lang="ts">
import { promoTypeColorClass } from '@/lib/promoTypes';
import { computed } from 'vue';

type Action = 'get-promo-code' | 'go-to-site';

const props = defineProps<{
    promoTypeCode?: string | null;
    customLabel?: string | null;
    id?: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    (e: 'get-promo-code', event: MouseEvent): void;
    (e: 'go-to-site', event: MouseEvent): void;
}>();

const GO_TO_SITE_CODES = ['gift', 'one_plus_one', 'two_plus_one', 'cashback', 'konkurs'];
const BLACK_TEXT_CODES = ['coupon', 'gift'];

const code = computed(() => props.promoTypeCode ?? '');
const action = computed<Action>(() => (GO_TO_SITE_CODES.includes(code.value) ? 'go-to-site' : 'get-promo-code'));
const bgClass = computed(() => promoTypeColorClass(code.value));
const textClass = computed(() => (BLACK_TEXT_CODES.includes(code.value) ? 'text-black' : 'text-white'));

const label = computed(() => {
    if (props.customLabel?.trim()) {
        return props.customLabel;
    }

    return action.value === 'get-promo-code' ? 'Получить промокод' : 'Перейти на сайт';
});

function onClick(e: MouseEvent) {
    if (props.disabled) return;

    if (action.value === 'get-promo-code') emit('get-promo-code', e);
    else emit('go-to-site', e);
}
</script>

<template>
    <button
        :id="props.id"
        :disabled="props.disabled"
        :class="['mt-5 inline-block w-full rounded-xl py-4 text-center text-lg opacity-80 hover:opacity-100', bgClass, textClass]"
        @click="onClick"
    >
        {{ label }}
    </button>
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
