<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PasswordToggleIcon from '@/components/PasswordToggleIcon.vue';
import SocialSignIn from '@/components/auth/SocialSignIn.vue';
import PrimaryButton from '@/components/primitives/PrimaryButton.vue';
import RequiredFieldHint from '@/components/RequiredFieldHint.vue';
import TextLink from '@/components/TextLink.vue';
import { useLoginForm } from '@/composables/useLoginForm';

defineProps<{
    status?: string;
    error?: string | null;
    canResetPassword?: boolean;
}>();

const { form: loginForm, isPasswordShown, submit: submitLogin } = useLoginForm();
</script>

<template>
    <div class="w-full">
        <div v-if="status" class="mt-6 mb-4 text-center text-sm font-medium text-green-600">
            {{ status }}
        </div>
        <div v-if="error" role="alert" class="mt-6 mb-4 rounded-md bg-red-50 p-3 text-sm font-medium text-red-700">
            {{ error }}
        </div>

        <p class="mt-5 w-full text-lg">Введите email и пароль для входа</p>
        <form @submit.prevent="submitLogin" class="flex w-full flex-col">
            <div class="relative mt-5 flex w-full flex-col">
                <label for="login-email" class="mb-2 text-sm font-semibold">Ваш адрес электронной почты</label>
                <input
                    id="login-email"
                    type="email"
                    placeholder="Ваш адрес электронной почты"
                    required
                    autofocus
                    autocomplete="username"
                    v-model="loginForm.email"
                    class="w-full rounded-md border border-black/40 p-3"
                />
                <RequiredFieldHint />
                <InputError :message="loginForm.errors.email" />
            </div>

            <div class="relative mt-5 flex w-full flex-col">
                <label for="login-password" class="mb-2 text-sm font-semibold">Ваш пароль</label>
                <input
                    id="login-password"
                    :type="isPasswordShown ? 'text' : 'password'"
                    minlength="8"
                    placeholder="Введите пароль"
                    required
                    autocomplete="current-password"
                    v-model="loginForm.password"
                    class="w-full rounded-md border border-black/40 p-3 pr-10"
                />
                <PasswordToggleIcon :show="isPasswordShown" @toggle="isPasswordShown = !isPasswordShown" />
                <RequiredFieldHint />
                <InputError :message="loginForm.errors.password" />
            </div>

            <PrimaryButton type="submit" :disabled="loginForm.processing" :loading="loginForm.processing" class="mt-10"> Войти </PrimaryButton>

            <TextLink v-if="canResetPassword" :href="route('password.request')" class="mt-5 text-center">Забыли пароль?</TextLink>
        </form>
        <div class="mt-8 flex flex-col items-center">
            <h2 class="text-lg font-bold">Войти через</h2>
            <SocialSignIn class="mt-4" />
        </div>
    </div>
</template>
