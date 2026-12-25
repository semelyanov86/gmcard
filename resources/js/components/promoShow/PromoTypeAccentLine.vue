<script setup lang="ts">
import { promoTypeColorClass } from '@/lib/promoTypes';
import { computed } from 'vue';

const props = defineProps<{
    promoTypeCode?: string | null;
    class?: string;
}>();

const bgClass = computed(() => promoTypeColorClass(props.promoTypeCode));
</script>

<template>
    <div :class="['promo-type-accent-line', bgClass, props.class || '']"></div>
</template>

<style scoped>
.promo-type-accent-line {
    width: 3px;
    opacity: 0.8;
}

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
