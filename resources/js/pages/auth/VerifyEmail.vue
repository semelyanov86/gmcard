<script setup lang="ts">
import PrimaryButton from '@/components/primitives/PrimaryButton.vue';
import TextLink from '@/components/TextLink.vue';
import AuthCustomLayout from '@/layouts/auth/AuthCustomLayout.vue';
import { useForm } from '@inertiajs/vue3';

defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};
</script>

<template>
    <AuthCustomLayout>
        <div v-if="status === 'verification-link-sent'" class="mt-6 mb-4 text-center text-sm font-medium text-green-600">
            Новое письмо с подтверждением отправлено на указанный при регистрации email адрес.
        </div>

        <h1 class="mt-6 text-center text-2xl font-bold">Подтвердите почту</h1>
        <p class="mt-3 w-full text-lg">Перейдите по ссылке из письма, которое мы отправили на ваш адрес.</p>

        <form @submit.prevent="submit" class="flex w-full flex-col">
            <PrimaryButton type="submit" :disabled="form.processing" :loading="form.processing" class="mt-10">
                Отправить письмо подтверждения
            </PrimaryButton>
        </form>

        <p class="mt-10 text-center text-base">
            <TextLink :href="route('logout')" method="post" as="button" class="hover:text-yellow font-bold underline">Выйти</TextLink>
        </p>
    </AuthCustomLayout>
</template>
