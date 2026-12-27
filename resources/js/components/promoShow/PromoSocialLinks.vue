<script setup lang="ts">
import { socialLinkHref } from '@/lib/socialLinks';
import { computed } from 'vue';

const props = defineProps<{
    links?: Record<string, string[] | null> | null;
}>();

/** In the order of display, by the ids of config/promo.php. */
const NETWORKS = [
    { id: 'ins', name: 'Instagram', icon: '/images/png/sale/sale_ins.png' },
    { id: 'ok', name: 'Одноклассники', icon: '/images/png/sale/sale_ok.png' },
    { id: 'lin', name: 'LinkedIn', icon: '/images/png/sale/sale_lin.png' },
    { id: 'you', name: 'YouTube', icon: '/images/png/sale/sale_you.png' },
    { id: 'web', name: 'Веб-сайт', icon: '/images/png/constructor/socialWeb.png' },
    { id: 'email', name: 'Электронная почта', icon: '/images/png/constructor/socialemail.png' },
    { id: 'vk', name: 'Вконтакте', icon: '/images/png/constructor/socialVk.png' },
    { id: 'tel', name: 'Telegram', icon: '/images/png/constructor/socialTelegram.png' },
    { id: 'wha', name: 'WhatsApp', icon: '/images/png/constructor/socialWha.png' },
    { id: 'vib', name: 'Viber', icon: '/images/png/constructor/socialViber.png' },
];

const shownNetworks = computed(() =>
    NETWORKS.flatMap((network) => {
        const link = props.links?.[network.id]?.[0];

        return link ? [{ ...network, href: socialLinkHref(network.id, link) }] : [];
    }),
);
</script>

<template>
    <div>
        <template v-if="shownNetworks.length">
            <h3 class="masrginsBlock m-10 mb-1 text-base font-bold">Соцсети организации</h3>
            <ul class="masrginsBlock m-10 mb-5 flex items-center gap-2">
                <li v-for="network in shownNetworks" :key="network.id" class="rounded-full shadow-2xl">
                    <a :href="network.href" target="_blank" rel="noopener noreferrer"><img :src="network.icon" class="w-7" :alt="network.name" /></a>
                </li>
            </ul>
        </template>
        <div v-if="links?.web?.[0]" class="masrginsBlock m-10 mb-5 flex items-center gap-2">
            <span>Наш сайт:</span>
            <a :href="links.web[0]" target="_blank" rel="noopener noreferrer" class="promo-main-link hover:underline">
                {{ links.web[0] }}
            </a>
        </div>
    </div>
</template>

<style scoped>
.promo-main-link {
    color: #1463b9;
}
</style>
