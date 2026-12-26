<script setup lang="ts">
import { ModalLink } from '@inertiaui/modal-vue';

const props = defineProps<{
    systemName: string;
    title: string;
}>();
</script>

<template>
    <ModalLink
        :href="route('tarif.plans.info-modal', { row: props.systemName })"
        :aria-label="`Подробнее: ${props.title}`"
        class="group ml-2 inline-flex align-middle"
    >
        <img src="/images/svg/tarif/question.svg" alt="" class="group-hover:hidden" />
        <img src="/images/svg/tarif/questionHover.svg" alt="" class="hidden group-hover:block" />
    </ModalLink>
</template>
