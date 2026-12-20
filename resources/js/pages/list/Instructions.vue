<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, Copy, Gift, MailCheck } from '@lucide/vue';
import { computed, ref } from 'vue';
import GiftListController from '@/actions/App/Http/Controllers/GiftListController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import PaymentQr from '@/components/PaymentQr.vue';
import { formatEuro } from '@/lib/money';

interface ContributionInfo {
    reference: string;
    type: string;
    name: string;
    email: string;
    amount: number | null;
    status: string;
    status_label: string;
}

const props = defineProps<{
    contribution: ContributionInfo;
    gift: { title: string | null; is_free: boolean };
    payment: {
        iban: string | null;
        account_holder: string | null;
        qr_svg: string | null;
    };
    cancelUrl: string | null;
    listSlug: string;
}>();

const isCancelled = computed(() => props.contribution.status === 'cancelled');

const confirmingCancel = ref(false);
const cancelling = ref(false);

function cancelContribution() {
    if (!props.cancelUrl) {
        return;
    }

    router.post(
        props.cancelUrl,
        {},
        {
            onStart: () => (cancelling.value = true),
            onFinish: () => {
                cancelling.value = false;
                confirmingCancel.value = false;
            },
        },
    );
}

const copiedField = ref<string | null>(null);
const announcement = ref('');

async function copy(field: string, value: string, label: string) {
    try {
        await navigator.clipboard.writeText(value);
    } catch {
        announcement.value = `Kopiëren lukte niet. Selecteer ${label.toLowerCase()} en kopieer het zelf.`;

        return;
    }

    copiedField.value = field;
    announcement.value = `${label} gekopieerd`;

    setTimeout(() => {
        if (copiedField.value === field) {
            copiedField.value = null;
        }
    }, 2000);
}

const isPurchase = props.contribution.type === 'purchase';

function euroValue(cents: number): string {
    return (cents / 100).toFixed(2).replace('.', ',');
}

const paymentFields = computed(() =>
    [
        {
            key: 'iban',
            label: 'Rekeningnummer',
            display: props.payment.iban,
            value: props.payment.iban,
            mono: true,
        },
        {
            key: 'holder',
            label: 'Naam',
            display: props.payment.account_holder,
            value: props.payment.account_holder,
            mono: false,
        },
        {
            key: 'amount',
            label: 'Bedrag',
            display: formatEuro(props.contribution.amount ?? 0),
            value: ((props.contribution.amount ?? 0) / 100).toFixed(2),
            mono: false,
        },
        {
            key: 'reference',
            label: 'Mededeling',
            display: props.contribution.reference,
            value: props.contribution.reference,
            mono: true,
        },
    ].filter(
        (field): field is typeof field & { display: string; value: string } =>
            field.value !== null && field.display !== null,
    ),
);

function copyEverything() {
    const lines = [
        `Rekeningnummer: ${props.payment.iban}`,
        props.payment.account_holder
            ? `Naam: ${props.payment.account_holder}`
            : null,
        `Bedrag: ${euroValue(props.contribution.amount ?? 0)} euro`,
        `Mededeling: ${props.contribution.reference}`,
    ].filter(Boolean);

    copy('everything', lines.join('\n'), 'Alle betaalgegevens');
}
</script>

