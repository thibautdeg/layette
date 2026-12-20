<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink } from '@lucide/vue';
import { computed, ref } from 'vue';
import GiftContributionController from '@/actions/App/Http/Controllers/GiftContributionController';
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
    formatEuroShort,
} from '@/lib/money';
import { percentage } from '@/lib/playful';

interface GiftListInfo {
    slug: string;
    title: string;
    is_closed: boolean;
}

interface GiftInfo {
    id: number;
    title: string;
    description: string | null;
    price: number;
    image_url: string | null;
    shop_url: string | null;
    pledged: number;
    remaining: number;
    contributor_count: number;
    allows_partial_contributions: boolean;
    allows_purchase: boolean;
    is_available: boolean;
}

const props = defineProps<{
    giftList: GiftListInfo;
    gift: GiftInfo;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user);

const type = ref<'contribution' | 'purchase'>('contribution');
const isPurchase = computed(() => type.value === 'purchase');

const amounts = props.gift.allows_partial_contributions
    ? [
          ...[1000, 2500, 5000].filter(
              (amount) => amount < props.gift.remaining,
          ),
          props.gift.remaining,
      ]
    : [];

const form = useForm({
    amount: centsToLocalEuroInput(
        props.gift.allows_partial_contributions ? amounts[0] : props.gift.price,
    ),
    message: '',
    together_with: '',
    name: '',
    email: '',
});

const listUrl = GiftListController.view({ giftList: props.giftList.slug });

const progress = computed(() =>
    percentage(props.gift.pledged, props.gift.price),
);

const selectedAmountCents = computed(() => euroInputToCents(form.amount));

const submitLabel = computed(() => {
    if (form.processing) {
        return 'Even geduld…';
    }

    if (isPurchase.value) {
        return 'Reserveer dit cadeau';
    }

    return selectedAmountCents.value > 0
        ? `Geef ${formatEuroShort(selectedAmountCents.value)}`
        : 'Geef';
});

const giftError = computed(() => (form.errors as Record<string, string>).gift);

function submit() {
    form.transform((data) => ({
        type: type.value,
        message: data.message === '' ? null : data.message,
        together_with: data.together_with === '' ? null : data.together_with,
        ...(user.value ? {} : { name: data.name, email: data.email }),
        ...(isPurchase.value ? {} : { amount: euroInputToCents(data.amount) }),
    })).post(
        GiftContributionController.store.url({
            giftList: props.giftList.slug,
            gift: props.gift.id,
        }),
        { onError: focusFirstError },
    );
}
</script>

<template>
    <Head :title="gift.title" />

    <div class="flex flex-col gap-5">
        <BackLink :href="listUrl" label="Alle cadeaus" />

        <img
            v-if="gift.image_url"
            :src="gift.image_url"
            alt=""
            class="aspect-[4/3] max-h-64 w-full rounded-2xl bg-white object-contain p-3 inked"
        />

        <div class="flex flex-col gap-2">
            <h1
                class="font-display text-3xl leading-tight font-bold break-words"
            >
                {{ gift.title }}
            </h1>
            <p class="text-lg font-bold">{{ formatEuro(gift.price) }}</p>

            <div v-if="gift.pledged > 0" class="flex flex-col gap-1.5">
                <div
                    class="h-2.5 overflow-hidden rounded-full bg-white inked"
                    role="progressbar"
                    :aria-valuenow="progress"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-label="Al gegeven"
                >
                    <div
                        class="h-full bg-tangerine"
                        :style="{ width: `${progress}%` }"
                    />
                </div>
                <p class="text-sm font-semibold">
                    {{ formatEuro(gift.pledged) }} gegeven, nog
                    {{ formatEuro(gift.remaining) }} nodig
                </p>
            </div>

            <p
                v-if="gift.description"
                class="leading-relaxed whitespace-pre-line"
            >
                {{ gift.description }}
            </p>

            <a
                v-if="gift.shop_url"
                :href="gift.shop_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex min-h-11 items-center gap-1.5 self-start font-bold underline underline-offset-4"
            >
                Bekijk in de webshop
                <ExternalLink class="size-4" aria-hidden="true" />
                <span class="sr-only">(opent in een nieuw tabblad)</span>
            </a>
        </div>

        <p
            v-if="!gift.is_available"
            class="rounded-2xl bg-white p-4 text-center font-semibold inked"
        >
            Dit cadeau is al geregeld.
            <Link
                :href="listUrl"
                class="font-bold underline underline-offset-4"
            >
                Kies een ander cadeau
            </Link>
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

            <fieldset v-if="gift.allows_purchase" class="flex flex-col gap-2">
                <legend class="sr-only">Hoe wil je geven?</legend>
                <div
                    class="grid grid-cols-2 gap-1 rounded-2xl bg-cream p-1 inked"
                >
                    <label
                        v-for="option in [
                            { value: 'contribution', label: 'Geld geven' },
                            { value: 'purchase', label: 'Zelf kopen' },
                        ]"
                        :key="option.value"
                        class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl px-2 text-center font-bold has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"
                    >
                        <input
                            v-model="type"
                            type="radio"
                            name="type"
                            :value="option.value"
                            class="sr-only"
                        />
                        {{ option.label }}
                    </label>
                </div>
                <p v-if="isPurchase" class="text-sm">
                    Het cadeau wordt voor je gereserveerd. Je koopt het zelf en
                    schrijft niets over.
                </p>
            </fieldset>

            <template v-if="!isPurchase">
                <AmountChoice
                    v-if="gift.allows_partial_contributions"
                    v-model="form.amount"
                    :amounts="amounts"
                    :error="form.errors.amount"
                />
                <div v-else>
                    <p class="font-bold">
                        Je geeft {{ formatEuro(gift.price) }}
                    </p>
                    <InputError :message="form.errors.amount" />
                </div>
            </template>

            <DonorFields
                v-if="!user"
                v-model:name="form.name"
                v-model:email="form.email"
                :errors="form.errors"
                :mail-purpose="
                    isPurchase
                        ? 'Hier krijg je de bevestiging.'
                        : 'Hier krijg je de betaalgegevens.'
                "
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
                    {{ submitLabel }}
                </button>
                <p v-if="user" class="text-center text-sm text-bark">
                    Je {{ isPurchase ? 'reserveert' : 'geeft' }} als
                    {{ user.name }}.
                </p>
            </div>
        </form>
    </div>
</template>
