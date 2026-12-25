<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

import DeleteUser from '@/components/DeleteUser.vue';
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { CityModel, ProfileModel } from '@/types';

interface Props {
    mustVerifyEmail: boolean;
    /** Absent for the seconds of a deploy when the new assets are served by the previous PHP code. Saving would clear these fields then */
    profile?: Pick<ProfileModel, 'job' | 'country' | 'city'>;
    status?: string;
    cities: CityModel[];
}

const props = defineProps<Props>();

const page = usePage();
const user = page.props.auth.user;

const form = useForm({
    name: user?.name ?? '',
    email: user?.email ?? '',
    job: props.profile?.job ?? '',
    country: props.profile?.country ?? '',
    city: props.profile?.city,
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="min-h-screen bg-background">
        <Head title="Настройки профиля" />

        <SettingsLayout>
            <div class="flex flex-col space-y-6">
                <HeadingSmall title="Данные профиля" description="Имя и адрес электронной почты" />

                <form @submit.prevent="submit" class="space-y-6">
                    <div class="grid gap-2">
                        <Label for="name">Имя</Label>
                        <Input id="name" class="mt-1 block w-full" v-model="form.name" required autocomplete="name" placeholder="Полное имя" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="email">Электронная почта</Label>
                        <Input
                            id="email"
                            type="email"
                            class="mt-1 block w-full"
                            v-model="form.email"
                            required
                            autocomplete="username"
                            placeholder="Email"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="job">Место работы</Label>
                        <Input id="job" v-model="form.job" class="mt-1 block w-full" maxlength="50" autocomplete="organization-title" />
                        <InputError class="mt-2" :message="form.errors.job" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="country">Страна</Label>
                        <Input id="country" v-model="form.country" class="mt-1 block w-full" maxlength="50" autocomplete="country-name" />
                        <InputError class="mt-2" :message="form.errors.country" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="city">Место проживания (город)</Label>
                        <select
                            id="city"
                            v-model="form.city"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs md:text-sm"
                        >
                            <option value="">Не указано</option>
                            <option v-for="c in props.cities ?? []" :key="c.id" :value="c.id">{{ c.name }}</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.city" />
                    </div>

                    <div v-if="props.mustVerifyEmail">
                        <p class="-mt-4 text-sm text-muted-foreground">
                            Адрес электронной почты не подтверждён.
                            <Link
                                :href="route('verification.send')"
                                method="post"
                                as="button"
                                class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                            >
                                Нажмите, чтобы отправить письмо с ссылкой ещё раз.
                            </Link>
                        </p>

                        <div v-if="props.status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-600">
                            Новая ссылка для подтверждения отправлена на вашу почту.
                        </div>
                    </div>

                    <div class="flex items-center gap-4">
                        <Button :disabled="form.processing || !props.profile">Сохранить</Button>

                        <Transition
                            enter-active-class="transition ease-in-out"
                            enter-from-class="opacity-0"
                            leave-active-class="transition ease-in-out"
                            leave-to-class="opacity-0"
                        >
                            <p v-show="form.recentlySuccessful" class="text-sm text-neutral-600">Сохранено.</p>
                        </Transition>
                    </div>
                </form>
            </div>

            <DeleteUser />
        </SettingsLayout>
    </div>
</template>
