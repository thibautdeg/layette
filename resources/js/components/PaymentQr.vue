<script setup lang="ts">
defineProps<{
    qrSvg: string;
}>();
</script>

<template>
    <div class="hidden items-center gap-4 sm:flex">
        <div
            v-html="qrSvg"
            class="shrink-0 overflow-hidden rounded-xl bg-white p-1 inked [&>svg]:block [&>svg]:size-32"
        />
        <p>
            <strong>Scan met je bankapp</strong>, dan staat alles al ingevuld.
        </p>
    </div>
</template>
