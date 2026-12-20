<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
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
    formatEuroShort,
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

const amounts = [1000, 2500, 5000, 10000];

const form = useForm({
    amount: centsToLocalEuroInput(amounts[0]),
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

        <div class="flex flex-col gap-2">
            <h1 class="font-display text-3xl leading-tight font-bold">
                Zelf een bedrag kiezen
            </h1>
            <p>Voor de spaarpot van de kleine.</p>
        </div>

        <p
            v-if="giftList.is_closed"
            class="rounded-2xl bg-white p-4 text-center font-semibold inked"
        >
            De lijst is afgesloten.
        </p>

        <form
            v-else
            class="flex flex-col gap-6 rounded-3xl bg-white p-4 inked"
            novalidate
            @submit.prevent="submit"
        >
            <div v-if="giftError" role="alert">
                <InputError :message="giftError" />
            </div>

            <AmountChoice
                v-model="form.amount"
                :amounts="amounts"
                :error="form.errors.amount"
            />

            <DonorFields
                v-if="!user"
                v-model:name="form.name"
                v-model:email="form.email"
                :errors="form.errors"
                mail-purpose="Hier krijg je de betaalgegevens."
            />

            <NoteFields
                v-model:together-with="form.together_with"
                v-model:message="form.message"
                :errors="form.errors"
            />

            <div class="flex flex-col gap-2">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="flex h-14 pressable items-center justify-center rounded-2xl bg-tangerine px-4 font-display text-xl font-semibold chunky-sm disabled:opacity-60"
                >
                    {{
                        form.processing
                            ? 'Even geduld…'
                            : selectedAmountCents > 0
                              ? `Geef ${formatEuroShort(selectedAmountCents)}`
                              : 'Geef'
                    }}
                </button>
                <p v-if="user" class="text-center text-sm text-bark">
                    Je geeft als {{ user.name }}.
                </p>
            </div>
        </form>
    </div>
</template>
