<script setup lang="ts">
import Input from '@/components/primitives/Input.vue';
import { computed } from 'vue';

const modelValue = defineModel<string>({ required: true });

defineProps<{
    error?: string;
}>();

const remainingChars = computed(() => 64 - (modelValue.value?.length || 0));
</script>

<template>
    <div class="mt-8 flex w-full flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <h3 class="text-base font-bold">Введите заголовок (название акции), максимум 64 символа.</h3>
        <p class="all_text text-black/50">
            Вы можете указать в заголовке имя своего бренда (пример в строке), что поможет пользователям отслеживать все ваши акции и возможно сделает
            вас более узнаваемым.
        </p>
        <div class="relative">
            <Input
                v-model="modelValue"
                type="text"
                class="mt-3 w-full pr-12"
                :error="!!error"
                placeholder="Скидки до 30% в Desigual! Зарядись энергией Desigual!"
                maxlength="64"
            />
            <span class="absolute right-3 bottom-2.5 font-bold text-blue-600">{{ remainingChars }}</span>
        </div>
        <p v-if="error" data-field-error class="mt-2 text-sm text-red-600">{{ error }}</p>
    </div>
</template>
