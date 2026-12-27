<script setup lang="ts">
/** The providers of App\Enums\SocialProvider, the same for a sign-in and for a registration. */
const PROVIDERS = [
    { name: 'Google', routeName: 'auth.google.redirect', icon: '/images/svg/social/google_c.svg' },
    { name: 'Яндекс', routeName: 'auth.yandex.redirect', icon: '/images/svg/social/logo_yandex.png' },
];
</script>

<template>
    <ul class="flex items-center gap-4">
        <li v-for="provider in PROVIDERS" :key="provider.name">
            <a :href="route(provider.routeName)" class="block">
                <img :src="provider.icon" :alt="`Войти через ${provider.name}`" class="h-10 w-10 object-contain" />
            </a>
        </li>
    </ul>
</template>
