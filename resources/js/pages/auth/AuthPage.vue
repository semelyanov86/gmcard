<script setup lang="ts">
import AuthCustomLayout from '@/layouts/auth/AuthCustomLayout.vue';
import { AuthTab } from '@/types/enums/auth/AuthTab';
import { computed, ref } from 'vue';
import AuthTabButton from './components/AuthTabButton.vue';
import LoginTab from './components/LoginTab.vue';
import RegisterTab from './components/RegisterTab.vue';
import ResetTab from './components/ResetTab.vue';

const props = defineProps<{
    status?: string;
    error?: string | null;
    canResetPassword?: boolean;
    initialTab?: 'register' | 'login' | 'reset';
}>();

const activeTab = ref<AuthTab>(props.initialTab === 'login' ? AuthTab.Login : props.initialTab === 'reset' ? AuthTab.Reset : AuthTab.Register);

const tabs = [
    { value: AuthTab.Register, label: 'Регистрация', title: 'Регистрация в GM' },
    { value: AuthTab.Login, label: 'Войти', title: 'Вход в GM' },
    { value: AuthTab.Reset, label: 'Сброс', title: 'Восстановление пароля' },
];

const title = computed(() => tabs.find(({ value }) => value === activeTab.value)?.title);
</script>

<template>
    <AuthCustomLayout>
        <div class="mt-5 flex w-full gap-2 rounded-lg bg-gray-100 p-1">
            <AuthTabButton v-for="tab in tabs" :key="tab.value" :tab="tab" :is-active="activeTab === tab.value" @click="activeTab = tab.value" />
        </div>
        <h1 class="mt-6 text-center text-2xl font-bold">{{ title }}</h1>

        <RegisterTab v-if="activeTab === AuthTab.Register" :status="status" />
        <LoginTab v-if="activeTab === AuthTab.Login" :status="status" :error="error" :can-reset-password="canResetPassword" />
        <ResetTab v-if="activeTab === AuthTab.Reset" :status="status" />
    </AuthCustomLayout>
</template>
