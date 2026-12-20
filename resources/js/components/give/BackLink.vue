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
        class="inline-flex min-h-11 items-center gap-1.5 self-start font-bold underline-offset-4 hover:underline"
    >
        <ArrowLeft class="size-4" :stroke-width="2.6" aria-hidden="true" />
        {{ label }}
    </Link>
</template>
