<script setup lang="ts">
import ModerationButton from '@/components/Profile/ModerationButton.vue';
import ProfileMenuItem from '@/components/Profile/ProfileMenuItem.vue';
import { ProfileTab } from '@/types/enums/profile';
import { Link } from '@inertiajs/vue3';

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
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="route_block rounded-2xl bg-white py-2">
            <ul class="flex w-full flex-col">
                <ProfileMenuItem :tab="ProfileTab.Profile" label="Личный кабинет" :is-active="props.activeTab === ProfileTab.Profile" />
                <div class="h-line bg-divider w-full"></div>
                <Link
                    :href="route('promos.create')"
                    class="mx-4 my-2 px-4 py-2 text-primary underline hover:rounded-lg hover:bg-secondary hover:text-white hover:no-underline"
                    >Запустить акцию</Link
                >
                <template v-for="{ tab, label } in promoTabs" :key="tab">
                    <div class="bg-divider h-[1px] w-full"></div>
                    <ProfileMenuItem :tab="tab" :label="label" :is-active="props.activeTab === tab" :count="props.counts?.[tab]" />
                </template>
                <div class="h-line bg-divider w-full"></div>
                <p
                    class="mx-4 my-2 cursor-pointer px-4 py-2 text-primary underline hover:rounded-lg hover:bg-secondary hover:text-white hover:no-underline"
                >
                    Избранное
                </p>
            </ul>
        </div>
        <ModerationButton
            v-if="props.canModerate"
            :is-active="props.activeTab === ProfileTab.Moderation"
            :count="props.counts?.[ProfileTab.Moderation]"
        />
    </div>
</template>
