<script setup lang="ts">
import CategoriesMenuMobile from '@/components/CategoriesMenuMobile.vue';
import SearchIcon from '@/components/primitives/icons/SearchIcon.vue';
import TriangleUpIcon from '@/components/primitives/icons/TriangleUpIcon.vue';
import type { CategoryModel } from '@/types';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

interface Props {
    categories?: CategoryModel[];
}

const props = withDefaults(defineProps<Props>(), {
    categories: () => [],
});

const activeMainCategory = ref<CategoryModel | null>(null);
const selectedSubCategory = ref<CategoryModel | null>(null);
const searchQuery = ref('');

const filteredSubSubCategories = computed(() => {
    if (!selectedSubCategory.value?.children) return [];
    if (!searchQuery.value.trim()) return selectedSubCategory.value.children;

    const query = searchQuery.value.toLowerCase();
    return selectedSubCategory.value.children.filter((cat) => cat.name.toLowerCase().includes(query));
});

const handleMainCategoryHover = (category: CategoryModel) => {
    activeMainCategory.value = category;
    selectedSubCategory.value = category.children?.[0] || null;
    searchQuery.value = '';
};

const handleContainerLeave = () => {
    activeMainCategory.value = null;
    selectedSubCategory.value = null;
    searchQuery.value = '';
};

const handleSubCategoryHover = (category: CategoryModel) => {
    selectedSubCategory.value = category;
};

/** Same icon set as `.image-1` … `.image-12` in `resources/css/app.css`, under `public/images/svg/12icons/`. */
const subcategoryIconSlugByIndex: Record<number, string> = {
    1: 'kid',
    2: 'fash',
    3: 'electronics',
    4: 'sofa',
    5: 'cart',
    6: 'gift',
    7: 'helth',
    8: 'strong',
    9: 'car',
    10: 'edu',
    11: 'zoo',
    12: 'plane',
};

function mainCategoryVisualIndex(category: CategoryModel, fallbackIndex: number): number {
    const normalizeCategoryName = (name: string): string => name.toLowerCase().replace(/\s+/g, ' ').trim();

    const rootIconIndexByName: Record<string, number> = {
        'товары для детей': 1,
        'мода и стиль': 2,
        'электроника и бытовая техника': 3,
        'дом, ремонт и сад': 4,
        'рестораны, кафе и доставка': 5,
        'цветы и подарки': 6,
        'красота, здоровье, гигиена': 7,
        'спорт и активный образ жизни': 8,
        'авто- и мототовары': 9,
        'услуги, образование и курсы': 10,
        зоотовары: 11,
        'досуг, культура и путешествия': 12,
    };

    return rootIconIndexByName[normalizeCategoryName(category.name)] ?? category.icon_index ?? fallbackIndex;
}

function subcategoryIconSrc(category: CategoryModel): string | null {
    if (category.icon) {
        return category.icon;
    }

    const iconIndex = category.icon_index;
    if (iconIndex == null) {
        return null;
    }
    const slug = subcategoryIconSlugByIndex[iconIndex];
    if (!slug) {
        return null;
    }
    return `/images/svg/12icons/${slug}.svg`;
}
</script>

