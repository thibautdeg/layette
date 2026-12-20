<script setup lang="ts">
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    centsToLocalEuroInput,
    euroInputToCents,
    formatEuro,
} from '@/lib/money';

const props = defineProps<{
    legend: string;
    amounts: number[];
    rest?: number | null;
    restLabel?: string;
    hint?: string | null;
    error?: string;
}>();

const amount = defineModel<string>({ required: true });

const selectedCents = computed(() => euroInputToCents(amount.value));

const options = computed(() => [
    ...props.amounts.map((cents) => ({
        cents,
        label: formatEuro(cents),
        wide: false,
    })),
    ...(props.rest
        ? [
              {
                  cents: props.rest,
                  label: `${props.restLabel ?? 'De rest'}: ${formatEuro(props.rest)}`,
                  wide: true,
              },
          ]
        : []),
]);

const describedBy = computed(
    () =>
        [props.hint ? 'amount-hint' : null, props.error ? 'amount-error' : null]
            .filter(Boolean)
            .join(' ') || undefined,
);

function select(cents: number) {
    amount.value = centsToLocalEuroInput(cents);
}
</script>

<template>
    <fieldset class="flex flex-col gap-3">
        <legend class="mb-3 font-display text-xl font-semibold">
            {{ legend }}
        </legend>

        <div
            v-if="options.length > 0"
            class="grid grid-cols-[repeat(auto-fit,minmax(7rem,1fr))] gap-2"
        >
            <button
                v-for="option in options"
                :key="option.cents"
                type="button"
                class="min-h-12 rounded-[14px] px-2 py-1.5 font-display text-lg leading-tight font-semibold transition-colors inked"
                :class="[
                    selectedCents === option.cents
                        ? 'bg-ink text-cream'
                        : 'bg-cream text-ink hover:bg-white',
                    option.wide ? 'col-span-full' : '',
                ]"
                :aria-pressed="selectedCents === option.cents"
                @click="select(option.cents)"
            >
                {{ option.label }}
            </button>
        </div>

        <div class="grid gap-2">
            <Label for="amount">Of kies zelf een bedrag</Label>
            <div class="relative">
                <span
                    class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center font-extrabold"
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
                    :aria-describedby="describedBy"
                />
            </div>
            <p v-if="hint" id="amount-hint" class="text-sm text-bark">
                {{ hint }}
            </p>
            <InputError id="amount-error" :message="error" />
        </div>
    </fieldset>
</template>
