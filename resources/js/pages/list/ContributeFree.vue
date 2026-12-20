<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { PiggyBank } from '@lucide/vue';
import { computed } from 'vue';
import FreeContributionController from '@/actions/App/Http/Controllers/FreeContributionController';
import GiftListController from '@/actions/App/Http/Controllers/GiftListController';
import AmountChoice from '@/components/give/AmountChoice.vue';
import BackLink from '@/components/give/BackLink.vue';
import DonorFields from '@/components/give/DonorFields.vue';
import NoteFields from '@/components/give/NoteFields.vue';
import InputError from '@/components/InputError.vue';
import { focusFirstError } from '@/lib/focusFirstError';
import {
    centsToLocalEuroInput,
    euroInputToCents,
    formatEuro,
} from '@/lib/money';

const props = defineProps<{
    giftList: {
        slug: string;
        title: string;
        is_closed: boolean;
    };
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const quickAmounts = [1000, 2500, 5000, 10000];

const form = useForm({
    amount: centsToLocalEuroInput(quickAmounts[0]),
    message: '',
    together_with: '',
    name: '',
    email: '',
});

const selectedAmountCents = computed(() => euroInputToCents(form.amount));

const giftError = computed(() => (form.errors as Record<string, string>).gift);

function submit() {
    form.transform((data) => ({
        amount: euroInputToCents(data.amount),
        message: data.message === '' ? null : data.message,
        together_with: data.together_with === '' ? null : data.together_with,
        ...(user.value ? {} : { name: data.name, email: data.email }),
    })).post(
        FreeContributionController.store.url({
            giftList: props.giftList.slug,
        }),
        { onError: focusFirstError },
    );
}
</script>

<template>
    <Head title="Zelf een bedrag kiezen" />

    <div class="flex flex-col gap-5">
        <BackLink
            :href="GiftListController.view({ giftList: giftList.slug })"
            label="Alle cadeaus"
        />

        <div class="flex items-start gap-4">
            <span
                class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-sun inked"
                aria-hidden="true"
            >
                <PiggyBank class="size-8" :stroke-width="1.8" />
            </span>
            <div class="flex min-w-0 flex-col gap-1.5">
                <h1
                    class="font-display text-[2rem] leading-[1.05] font-bold tracking-tight"
                >
                    Zelf een bedrag kiezen
                </h1>
                <p class="leading-relaxed font-medium">
                    Niet aan één cadeau gebonden. Het gaat naar de spaarpot van
                    de kleine.
                </p>
            </div>
        </div>

        <div
            v-if="giftList.is_closed"
            class="rounded-3xl border-dashed bg-white p-5 text-center font-bold inked"
        >
            De lijst is afgesloten. Er kunnen geen nieuwe bijdragen meer bij.
        </div>

        <form
            v-else
            class="flex flex-col gap-5"
            novalidate
            @submit.prevent="submit"
        >
            <div role="alert">
                <InputError :message="giftError" />
            </div>

            <div class="rounded-3xl bg-white p-4.5 chunky">
                <AmountChoice
                    v-model="form.amount"
                    legend="Hoeveel geef jij?"
                    :amounts="quickAmounts"
                    :error="form.errors.amount"
                />
            </div>

            <NoteFields
                v-model:together-with="form.together_with"
                v-model:message="form.message"
                :errors="form.errors"
                together-hint="Zo staan jullie er allemaal bij, ook al doet één iemand de overschrijving."
            />

            <DonorFields
                v-if="!user"
                v-model:name="form.name"
                v-model:email="form.email"
                :errors="form.errors"
                mail-purpose="Hier krijg je de bevestiging en de betaalgegevens."
            />

            <p v-else class="px-1 text-sm font-medium">
                Je geeft als
                <span class="font-extrabold">{{ user.name }}</span
                >. De bevestiging en de betaalgegevens gaan naar
                {{ user.email }}.
            </p>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex h-15 pressable items-center justify-center rounded-[20px] bg-tangerine px-4 font-display text-xl font-semibold chunky disabled:opacity-60"
            >
                {{
                    form.processing
                        ? 'Even geduld…'
                        : selectedAmountCents > 0
                          ? `Geef ${formatEuro(selectedAmountCents)}`
                          : 'Bevestig mijn bijdrage'
                }}
            </button>
        </form>
    </div>
</template>
