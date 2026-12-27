<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import type { ContactModel, MenuData } from '@/types';

defineProps<{ contact?: ContactModel; navbarMenu?: MenuData[] }>();
</script>

<template>
    <SettingsLayout :contact="contact" :navbar-menu="navbarMenu">
        <div class="space-y-6">
            <HeadingSmall title="Оформление" description="Настройки внешнего вида интерфейса в личном кабинете" />
            <p class="text-sm text-muted-foreground">
                Сейчас используется светлая тема. Дополнительные варианты оформления можно будет добавить позже.
            </p>
        </div>
    </SettingsLayout>
</template>
