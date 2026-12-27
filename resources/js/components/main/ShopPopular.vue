<script setup lang="ts"></script>

<template>
    <div id="popular" class="mt-6 mb-12 flex w-full flex-col">
        <h3 class="text-[34px] font-bold text-white">Популярные акции</h3>
        <div class="flex flex-wrap justify-between">
            <div class="main_card mx-1 mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/ali.png" alt="Название магазина" />
                    <img src="/images/png/images/shape.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">AliExpress</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 5.0%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/lamoda.png" alt="Название магазина" />
                    <img src="/images/png/images/shape_1.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Lamoda RU</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 4.5%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/ebay.png" alt="Название магазина" />
                    <img src="/images/png/images/shape.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Ebay US</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 5.0%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/ulmart.png" alt="Название магазина" />
                    <img src="/images/png/images/shape.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-[262px] bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Юлмарт</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 5.0%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/tvoe.png" alt="Название магазина" />
                    <img src="/images/png/images/shape_1.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Твое</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 5.0%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/ozon.png" alt="Название магазина" />
                    <img src="/images/png/images/shape.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Ozon</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 4.5%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/booking.png" alt="Название магазина" />
                    <img src="/images/png/images/shape.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Booking</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 1.5%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="main_card mt-11 h-[327px] w-[263px] overflow-hidden rounded-3xl bg-white shadow-md max-lg:w-[232px]">
                <div class="relative flex h-[153px] items-center justify-center">
                    <img src="/images/png/images/video.png" alt="Название магазина" />
                    <img src="/images/png/images/shape.png" class="absolute top-4 right-4 h-5 w-5 cursor-pointer hover:opacity-70" alt="Лайк" />
                </div>
                <div class="h-[1px] w-full bg-black opacity-10"></div>
                <ul class="list-none px-3 py-5 text-center">
                    <li><a href="#" class="text-[15px] opacity-50">Мвидео</a></li>
                    <li><a href="#" class="text-xl font-bold">Кэшбек до 5.87%</a></li>
                    <li><a href="#" class="text-sm text-[#0081db] hover:border-b-2 hover:border-b-[#0081db]">Подробнее</a></li>
                    <li>
                        <a
                            href="#"
                            class="mt-2 flex h-[57px] w-full items-center justify-center rounded-xl bg-[#152041] pl-8 text-lg font-bold text-white hover:bg-[#20305e] focus:ring-2 focus:ring-[#20305e]"
                            >В магазин
                            <svg xmlns="http://www.w3.org/2000/svg" class="ml-10 h-5 w-5 text-white" viewBox="0 0 512 512">
                                <path
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="48"
                                    d="M184 112l144 144-144 144"
                                />
                            </svg>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</template>

<style scoped></style>
