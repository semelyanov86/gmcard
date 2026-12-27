<script setup lang="ts">
import type { PlacementQuoteError } from '@/composables/usePlacementQuote';
import type { PlacementPrice } from '@/types/promo/PlacementPrice';

defineProps<{
    price: PlacementPrice | null;
    error: PlacementQuoteError | null;
    refusal: string | null;
    isLoading: boolean;
}>();

defineEmits<{ retry: [] }>();

const useBonusBalance = defineModel<boolean>('useBonusBalance', { required: true });
</script>

<template>
    <div class="flex flex-row justify-between pt-8 max-md:flex-col">
        <div class="flex w-full flex-col">
            <div class="flex justify-between gap-8 max-md:flex-col" :aria-busy="isLoading">
                <div>
                    <span class="text-base text-blue-500">Ваш баланс</span>
                    <p class="price_text text-3xl text-white">{{ price?.balance ?? '—' }}</p>
                    <p v-if="price?.reserved_balance" class="mt-1 text-sm text-white/70">
                        Из них в резерве за акции на модерации: {{ price.reserved_balance }}
                    </p>
                    <p class="mt-1 text-sm text-white/70">Доступно бонусов: {{ price?.available_bonuses ?? '—' }}</p>
                    <label class="mt-2 flex items-center gap-2 text-sm text-white/80">
                        <input v-model="useBonusBalance" type="checkbox" :disabled="price?.is_fixed" />
                        <span>Использовать бонусный баланс</span>
                    </label>
                </div>
                <div class="max-w-md" aria-live="polite">
                    <span class="text-base text-blue-500">Стоимость акции составит</span>
                    <template v-if="error">
                        <p class="mt-1 text-sm text-red-300">{{ error.message }}</p>
                        <button v-if="error.canRetry" type="button" class="mt-2 cursor-pointer text-sm text-white underline" @click="$emit('retry')">
                            Рассчитать ещё раз
                        </button>
                    </template>
                    <template v-else>
                        <p class="price_text text-3xl text-white" :class="{ 'opacity-50': isLoading }">
                            <template v-if="isLoading">Считаем…</template>
                            <template v-else>{{ price?.total ?? (price?.is_fixed ? 'Без доплаты' : 'БЕСПЛАТНО') }}</template>
                        </p>
                        <div v-if="price && !isLoading" class="mt-1 flex flex-col gap-1 text-sm text-white/70">
                            <p v-if="price.expected_bonuses > 0">К оплате: {{ price.payment }}</p>
                            <p>{{ price.explanation }}</p>
                            <p v-if="price.terms">{{ price.terms }}</p>
                            <p v-if="price.shortage" data-field-error class="text-red-300">
                                Не хватает {{ price.shortage }}. Акцию можно сохранить как черновик и отправить после пополнения баланса.
                            </p>
                            <p v-else-if="price.note">{{ price.note }}</p>
                        </div>
                    </template>
                    <p v-if="refusal" data-field-error class="mt-2 text-sm text-red-300">{{ refusal }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
