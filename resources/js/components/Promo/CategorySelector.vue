<script setup lang="ts">
import type { CategoryModel } from '@/types';
import { useMediaQuery } from '@vueuse/core';
import { computed, ref } from 'vue';

interface Props {
    categories: CategoryModel[];
    selectedCategories?: string[];
    error?: string;
}

const props = withDefaults(defineProps<Props>(), {
    selectedCategories: () => [],
    error: '',
});

const emit = defineEmits<{
    'update:selectedCategories': [value: string[]];
}>();

/** Then the levels stand side by side, and a mouse opens them without a click. */
const isWide = useMediaQuery('(min-width: 48rem)');
const hoveredPath = ref<CategoryModel[]>([]);
const localSelectedCategories = ref<string[]>([...props.selectedCategories]);

function openSubcategories(category: CategoryModel, level: number) {
    hoveredPath.value = [...hoveredPath.value.slice(0, level), category];
}

/** A finger opens them with a tap on the row. If touching a checkbox did it too, the columns would move away from the tap. */
function handlePointerEnter(event: PointerEvent, category: CategoryModel, level: number) {
    if (isWide.value && event.pointerType !== 'touch') {
        openSubcategories(category, level);
    }
}

function handlePointerLeave(event: PointerEvent) {
    if (isWide.value && event.pointerType !== 'touch') {
        hoveredPath.value = [];
    }
}

/** The row of a category with subcategories shows them, any other row works as its checkbox. */
function handleRowClick(category: CategoryModel, level: number) {
    if (category.children?.length || level === 0) {
        openSubcategories(category, level);
    } else {
        toggleCategory(category.id);
    }
}

function toggleCategory(categoryId: number) {
    const categoryIdStr = String(categoryId);
    const index = localSelectedCategories.value.indexOf(categoryIdStr);

    if (index > -1) {
        localSelectedCategories.value.splice(index, 1);
    } else {
        localSelectedCategories.value.push(categoryIdStr);
    }

    emit('update:selectedCategories', [...localSelectedCategories.value]);
}

function isCategorySelected(categoryId: number): boolean {
    return localSelectedCategories.value.includes(String(categoryId));
}

const visibleLevels = computed(() => {
    const levels: CategoryModel[][] = [props.categories];
    hoveredPath.value.forEach((cat) => {
        if (cat.children?.length) levels.push(cat.children);
    });
    return levels;
});

const selectedCategoriesNames = computed(() => {
    const findCategoryById = (cats: CategoryModel[], id: string): CategoryModel | null => {
        for (const cat of cats) {
            if (String(cat.id) === id) return cat;
            if (cat.children) {
                const found = findCategoryById(cat.children, id);
                if (found) return found;
            }
        }
        return null;
    };

    return localSelectedCategories.value
        .map((id) => findCategoryById(props.categories, id))
        .filter((cat) => cat !== null)
        .map((cat) => cat!.name);
});
</script>

<template>
    <div class="mt-8 flex flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <h3 class="font-bold">Выберите категории, к которым будет прикреплена ваша акция</h3>
        <!-- A phone shows one level at a time, wider screens show them side by side. -->
        <div class="mt-5 flex max-h-[640px] min-h-[300px] w-full border-y" @pointerleave="handlePointerLeave">
            <ul
                v-for="(levelCategories, level) in visibleLevels"
                :key="level"
                class="w-1/3 min-w-0 overflow-y-auto border-r max-md:w-full max-md:border-r-0"
                :class="{ 'max-md:hidden': level < visibleLevels.length - 1 }"
            >
                <li v-if="level > 0" class="md:hidden">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 bg-slate-100 px-4 py-3 text-left font-bold"
                        @click="hoveredPath = hoveredPath.slice(0, level - 1)"
                    >
                        <span aria-hidden="true">‹</span> {{ hoveredPath[level - 1]?.name }}
                    </button>
                </li>
                <li
                    v-for="category in levelCategories"
                    :key="category.id"
                    class="flex cursor-pointer items-center gap-3 border-b px-4 py-2 hover:bg-blue-700 hover:text-white"
                    :class="{ 'bg-blue-700 text-white': hoveredPath[level]?.id === category.id }"
                    @pointerenter="handlePointerEnter($event, category, level)"
                    @click="handleRowClick(category, level)"
                >
                    <input
                        v-if="level >= 1"
                        type="checkbox"
                        :checked="isCategorySelected(category.id)"
                        :aria-label="category.name"
                        @click.stop="toggleCategory(category.id)"
                    />
                    <!-- The click goes up to the row, so the button only gives the keyboard a way in. -->
                    <button
                        v-if="category.children?.length || level === 0"
                        type="button"
                        class="min-w-0 flex-1 cursor-pointer text-left wrap-break-word"
                        :aria-expanded="hoveredPath[level]?.id === category.id"
                    >
                        {{ category.name }}
                    </button>
                    <span v-else class="min-w-0 flex-1 wrap-break-word">{{ category.name }}</span>
                    <span v-if="category.children?.length" class="strelka" aria-hidden="true">›</span>
                </li>
            </ul>
            <div v-if="visibleLevels.length === 1" class="bg-category flex-1 max-md:hidden"></div>
        </div>
        <h3 class="mt-5 font-bold">Вы выбрали</h3>
        <ul v-if="selectedCategoriesNames.length" class="flex flex-wrap gap-3 py-3">
            <li v-for="name in selectedCategoriesNames" :key="name" class="rounded-md bg-slate-100 px-4 py-2">{{ name }}</li>
        </ul>
        <p v-else class="py-3 text-black/50">Пока ничего. Можно отметить несколько категорий.</p>
        <p v-if="error" data-field-error class="mt-2 text-sm text-red-600">{{ error }}</p>
    </div>
</template>
