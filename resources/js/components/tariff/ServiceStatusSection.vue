<script setup lang="ts">
import type { ServiceStatusBlock } from '@/types/tariff/ServiceStatusBlock';

const props = defineProps<{
    services: ServiceStatusBlock[];
}>();
</script>

<template>
    <section class="flex flex-col items-center">
        <div class="grid w-full grid-cols-2 gap-x-2 gap-y-6 px-4 sm:grid-cols-3 lg:flex">
            <div v-for="service in props.services" :key="service.key" class="service-status flex min-w-0 flex-col items-center px-2 lg:flex-1">
                <img :src="service.img" :alt="service.alt" class="mb-1 h-6 w-6" />
                <h3 class="text-center text-base font-bold" :class="{ 'text-yellow-300': service.highlight }">
                    {{ service.title }}
                </h3>
                <p class="text-center text-sm" :class="{ 'text-yellow-300': service.highlight }">
                    {{ service.status }}
                </p>
            </div>
        </div>
        <div class="mt-6 flex flex-col items-center px-4 text-center text-slate-500 max-[440px]:hidden">
            <p class="mb-6 text-sm">Действие платных тарифов распространяется на все наши сервисы платформы</p>
            <p class="text-sm text-slate-500">
                В данный момент мы предоставляем только один сервис. <br />
                Остальные наши сервисы сейчас в разработке
            </p>
        </div>
    </section>
</template>

<style scoped>
@media (min-width: 1024px) {
    .service-status:not(:last-child) {
        border-right: 1px solid var(--color-service-border);
    }
}
</style>
