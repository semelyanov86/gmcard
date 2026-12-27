<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
</script>

<template>
    <!-- The pages kept by Inertia belong to the person who signs out. -->
    <Link method="post" :href="route('logout')" as="button" @click="router.flushAll()">Выйти</Link>
</template>
