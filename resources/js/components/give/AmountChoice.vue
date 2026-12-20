<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    centsToLocalEuroInput,
    euroInputToCents,
    formatEuroShort,
} from '@/lib/money';

const props = defineProps<{
    amounts: number[];
    error?: string;
}>();

const amount = defineModel<string>({ required: true });

const selectedCents = computed(() => euroInputToCents(amount.value));

function select(cents: number) {
    amount.value = centsToLocalEuroInput(cents);
}
</script>

<template>
    <fieldset class="flex flex-col gap-3">
        <legend class="mb-2 font-bold">Hoeveel geef je?</legend>

        <div
            v-if="props.amounts.length > 0"
            class="grid grid-cols-[repeat(auto-fit,minmax(5rem,1fr))] gap-2"
        >
            <button
                v-for="cents in props.amounts"
                :key="cents"
                type="button"
                class="min-h-11 rounded-xl px-2 py-1 font-bold transition-colors inked"
                :class="
                    selectedCents === cents
                        ? 'bg-ink text-cream'
                        : 'bg-white text-ink hover:bg-cream'
                "
                :aria-pressed="selectedCents === cents"
                @click="select(cents)"
            >
                {{ formatEuroShort(cents) }}
            </button>
        </div>

        <div class="grid gap-1.5">
            <Label for="amount">Ander bedrag</Label>
            <div class="relative">
                <span
                    class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center font-bold"
                    aria-hidden="true"
                    >€</span
                >
                <Input
                    id="amount"
                    v-model="amount"
                    type="text"
                    inputmode="decimal"
                    autocomplete="off"
                    required
                    class="pl-8 text-base"
                    :aria-invalid="error ? 'true' : undefined"
                    aria-describedby="amount-error"
                />
            </div>
            <InputError id="amount-error" :message="error" />
        </div>
    </fieldset>
</template>
