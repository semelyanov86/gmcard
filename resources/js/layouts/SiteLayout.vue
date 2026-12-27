<script setup lang="ts">
import Footer from '@/components/Footer.vue';
import Header from '@/components/Header.vue';
import NavBar from '@/components/NavBar.vue';
import FlashToaster from '@/components/system/FlashToaster.vue';
import type { ContactModel, MenuData } from '@/types';

/** The header and the footer of the site around a page, see App\Actions\Menu\GetSiteLayoutPropsAction. */
defineProps<{
    /** Both are absent for the seconds of a deploy when the new assets are served by the previous PHP code */
    contact?: ContactModel;
    navbarMenu?: MenuData[];
}>();
</script>

<template>
    <div>
        <Header :menu-items="navbarMenu ?? []" />
        <FlashToaster />
        <main class="body min-h-[60vh] pb-12">
            <div class="mx-auto w-[1140px] max-[1201px]:w-full max-[1201px]:px-4">
                <NavBar :menu-items="navbarMenu ?? []" />
                <slot />
            </div>
        </main>
        <Footer v-if="contact" :contact="contact" />
    </div>
</template>
