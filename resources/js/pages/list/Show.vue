<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Gift, PiggyBank, Share2 } from '@lucide/vue';
import { computed } from 'vue';
import { toast } from 'vue-sonner';
import FreeContributionController from '@/actions/App/Http/Controllers/FreeContributionController';
import GiftContributionController from '@/actions/App/Http/Controllers/GiftContributionController';
import { formatEuro } from '@/lib/money';
import { percentage, tileColor } from '@/lib/playful';

defineOptions({
    layout: {
        wide: true,
    },
});

interface GiftListInfo {
    slug: string;
    title: string;
    baby_name: string | null;
    baby_gender: { label: string; emoji: string } | null;
    intro: string | null;
    photo_url: string | null;
    is_closed: boolean;
}

interface GiftInfo {
    id: number;
    title: string;
    description: string | null;
    price: number;
    image_url: string | null;
    shop_url: string | null;
    status: string;
    status_label: string;
    pledged: number;
    remaining: number;
    allows_partial_contributions: boolean;
    allows_purchase: boolean;
    is_available: boolean;
}

const props = defineProps<{
    giftList: GiftListInfo;
    gifts: GiftInfo[];
}>();

const availableGifts = computed(() =>
    props.gifts.filter((gift) => gift.is_available),
);

const settledGifts = computed(() =>
    props.gifts.filter(
        (gift) => gift.status === 'reserved' || gift.status === 'full',
    ),
);

const freeContributionUrl = FreeContributionController.create({
    giftList: props.giftList.slug,
});

function giftUrl(gift: GiftInfo) {
    return GiftContributionController.create({
        giftList: props.giftList.slug,
        gift: gift.id,
    });
}

function tileFor(gift: GiftInfo): string {
    return tileColor(props.gifts.findIndex((item) => item.id === gift.id));
}

async function share() {
    const url = window.location.href;

    if (navigator.share) {
        try {
            await navigator.share({ title: props.giftList.title, url });
        } catch {
            return;
        }

        return;
    }

    try {
        await navigator.clipboard.writeText(url);
        toast.success('Link gekopieerd');
    } catch {
        toast.error('Kopiëren lukte niet. Kopieer de link uit je adresbalk.');
    }
}
</script>

<template>
    <Head :title="giftList.title" />

    <div class="flex flex-col gap-8">
        <section class="flex flex-col gap-3">
            <div class="flex items-center gap-4">
                <img
                    v-if="giftList.photo_url"
                    :src="giftList.photo_url"
                    alt=""
                    class="size-16 shrink-0 rounded-full object-cover inked"
                />
                <div class="min-w-0">
                    <h1
                        class="font-display text-4xl leading-none font-bold break-words"
                    >
                        {{ giftList.baby_name ?? giftList.title }}
                    </h1>
                    <p
                        v-if="giftList.baby_name || giftList.baby_gender"
                        class="mt-1 font-semibold text-bark"
                    >
                        <template v-if="giftList.baby_name">
                            {{ giftList.title }}
                        </template>
                        <template
                            v-if="giftList.baby_name && giftList.baby_gender"
                        >
                            ·
                        </template>
                        <template v-if="giftList.baby_gender">
                            {{ giftList.baby_gender.emoji }}
                            {{ giftList.baby_gender.label }}
                        </template>
                    </p>
                </div>
            </div>

            <p
                v-if="giftList.intro"
                class="leading-relaxed whitespace-pre-line"
            >
                {{ giftList.intro }}
            </p>

            <button
                type="button"
                class="inline-flex min-h-11 items-center gap-2 self-start text-sm font-bold underline underline-offset-4"
                @click="share"
            >
                <Share2 class="size-4" aria-hidden="true" />
                Deel de lijst
            </button>
        </section>

        <p
            v-if="giftList.is_closed"
            class="rounded-2xl bg-white p-4 text-center font-semibold inked"
        >
            De lijst is afgesloten. Dankjewel voor alle liefde.
        </p>

        <section
            v-else
            class="flex flex-col gap-3"
            aria-labelledby="gifts-heading"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                <h2 id="gifts-heading" class="font-display text-2xl font-bold">
                    Kies een cadeau
                </h2>
                <Link
                    :href="freeContributionUrl"
                    class="inline-flex min-h-11 items-center text-sm font-bold underline underline-offset-4"
                >
                    Of kies zelf een bedrag
                </Link>
            </div>

            <p
                v-if="availableGifts.length === 0"
                class="rounded-2xl bg-white p-4 text-center font-semibold inked"
            >
                {{
                    gifts.length === 0
                        ? 'Er staan nog geen cadeaus op de lijst.'
                        : 'Alle cadeaus zijn al geregeld.'
                }}
            </p>

            <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                <li v-for="gift in availableGifts" :key="gift.id">
                    <Link
                        :href="giftUrl(gift)"
                        class="flex h-full pressable flex-col overflow-hidden rounded-2xl bg-white chunky-sm"
                    >
                        <span
                            class="flex aspect-[4/3] items-center justify-center"
                            :class="gift.image_url ? 'bg-white' : tileFor(gift)"
                        >
                            <img
                                v-if="gift.image_url"
                                :src="gift.image_url"
                                alt=""
                                class="size-full object-contain p-2"
                            />
                            <Gift
                                v-else
                                class="size-10"
                                :stroke-width="1.6"
                                aria-hidden="true"
                            />
                        </span>
                        <span
                            class="flex flex-1 flex-col gap-0.5 border-t-[2.5px] border-ink p-3"
                        >
                            <span class="leading-snug font-bold break-words">
                                {{ gift.title }}
                            </span>
                            <span class="text-sm">
                                {{ formatEuro(gift.price) }}
                            </span>
                            <span
                                v-if="gift.pledged > 0"
                                class="mt-auto pt-1 text-sm font-bold text-bark"
                            >
                                {{ percentage(gift.pledged, gift.price) }}%
                                gegeven
                            </span>
                        </span>
                    </Link>
                </li>

                <li>
                    <Link
                        :href="freeContributionUrl"
                        class="flex h-full min-h-40 pressable flex-col items-center justify-center gap-2 rounded-2xl bg-sky p-3 text-center chunky-sm"
                    >
                        <PiggyBank
                            class="size-10"
                            :stroke-width="1.6"
                            aria-hidden="true"
                        />
                        <span class="leading-snug font-bold">
                            Zelf een bedrag kiezen
                        </span>
                    </Link>
                </li>
            </ul>
        </section>

        <section
            v-if="settledGifts.length > 0"
            class="flex flex-col gap-2"
            aria-labelledby="settled-heading"
        >
            <h2 id="settled-heading" class="font-display text-xl font-bold">
                Al geregeld
            </h2>
            <ul
                class="flex flex-col divide-y-2 divide-ink/10 rounded-2xl bg-white px-4 inked"
            >
                <li
                    v-for="gift in settledGifts"
                    :key="gift.id"
                    class="flex justify-between gap-3 py-3 text-sm"
                >
                    <span class="font-semibold">{{ gift.title }}</span>
                    <span class="shrink-0 text-bark">
                        {{ gift.status_label }}
                    </span>
                </li>
            </ul>
        </section>
    </div>
</template>
