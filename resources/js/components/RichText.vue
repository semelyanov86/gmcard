<script setup lang="ts">
/** The server has already reduced this HTML to the supported formatting, see App\Services\Content\RichText. */
defineProps<{
    html: string;
}>();
</script>

<template>
    <div class="rich-text" v-html="html"></div>
</template>

<style scoped>
.rich-text {
    overflow-wrap: anywhere;
}

.rich-text :deep(* + :is(p, h2, h3, h4, ul, ol)) {
    margin-top: 0.75em;
}

/* An empty line of the panel editor, a browser gives it no height. */
.rich-text :deep(p:empty) {
    min-height: 1lh;
}

.rich-text :deep(li + li),
.rich-text :deep(li > :is(ul, ol)) {
    margin-top: 0.25em;
}

.rich-text :deep(:is(h2, h3, h4)) {
    font-weight: 700;
    line-height: 1.25;
}

.rich-text :deep(h2) {
    font-size: 1.5em;
}

.rich-text :deep(h3) {
    font-size: 1.25em;
}

.rich-text :deep(h4) {
    font-size: 1.1em;
}

.rich-text :deep(:is(ul, ol)) {
    padding-left: 1.5em;
}

.rich-text :deep(ul) {
    list-style: disc;
}

.rich-text :deep(ol) {
    list-style: decimal;
}

.rich-text :deep(a[href]) {
    color: #2563eb;
    text-decoration: underline;
}
</style>
