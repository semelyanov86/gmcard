<script setup lang="ts">
import { usePromoCode, type PromoCodeResult } from '@/composables/usePromoCode';
import { computed, onMounted, useTemplateRef } from 'vue';

const props = defineProps<{
    /** Null when the owner did not enter it, then there is nothing to copy. */
    code: string | null;
    siteUrl: string | null;
    hasContacts: boolean;
}>();

const emit = defineEmits<{ close: []; 'show-contacts': [] }>();

const MESSAGES: Record<PromoCodeResult, string> = {
    copied: 'Промокод скопирован.',
    opened: 'Промокод скопирован, сайт открыт в новой вкладке.',
    blocked: 'Промокод скопирован, но браузер не открыл сайт.',
    failed: 'Не удалось скопировать. Промокод выделен, скопируйте его вручную.',
};

const codeElement = useTemplateRef('codeElement');
const { result, copy, copyAndOpen } = usePromoCode();
/** The way to the site when the button could not open it. */
const siteLink = computed(() => (result.value === 'blocked' || result.value === 'failed' ? props.siteUrl : null));

onMounted(() => codeElement.value?.focus({ preventScroll: true }));
</script>

<template>
    <div class="rounded-3xl border bg-white p-4 shadow-2xl">
        <div class="relative h-full w-full rounded-3xl px-12 py-20 shadow-2xl">
            <button type="button" class="absolute top-4 right-4 rounded-full hover:bg-black/50" aria-label="Скрыть промокод" @click="emit('close')">
                <svg class="h-8 w-8 p-1" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect width="24" height="24" fill="white" />
                    <path d="M7 17L16.8995 7.10051" stroke="#000000" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M7 7.00001L16.8995 16.8995" stroke="#000000" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </button>
            <div class="flex flex-col items-center justify-center">
                <div class="w-12 rotate-12 rounded-lg bg-[#F4D710] p-2">
                    <img src="/images/png/sale/promo.png" class="w-full" alt="" />
                </div>
                <h4 class="mt-1 text-black/50">Ваш промокод</h4>
                <h2 ref="codeElement" tabindex="-1" class="mt-2 max-w-full text-center text-lg font-bold break-words outline-none">
                    {{ code ?? 'Уточняйте у менеджера' }}
                </h2>
                <div class="mt-4 h-px w-full bg-black/20"></div>
                <template v-if="code !== null && codeElement">
                    <template v-if="siteUrl">
                        <button type="button" class="promo-code-main-action" @click="copyAndOpen(code, codeElement, siteUrl)">
                            Скопировать и перейти на сайт
                        </button>
                        <button type="button" class="mt-4 text-black/50 hover:text-black" @click="copy(code, codeElement)">Просто скопировать</button>
                    </template>
                    <button v-else type="button" class="promo-code-main-action" @click="copy(code, codeElement)">Скопировать промокод</button>
                </template>
                <template v-else-if="code === null">
                    <a v-if="siteUrl" :href="siteUrl" target="_blank" rel="noopener noreferrer" class="promo-code-main-action">Перейти на сайт</a>
                    <button v-if="hasContacts" type="button" class="mt-4 text-black/50 hover:text-black" @click="emit('show-contacts')">
                        Контакты
                    </button>
                </template>
                <p role="status" class="text-center text-sm" :class="{ 'mt-4 rounded-xl px-3 py-2 shadow-xl': result }">
                    {{ result && MESSAGES[result] }}
                    <a v-if="siteLink" :href="siteLink" target="_blank" rel="noopener noreferrer" class="text-[#1463b9] underline">Перейти на сайт</a>
                </p>
            </div>
        </div>
    </div>
</template>

<style scoped>
.promo-code-main-action {
    margin-top: 1rem;
    width: 100%;
    border-radius: 1.5rem;
    background-color: #f4d710;
    padding: 1rem;
    text-align: center;
    font-weight: 700;
}
</style>
