<script setup lang="ts">
import ModerationPromoActions from '@/components/Moderation/ModerationPromoActions.vue';
import PromoActions from '@/components/Profile/PromoActions.vue';
import PromoCard from '@/components/Profile/PromoCard.vue';
import NextPromosButton from '@/components/Promo/NextPromosButton.vue';
import { ProfileTab } from '@/types/enums/profile';
import type { ProfilePromo } from '@/types/promo/ProfilePromo';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

type PromosTab = Exclude<ProfileTab, ProfileTab.Profile>;

const props = defineProps<{
    tab: PromosTab;
    promos: ProfilePromo[];
}>();

const emit = defineEmits<{ 'show-admin-message': [promo: ProfilePromo] }>();

const TEXTS: Record<PromosTab, { title: string; empty: string; hint?: string }> = {
    [ProfileTab.Active]: { title: 'Мои активные акции', empty: 'У вас пока нет активных акций' },
    [ProfileTab.Completed]: { title: 'Мои завершенные акции', empty: 'У вас пока нет завершенных акций' },
    [ProfileTab.Pending]: {
        title: 'Мои акции на модерации',
        empty: 'Сейчас ни одна ваша акция не ждёт модерации',
        hint: 'После отправки акция появится здесь.',
    },
    [ProfileTab.Rejected]: { title: 'Мои отклоненные акции', empty: 'У вас нет отклоненных акций' },
    [ProfileTab.Drafts]: { title: 'Мои черновики', empty: 'У вас пока нет черновиков' },
    [ProfileTab.Moderation]: { title: 'Заявки на модерацию', empty: 'Нет заявок на модерацию' },
};

const texts = computed(() => TEXTS[props.tab]);
const isModeration = computed(() => props.tab === ProfileTab.Moderation);

/** Only a published promo has a public page. A moderator sees a waiting one on a page of its own. */
function pageOf(promo: ProfilePromo): string | null {
    if (isModeration.value) {
        return route('moderation.promos.show', promo.id);
    }

    return promo.status === 'active' || promo.status === 'completed' ? route('promo.show', promo.id) : null;
}
</script>

<template>
    <div class="bg-promo-container min-w-0 flex-1 rounded-2xl p-10 max-md:p-4">
        <h1 class="mb-5 text-4xl wrap-anywhere text-white max-md:text-3xl">{{ texts.title }}</h1>

        <div v-if="promos.length === 0" class="py-10 text-center text-white">
            <p class="text-xl">{{ texts.empty }}</p>
            <p v-if="texts.hint" class="mt-2 text-gray-400">{{ texts.hint }}</p>
            <Link
                v-if="!isModeration"
                :href="route('promos.create')"
                class="mt-6 inline-block rounded-lg bg-primary px-6 py-3 text-white hover:opacity-90"
            >
                Запустить акцию
            </Link>
        </div>

        <ul v-else class="grid grid-cols-[repeat(auto-fill,minmax(min(300px,100%),1fr))] gap-4">
            <PromoCard v-for="promo in promos" :key="promo.id" :promo="promo" :href="pageOf(promo)">
                <ModerationPromoActions v-if="isModeration" :promo="promo" />
                <PromoActions v-else :promo="promo" @show-admin-message="emit('show-admin-message', promo)" />
            </PromoCard>
        </ul>

        <NextPromosButton />
    </div>
</template>
