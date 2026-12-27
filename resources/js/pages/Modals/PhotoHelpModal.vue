<script setup lang="ts">
import CloseSmallIcon from '@/components/primitives/icons/CloseSmallIcon.vue';
import { Modal } from '@inertiaui/modal-vue';

const EXAMPLES = [
    'Запчасти',
    'Юридическая помощь',
    'Мебель',
    'Шугаринг',
    'Одежда',
    'SPA процедуры',
    'Сауны',
    'Ремонт компьютеров',
    'Стоматология',
    'Маникюр',
];

function imageSearchUrl(words: string): string {
    return `https://www.google.com/search?${new URLSearchParams({ tbm: 'isch', q: words })}`;
}
</script>

<template>
    <Modal :close-button="false" :part-classes="{ panel: 'border-0 bg-transparent p-0 shadow-none' }" max-width="2xl" v-slot="{ close }">
        <div class="bgSh relative rounded-lg bg-white shadow dark:bg-gray-700">
            <div class="flex items-start justify-between rounded-t border-b bg-blue-700 p-4 dark:border-gray-600">
                <h3 class="text-xl font-semibold text-white">У меня нет фото, что делать?</h3>
                <button
                    type="button"
                    class="ml-auto inline-flex h-8 w-8 items-center justify-center rounded-lg bg-transparent text-sm text-gray-200 hover:bg-gray-200 hover:text-gray-900"
                    @click="close"
                >
                    <CloseSmallIcon />
                    <span class="sr-only">Закрыть окно</span>
                </button>
            </div>
            <div class="p-3 sm:p-6">
                <div class="shadoFi space-y-6 bg-white p-3 sm:p-6">
                    <p class="all_text text-center text-base leading-relaxed font-black text-gray-500">
                        Вы можете воспользоваться сервисом «Google Картинки» и поискать изображения там. Важным параметром является то, что
                        изображение должно быть не менее 800x600 пикселей.
                    </p>
                    <p class="text-center text-lg font-black text-gray-900">Ниже мы сделали несколько примеров:</p>
                    <ul class="mx-4 flex flex-wrap justify-center gap-x-8 gap-y-3 text-center sm:mx-8">
                        <li v-for="example in EXAMPLES" :key="example">
                            <a
                                class="border-b border-dashed border-blue-700 text-blue-700 hover:border-solid"
                                :href="imageSearchUrl(example)"
                                target="_blank"
                                rel="noopener noreferrer"
                                >{{ example }}</a
                            >
                        </li>
                    </ul>
                    <p class="mx-4 text-center text-sm text-gray-700 sm:mx-12">
                        Вашего товара нет в примерах?
                        <br />
                        Ничего страшного: откройте любой пример и измените слово в запросе.
                    </p>
                    <div class="flex items-center justify-center">
                        <button
                            type="button"
                            @click="close"
                            class="rounded-lg bg-blue-700 px-5 py-2.5 text-base font-medium text-white hover:bg-blue-800 focus:ring-4 focus:ring-blue-300 focus:outline-none"
                        >
                            Понятно
                        </button>
                    </div>
                    <p class="mx-4 text-center text-sm text-gray-900 sm:mx-12">
                        <span class="font-black text-black">Остались вопросы?</span>
                        Посетите наш раздел
                        <a class="text-blue-700 hover:underline" :href="route('help')" target="_blank" rel="noopener noreferrer">«GM Справка»</a>
                        в котором можно найти полезную информацию или увидеть задачи, над которыми мы работаем сейчас.
                    </p>
                </div>
            </div>
        </div>
    </Modal>
</template>
