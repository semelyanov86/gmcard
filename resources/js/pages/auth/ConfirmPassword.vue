<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import PasswordToggleIcon from '@/components/PasswordToggleIcon.vue';
import RequiredFieldHint from '@/components/RequiredFieldHint.vue';
import PrimaryButton from '@/components/primitives/PrimaryButton.vue';
import SiteLayout from '@/layouts/SiteLayout.vue';
import type { ContactModel, MenuData } from '@/types';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps<{ contact?: ContactModel; navbarMenu?: MenuData[] }>();

const form = useForm({
    password: '',
});

const showPassword = ref(false);

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <SiteLayout :contact="contact" :navbar-menu="navbarMenu">
        <form @submit.prevent="submit" class="mx-auto mt-8 flex w-full max-w-lg flex-col rounded-2xl bg-white p-8 max-md:mt-4 max-md:p-4">
            <h1 class="text-3xl font-bold">Подтвердите пароль</h1>
            <p class="mt-3 text-lg">Дальше настройки безопасности, поэтому введите пароль ещё раз.</p>
            <div class="relative mt-5 flex w-full flex-col">
                <label for="password" class="mb-2 text-sm font-semibold">Ваш пароль</label>
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    minlength="8"
                    placeholder="Ваш пароль"
                    name="password"
                    required
                    autofocus
                    autocomplete="current-password"
                    v-model="form.password"
                    class="w-full rounded-md border border-black/40 p-3 pr-10"
                />
                <PasswordToggleIcon :show="showPassword" @toggle="showPassword = !showPassword" />
                <RequiredFieldHint />
                <InputError :message="form.errors.password" />
            </div>
            <PrimaryButton type="submit" :loading="form.processing" :disabled="form.processing" class="mt-10"> Подтвердить пароль </PrimaryButton>
        </form>
    </SiteLayout>
</template>
