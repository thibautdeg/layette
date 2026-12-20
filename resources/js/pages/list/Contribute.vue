<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ExternalLink, Gift } from '@lucide/vue';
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

const quickAmounts = props.gift.allows_partial_contributions
    ? [1000, 2500, 5000, 10000].filter(
          (amount) => amount < props.gift.remaining,
      )
    : [];

const suggestedAmount = props.gift.allows_partial_contributions
    ? (quickAmounts[0] ?? props.gift.remaining)
    : props.gift.price;

const form = useForm({
    amount: centsToLocalEuroInput(suggestedAmount),
    message: '',
    together_with: '',
    name: '',
    email: '',
});

const listUrl = GiftListController.view({ giftList: props.giftList.slug });

const progress = computed(() =>
    percentage(props.gift.pledged, props.gift.price),
);

const availability = computed(() => {
    if (!props.gift.is_available) {
        return 'Al geregeld';
    }

    return props.gift.pledged > 0
        ? `Er zit al ${formatEuro(props.gift.pledged)} in de pot`
        : 'Nog helemaal vrij';
});

const selectedAmountCents = computed(() => euroInputToCents(form.amount));

const submitLabel = computed(() => {
    if (form.processing) {
        return 'Even geduld…';
    }

    if (isPurchase.value) {
        return 'Reserveer dit cadeau';
    }

    return selectedAmountCents.value > 0
        ? `Geef ${formatEuro(selectedAmountCents.value)}`
        : 'Bevestig mijn bijdrage';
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

        <div
            v-if="gift.image_url"
            class="flex h-52 items-center justify-center overflow-hidden rounded-[28px] bg-white chunky-lg sm:h-72"
        >
            <img
                :src="gift.image_url"
                alt=""
                class="size-full object-contain p-3"
            />
        </div>

        <div class="flex items-start gap-4">
            <span
                v-if="!gift.image_url"
                class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-sky inked"
                aria-hidden="true"
            >
                <Gift class="size-8" :stroke-width="1.8" />
            </span>
            <div class="flex min-w-0 flex-col gap-1.5">
                <h1
                    class="font-display text-[2rem] leading-[1.05] font-bold tracking-tight break-words"
                >
                    {{ gift.title }}
                </h1>
                <p class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <span class="text-lg font-extrabold">
                        {{ formatEuro(gift.price) }}
                    </span>
                    <span
                        class="rounded-full border-2 border-ink px-2.5 py-0.5 text-sm font-extrabold"
                        :class="
                            gift.is_available ? 'bg-sun' : 'bg-ink text-cream'
                        "
                    >
                        {{ availability }}
                    </span>
                </p>
            </div>
        </div>

        <p
            v-if="gift.description"
            class="leading-relaxed font-medium whitespace-pre-line"
        >
            {{ gift.description }}
        </p>

        <a
            v-if="gift.shop_url"
            :href="gift.shop_url"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center gap-1.5 self-start font-extrabold underline decoration-2 underline-offset-4"
        >
            Bekijk het in de webshop
            <ExternalLink class="size-4" aria-hidden="true" />
            <span class="sr-only">(opent in een nieuw tabblad)</span>
        </a>

        <div
            v-if="!gift.is_available"
            class="rounded-3xl border-dashed bg-white p-5 text-center font-bold inked"
        >
            Iemand heeft dit cadeau al geregeld.
            <Link
                :href="listUrl"
                class="mt-2 block underline decoration-2 underline-offset-4"
            >
                Kies een ander cadeau
            </Link>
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

            <fieldset v-if="gift.allows_purchase" class="flex flex-col gap-2.5">
                <legend class="mb-2.5 font-display text-xl font-semibold">
                    Hoe wil je geven?
                </legend>

                <label
                    class="flex cursor-pointer items-start gap-3 rounded-3xl bg-white p-4 inked has-checked:bg-mint"
                >
                    <input
                        v-model="type"
                        type="radio"
                        name="type"
                        value="contribution"
                        class="mt-1 size-5 shrink-0 accent-ink"
                    />
                    <span class="flex flex-col gap-0.5">
                        <span class="font-extrabold">
                            {{
                                gift.allows_partial_contributions
                                    ? 'Geld geven, alleen of samen'
                                    : 'Het bedrag overschrijven'
                            }}
                        </span>
                        <span class="text-sm font-medium">
                            Je schrijft het geld over en de ouders kopen het
                            cadeau.
                        </span>
                    </span>
                </label>

                <label
                    class="flex cursor-pointer items-start gap-3 rounded-3xl bg-white p-4 inked has-checked:bg-mint"
                >
                    <input
                        v-model="type"
                        type="radio"
                        name="type"
                        value="purchase"
                        class="mt-1 size-5 shrink-0 accent-ink"
                    />
                    <span class="flex flex-col gap-0.5">
                        <span class="font-extrabold"> Ik koop het zelf </span>
                        <span class="text-sm font-medium">
                            Het cadeau wordt voor jou gereserveerd. Je koopt en
                            geeft het zelf, je schrijft niets over.
                        </span>
                    </span>
                </label>
            </fieldset>

            <div
                v-if="!isPurchase"
                class="flex flex-col gap-4 rounded-3xl bg-white p-4.5 chunky"
            >
                <div v-if="gift.pledged > 0" class="flex flex-col gap-2">
                    <p
                        class="flex flex-wrap justify-between gap-x-3 text-sm font-extrabold"
                    >
                        <span>
                            {{
                                gift.contributor_count === 1
                                    ? '1 persoon gaf al'
                                    : `${gift.contributor_count} mensen gaven al`
                            }}
                        </span>
                        <span>
                            {{ formatEuro(gift.pledged) }} van
                            {{ formatEuro(gift.price) }}
                        </span>
                    </p>
                    <div
                        class="h-4 overflow-hidden rounded-full bg-cream inked"
                        role="progressbar"
                        :aria-valuenow="progress"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-label="Hoeveel er al in de pot zit"
                    >
                        <div
                            class="h-full bg-tangerine"
                            :class="
                                progress > 0 && progress < 100
                                    ? 'border-r-[2.5px] border-ink'
                                    : ''
                            "
                            :style="{ width: `${progress}%` }"
                        />
                    </div>
                </div>

                <AmountChoice
                    v-if="gift.allows_partial_contributions"
                    v-model="form.amount"
                    legend="Hoeveel geef jij?"
                    :amounts="quickAmounts"
                    :rest="gift.remaining"
                    :rest-label="
                        gift.pledged > 0 ? 'De rest' : 'Het volledige bedrag'
                    "
                    :hint="
                        gift.remaining < gift.price
                            ? `Er is nog ${formatEuro(gift.remaining)} nodig. Meer kan je niet geven.`
                            : null
                    "
                    :error="form.errors.amount"
                />

                <template v-else>
                    <p class="font-display text-xl font-semibold">
                        Je geeft {{ formatEuro(gift.price) }}
                    </p>
                    <p class="text-sm font-medium">
                        Voor dit cadeau ligt het bedrag vast.
                    </p>
                    <InputError :message="form.errors.amount" />
                </template>
            </div>

            <NoteFields
                v-model:together-with="form.together_with"
                v-model:message="form.message"
                :errors="form.errors"
                :together-hint="`Zo staan jullie er allemaal bij, ook al doet één iemand de ${isPurchase ? 'reservatie' : 'overschrijving'}.`"
            />

            <DonorFields
                v-if="!user"
                v-model:name="form.name"
                v-model:email="form.email"
                :errors="form.errors"
                :mail-purpose="
                    isPurchase
                        ? 'Hier krijg je de bevestiging van je reservatie.'
                        : 'Hier krijg je de bevestiging en de betaalgegevens.'
                "
            />

            <p v-else class="px-1 text-sm font-medium">
                Je {{ isPurchase ? 'reserveert' : 'geeft' }} als
                <span class="font-extrabold">{{ user.name }}</span
                >. De bevestiging{{
                    isPurchase ? '' : ' en de betaalgegevens'
                }}
                gaan naar {{ user.email }}.
            </p>

            <button
                type="submit"
                :disabled="form.processing"
                class="flex h-15 pressable items-center justify-center rounded-[20px] bg-tangerine px-4 font-display text-xl font-semibold chunky disabled:opacity-60"
            >
                {{ submitLabel }}
            </button>
        </form>
    </div>
</template>
