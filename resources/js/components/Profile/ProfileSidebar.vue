<script setup lang="ts">
import ModerationButton from '@/components/Profile/ModerationButton.vue';
import ProfileMenuItem from '@/components/Profile/ProfileMenuItem.vue';
import SectionsButton from '@/components/SectionsButton.vue';
import { ProfileTab } from '@/types/enums/profile';
import { Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps<{
    activeTab: ProfileTab;
    /** Numbers of the promos by the tabs */
    counts?: Partial<Record<ProfileTab, number>>;
    canModerate: boolean;
}>();

const promoTabs = [
    { tab: ProfileTab.Active, label: 'Мои активные акции' },
    { tab: ProfileTab.Completed, label: 'Мои завершенные акции' },
    { tab: ProfileTab.Pending, label: 'Мои акции на модерации' },
    { tab: ProfileTab.Rejected, label: 'Мои отклоненные акции' },
    { tab: ProfileTab.Drafts, label: 'Черновики' },
];

/** On narrow screens the list opens by the button, on wide ones it is always there. */
const isOpen = ref(false);

const activeLabel = computed(() => {
    if (props.activeTab === ProfileTab.Moderation) {
        return 'Заявки на модерацию';
    }

    return promoTabs.find(({ tab }) => tab === props.activeTab)?.label ?? 'Личный кабинет';
});

watch(
    () => props.activeTab,
    () => (isOpen.value = false),
);
</script>

<template>
    <nav class="w-62 shrink-0 max-lg:order-first max-lg:w-full" aria-label="Разделы кабинета">
        <SectionsButton
            v-model="isOpen"
            :current="activeLabel"
            :count="props.counts?.[props.activeTab]"
            controls="profile-sections"
            class="lg:hidden"
        />
        <div id="profile-sections" class="flex flex-col gap-5 max-lg:mt-2" :class="{ 'max-lg:hidden': !isOpen }">
            <ul class="flex w-full flex-col divide-y divide-black/20 rounded-2xl bg-white py-2">
                <li class="flex flex-col">
                    <ProfileMenuItem :tab="ProfileTab.Profile" label="Личный кабинет" :is-active="props.activeTab === ProfileTab.Profile" />
                </li>
                <li class="flex flex-col">
                    <Link
                        :href="route('promos.create')"
                        class="mx-4 my-2 px-4 py-2 text-primary underline hover:rounded-lg hover:bg-secondary hover:text-white hover:no-underline"
                        >Запустить акцию</Link
                    >
                </li>
                <li v-for="{ tab, label } in promoTabs" :key="tab" class="flex flex-col">
                    <ProfileMenuItem :tab="tab" :label="label" :is-active="props.activeTab === tab" :count="props.counts?.[tab]" />
                </li>
            </ul>
            <ModerationButton
                v-if="props.canModerate"
                :is-active="props.activeTab === ProfileTab.Moderation"
                :count="props.counts?.[ProfileTab.Moderation]"
            />
        </div>
    </nav>
</template>