<template>
    <div class="relative w-full py-4 max-md:py-0" @mouseleave="handleContainerLeave">
        <div class="-mx-2 flex items-end justify-between px-4 max-[1201px]:px-0 max-lg:hidden">
            <Link
                v-for="(category, index) in props.categories"
                :key="category.id"
                :href="route('categories.promos', category.id)"
                :class="[
                    `mains${mainCategoryVisualIndex(category, index + 1)}`,
                    'categories-menu-main-link',
                    { 'is-active-main': activeMainCategory?.id === category.id },
                ]"
                @mouseenter="handleMainCategoryHover(category)"
            >
                <div class="relative flex w-full flex-col items-center justify-center">
                    <div :class="`image-${mainCategoryVisualIndex(category, index + 1)}`" class="h-13 w-13 rounded-lg px-4 py-3" />
                    <p
                        class="mt-2 line-clamp-3 w-full px-1 text-center text-sm font-bold break-words text-white max-[1201px]:text-xs"
                        style="
                            min-height: 5em;
                            max-height: 5em;
                            overflow: hidden;
                            display: -webkit-box;
                            -webkit-line-clamp: 3;
                            -webkit-box-orient: vertical;
                        "
                    >
                        {{ category.name }}
                    </p>
                </div>
                <TriangleUpIcon
                    :class="{ hidden: activeMainCategory?.id !== category.id }"
                    custom-class="absolute -bottom-6 h-7 w-6 text-brand-yellow"
                />
            </Link>
        </div>

        <CategoriesMenuMobile :categories="props.categories" />

        <div v-show="activeMainCategory" class="drop_list absolute z-50 mt-3 flex w-full flex-col bg-white shadow-lg">
            <div class="category-yellow-bar" />
            <div class="categories-menu-right categories-menu-right-padding flex gap-1 overflow-y-scroll bg-white">
                <ul class="categories-menu-sublist relative w-1/4 shrink-0 overflow-y-scroll bg-white py-2 pr-[16px]">
                    <li
                        v-for="subCategory in activeMainCategory?.children || []"
                        :key="subCategory.id"
                        class="my-class hover:bg-hover flex cursor-pointer items-center justify-between rounded-lg px-4 py-3 transition-colors"
                        :class="{ 'bg-hover': selectedSubCategory?.id === subCategory.id }"
                        :data-category="subCategory.name"
                        @mouseenter="handleSubCategoryHover(subCategory)"
                    >
                        <Link
                            :href="route('categories.promos', subCategory.id)"
                            class="icon-container flex min-w-0 flex-1 items-center gap-3 text-inherit no-underline"
                        >
                            <img
                                v-if="subcategoryIconSrc(subCategory)"
                                :src="subcategoryIconSrc(subCategory) ?? undefined"
                                class="category-icon shrink-0 object-contain"
                                alt=""
                            />
                            <span class="min-w-0">{{ subCategory.name }}</span>
                        </Link>
                        <span class="strelka shrink-0">›</span>
                    </li>
                </ul>

                <div class="rightSide flex-1 overflow-y-scroll px-10 py-5">
                    <div class="headerWrap mb-6 grid grid-cols-[1fr_20rem] items-center gap-4">
                        <p class="flex w-full max-w-md items-center justify-start gap-2 justify-self-center text-left text-2xl font-bold text-black">
                            <span>
                                {{ selectedSubCategory?.name || 'Выберите категорию' }}
                            </span>
                            <span class="strelka">›</span>
                        </p>
                        <div class="mb-6 w-80">
                            <div class="relative">
                                <div class="absolute inset-y-0 left-3 flex items-center">
                                    <SearchIcon custom-class="h-5 w-5 text-gray-400" />
                                </div>
                                <input
                                    v-model="searchQuery"
                                    type="text"
                                    placeholder="Найти категорию..."
                                    class="inputMenu w-full rounded-[10px] border border-brand-blue-alpha bg-brand-blue-alpha py-2 pr-4 pl-10 focus:border-blue-500 focus:outline-none"
                                />
                            </div>
                            <Link
                                :href="route('help')"
                                class="mt-2 block w-full px-4 py-2 text-center text-sm font-semibold text-brand-blue hover:underline"
                            >
                                Нет нужной категории?
                            </Link>
                        </div>
                    </div>
                    <div v-if="filteredSubSubCategories.length > 0" class="grid grid-cols-3 gap-7">
                        <div v-for="category in filteredSubSubCategories" :key="category.id" class="category-block">
                            <h3 class="mb-2 text-base font-semibold text-black">
                                <Link :href="route('categories.promos', category.id)" class="text-black hover:text-blue-600 hover:underline">
                                    {{ category.name }}
                                </Link>
                            </h3>
                            <ul v-if="category.children && category.children.length > 0" class="mt-3 flex flex-col gap-2 space-y-1">
                                <li v-for="child in category.children" :key="child.id" class="text-sm">
                                    <Link
                                        :href="route('categories.promos', child.id)"
                                        class="cursor-pointer text-brand-text hover:text-blue-600 hover:underline"
                                    >
                                        {{ child.name }}
                                    </Link>
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div v-else-if="selectedSubCategory && !selectedSubCategory.children?.length" class="py-8 text-center text-gray-500">
                        Нет подкатегорий
                    </div>
                    <div v-else-if="!selectedSubCategory" class="py-8 text-center text-gray-500">Выберите категорию из списка слева</div>
                    <div v-else class="py-8 text-center text-gray-500">Ничего не найдено</div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.category-yellow-bar {
    z-index: 1;
    height: 10px;
    width: 100%;
    background-color: var(--brand-yellow);
}

.categories-menu-right {
    z-index: 10;
    max-height: 70vh;
    overflow: hidden;
}

.categories-menu-sublist {
    z-index: 10;
    margin-top: 10px;
    max-height: calc(70vh - 10px);
    overflow-y: auto;
}

.categories-menu-main-link {
    position: relative;
    display: flex;
    flex: 0 1 95px;
    min-width: 0;
    cursor: pointer;
    flex-direction: column;
    align-items: center;
    text-decoration: none;
}

.categories-menu-right-padding {
    padding: 2px 15px;
}
</style>
