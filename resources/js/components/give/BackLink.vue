<script setup lang="ts">
import type { InertiaLinkProps } from '@inertiajs/vue3';
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';

defineProps<{
    href: NonNullable<InertiaLinkProps['href']>;
    label: string;
}>();
</script>

<template>
    <Link
        :href="href"
        class="inline-flex h-11 pressable items-center gap-2 self-start rounded-2xl bg-white px-4 text-sm font-extrabold chunky-sm"
    >
        <ArrowLeft class="size-5" :stroke-width="2.6" aria-hidden="true" />
        {{ label }}
    </Link>
</template>
