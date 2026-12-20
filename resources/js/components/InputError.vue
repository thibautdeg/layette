<script setup lang="ts">
import { CircleAlert } from '@lucide/vue';

defineProps<{
    message?: string;
    id?: string;
}>();
</script>

<template>
    <div v-show="message" :id="id">
        <p class="flex items-start gap-1.5 text-sm font-semibold text-red-700">
            <CircleAlert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
            <span>{{ message }}</span>
        </p>
    </div>
</template>
