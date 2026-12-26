<script setup lang="ts">
import PromoAddress from '@/components/promoShow/PromoAddress.vue';
import PromoDescription from '@/components/promoShow/PromoDescription.vue';
import PromoImage from '@/components/promoShow/PromoImage.vue';
import PromoOffer from '@/components/promoShow/PromoOffer.vue';
import type { PromoPage } from '@/types/promo/PromoPage';
import { useTemplateRef } from 'vue';

/** The promo as visitors see it. The public page and the preview of the form share this component. */
defineProps<{ promo: PromoPage }>();

const contacts = useTemplateRef('contacts');
</script>

<template>
    <div class="promo-view">
        <PromoOffer :promo="promo" class="promo-view-offer" @show-contacts="contacts?.show()" />
        <div class="promo-view-content">
            <PromoImage
                :img="promo.img"
                :photos="promo.photos"
                :title="promo.name"
                :promo-type-icon="promo.promoTypeIcon"
                :has-free-delivery-badge="promo.hasFreeDeliveryBadge"
            />
            <PromoDescription :description="promo.description" :social-links="promo.socialLinks" :photos="promo.photos" />
        </div>
        <PromoAddress ref="contacts" :addresses="promo.addresses" class="promo-view-contacts" />
    </div>
</template>

<style scoped>
.promo-view {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 410px;
    grid-template-rows: auto 1fr;
    align-items: start;
}

.promo-view-content {
    grid-area: 1 / 1 / span 2;
    min-width: 0;
}

/* The cards of the right column overlap the photo. */
.promo-view-offer,
.promo-view-contacts {
    position: relative;
    left: -20px;
    z-index: 40;
    grid-column: 2;
    width: 400px;
}

.promo-view-offer {
    grid-row: 1;
    margin-top: 3rem;
}

.promo-view-contacts {
    grid-row: 2;
}

@media (max-width: 1000px) {
    .promo-view {
        display: block;
    }

    .promo-view-offer,
    .promo-view-contacts {
        left: 0;
        width: 100%;
    }

    .promo-view-offer {
        margin: 0 0 2.5rem;
    }
}
</style>