<template>
    <Head :title="isPurchase ? 'Gereserveerd' : 'Betaalgegevens'" />

    <div class="flex flex-col gap-5">
        <section
            class="flex flex-col items-start gap-3 rounded-[28px] p-5 chunky-lg sm:p-7"
            :class="
                isCancelled ? 'bg-sand' : isPurchase ? 'bg-sky' : 'bg-tangerine'
            "
        >
            <span
                class="flex size-14 items-center justify-center rounded-full bg-cream inked"
                aria-hidden="true"
            >
                <Gift class="size-7" :stroke-width="1.8" />
            </span>

            <template v-if="isCancelled">
                <h1
                    class="font-display text-4xl leading-none font-bold tracking-tight"
                >
                    Geannuleerd
                </h1>
                <p class="text-lg leading-snug font-semibold">
                    Je {{ isPurchase ? 'reservatie' : 'bijdrage' }}
                    <template v-if="gift.title">
                        voor
                        <strong class="font-extrabold">{{ gift.title }}</strong>
                    </template>
                    is geannuleerd. Je hoeft niets over te schrijven.
                </p>
            </template>

            <template v-else>
                <h1
                    class="font-display text-4xl leading-none font-bold tracking-tight break-words"
                >
                    Bedankt, {{ contribution.name }}
                </h1>

                <p v-if="isPurchase" class="text-lg leading-snug font-semibold">
                    <strong class="font-extrabold">{{ gift.title }}</strong>
                    staat nu als gereserveerd op de lijst. Je koopt en geeft het
                    zelf, dus je hoeft verder niets te doen.
                </p>
                <p
                    v-else-if="gift.is_free"
                    class="text-lg leading-snug font-semibold"
                >
                    Je geeft
                    <strong class="font-extrabold">{{
                        formatEuro(contribution.amount ?? 0)
                    }}</strong>
                    als vrije bijdrage.
                </p>
                <p v-else class="text-lg leading-snug font-semibold">
                    Je geeft
                    <strong class="font-extrabold">{{
                        formatEuro(contribution.amount ?? 0)
                    }}</strong>
                    voor
                    <strong class="font-extrabold">{{ gift.title }}</strong
                    >.
                </p>
            </template>

            <span
                v-if="!isPurchase && !isCancelled"
                class="rounded-full border-2 border-ink bg-cream px-3 py-1 text-sm font-extrabold"
            >
                {{ contribution.status_label }}
            </span>
        </section>

        <template v-if="!isPurchase && !isCancelled">
            <div
                v-if="payment.iban"
                class="flex items-start gap-3 rounded-3xl bg-mint p-4 font-medium inked"
            >
                <MailCheck class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <p>
                    De betaalgegevens staan ook in een mail naar
                    <strong class="font-extrabold break-words">{{
                        contribution.email
                    }}</strong
                    >. Je hoeft het niet nu over te schrijven.
                </p>
            </div>

            <div
                v-if="payment.iban"
                class="flex flex-col gap-3 rounded-3xl bg-white p-4.5 chunky"
            >
                <h2 class="font-display text-2xl font-semibold">
                    Zo schrijf je het over
                </h2>

                <PaymentQr v-if="payment.qr_svg" :qr-svg="payment.qr_svg" />

                <dl class="flex flex-col gap-2">
                    <div
                        v-for="field in paymentFields"
                        :key="field.key"
                        class="flex items-center justify-between gap-2 rounded-2xl bg-cream py-2 pr-2 pl-3"
                    >
                        <div class="min-w-0">
                            <dt class="text-sm font-extrabold text-bark">
                                {{ field.label }}
                            </dt>
                            <dd
                                class="text-lg font-bold break-words"
                                :class="field.mono ? 'font-mono' : ''"
                            >
                                {{ field.display }}
                            </dd>
                        </div>
                        <button
                            type="button"
                            class="flex size-11 shrink-0 pressable items-center justify-center rounded-xl bg-white chunky-sm"
                            :aria-label="`Kopieer ${field.label.toLowerCase()}`"
                            @click="copy(field.key, field.value, field.label)"
                        >
                            <Check
                                v-if="copiedField === field.key"
                                class="size-5"
                                aria-hidden="true"
                            />
                            <Copy v-else class="size-5" aria-hidden="true" />
                        </button>
                    </div>
                </dl>

                <button
                    type="button"
                    class="mt-1 flex h-13 pressable items-center justify-center gap-2 rounded-[18px] bg-sun font-extrabold chunky"
                    @click="copyEverything"
                >
                    <Check
                        v-if="copiedField === 'everything'"
                        class="size-5"
                        aria-hidden="true"
                    />
                    <Copy v-else class="size-5" aria-hidden="true" />
                    {{
                        copiedField === 'everything'
                            ? 'Alles gekopieerd'
                            : 'Kopieer alles in één keer'
                    }}
                </button>

                <p role="status" class="min-h-5 text-center text-sm font-bold">
                    {{ announcement }}
                </p>
            </div>

            <div v-else class="rounded-3xl bg-white p-4.5 font-medium inked">
                De ouders bezorgen je hun rekeningnummer persoonlijk. Zet deze
                referentie in de mededeling van je overschrijving:
                <span class="font-mono font-extrabold">{{
                    contribution.reference
                }}</span>
            </div>

            <p class="px-2 text-center text-sm font-medium">
                Zodra je overschrijving op de rekening staat, wordt je bijdrage
                bevestigd. Je vindt deze gegevens altijd terug via de knop in je
                mail.
            </p>
        </template>

        <Link
            :href="GiftListController.view({ giftList: listSlug })"
            class="flex h-13 pressable items-center justify-center rounded-[20px] bg-white font-display text-lg font-semibold chunky"
        >
            Terug naar de lijst
        </Link>

        <template v-if="cancelUrl">
            <button
                type="button"
                class="min-h-11 self-center px-3 text-sm font-extrabold text-red-700 underline underline-offset-4"
                @click="confirmingCancel = true"
            >
                {{ isPurchase ? 'Reservatie annuleren' : 'Bijdrage annuleren' }}
            </button>

            <ConfirmDialog
                v-model:open="confirmingCancel"
                playful
                :title="
                    isPurchase
                        ? 'Je reservatie annuleren?'
                        : 'Je bijdrage annuleren?'
                "
                :description="
                    isPurchase
                        ? `${gift.title} komt dan weer vrij op de lijst.`
                        : 'Je hoeft dan niets meer over te schrijven.'
                "
                :confirm-label="
                    isPurchase
                        ? 'Ja, annuleer mijn reservatie'
                        : 'Ja, annuleer mijn bijdrage'
                "
                :processing="cancelling"
                @confirm="cancelContribution"
            />
        </template>
    </div>
</template>
