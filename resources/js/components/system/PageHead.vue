<script setup lang="ts">
import type { AppPageProps } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';

/**
 * The only place that sets the title and the description. The first page has them from the template already, so search
 * engines need no scripts, see App\Data\PageMetaData.
 */
const page = usePage<AppPageProps>();
</script>

<template>
    <Head>
        <title>{{ page.props.meta?.title ?? page.props.name }}</title>
        <meta v-if="page.props.meta?.description" head-key="description" name="description" :content="page.props.meta.description" />
    </Head>
</template>
