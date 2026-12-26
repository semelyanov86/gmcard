<script setup lang="ts">
const props = defineProps<{
    text: string;
    isDark?: boolean;
}>();
</script>

<template>
    <li class="mt-2 flex items-center">
        <img :src="props.isDark ? '/images/svg/saleBlocks/plusSec.svg' : '/images/svg/saleBlocks/plus.svg'" alt="" class="mr-2 h-6 w-6" />
        {{ props.text }}
    </li>
</template>
