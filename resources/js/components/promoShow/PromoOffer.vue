<script setup lang="ts">
import MainInfo from '@/components/promoShow/MainInfo.vue';
import PromoCodePanel from '@/components/promoShow/PromoCodePanel.vue';
import { useCountdown } from '@/composables/useCountdown';
import type { PromoPage } from '@/types/promo/PromoPage';
import { computed, nextTick, ref } from 'vue';

const props = defineProps<{ promo: PromoPage }>();

const emit = defineEmits<{ 'show-contacts': [] }>();

const { timeLeft, isOver: isTimeOver } = useCountdown(() => props.promo.availableTill);
/** An open page becomes an archive too when the time runs out. */
const isOver = computed(() => props.promo.isCompleted || isTimeOver.value);

const isCodeShown = ref(false);
let openedBy: HTMLElement | null = null;

function showCode(event: MouseEvent): void {
    openedBy = event.currentTarget as HTMLElement;
    isCodeShown.value = true;
}

function hideCode(): void {
    isCodeShown.value = false;
    void nextTick(() => openedBy?.focus());
}
</script>

<template>
    <div>
        <PromoCodePanel
            v-if="isCodeShown && !isOver"
            :code="promo.promoCode?.trim() || null"
            :site-url="promo.siteUrl"
            :has-contacts="promo.addresses.length > 0"
            @close="hideCode"
            @show-contacts="emit('show-contacts')"
        />
        <MainInfo
            v-show="!isCodeShown || isOver"
            :promo="promo"
            :time-left="timeLeft"
            :is-over="isOver"
            @get-promo-code="showCode"
            @show-contacts="emit('show-contacts')"
        />
    </div>
</template>
