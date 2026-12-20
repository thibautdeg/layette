<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Check, Copy } from '@lucide/vue';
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

const isPurchase = props.contribution.type === 'purchase';
const isCancelled = computed(() => props.contribution.status === 'cancelled');
const isConfirmed = computed(() => props.contribution.status === 'confirmed');
const showPayment = computed(
    () => !isPurchase && !isCancelled.value && !isConfirmed.value,
);

const amount = computed(() => formatEuro(props.contribution.amount ?? 0));
const giftName = computed(() => props.gift.title ?? 'de spaarpot');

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
            label: 'Op naam van',
            display: props.payment.account_holder,
            value: props.payment.account_holder,
            mono: false,
        },
        {
            key: 'amount',
            label: 'Bedrag',
            display: amount.value,
            value: ((props.contribution.amount ?? 0) / 100)
                .toFixed(2)
                .replace('.', ','),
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
</script>

<template>
    <Head :title="isPurchase ? 'Gereserveerd' : 'Betaalgegevens'" />

    <div class="flex flex-col gap-6">
        <section class="flex flex-col gap-2">
            <template v-if="isCancelled">
                <h1 class="font-display text-3xl leading-tight font-bold">
                    Geannuleerd
                </h1>
                <p>
                    Je {{ isPurchase ? 'reservatie' : 'bijdrage' }} voor
                    {{ giftName }} is geannuleerd.
                </p>
            </template>

            <template v-else>
                <h1
                    class="font-display text-3xl leading-tight font-bold break-words"
                >
                    Bedankt, {{ contribution.name }}
                </h1>
                <p v-if="isPurchase">
                    <strong>{{ gift.title }}</strong> is voor je gereserveerd.
                    Je koopt en geeft het zelf.
                </p>
                <p v-else-if="isConfirmed">
                    Je <strong>{{ amount }}</strong> voor {{ giftName }} is goed
                    aangekomen.
                </p>
                <p v-else>
                    Je geeft <strong>{{ amount }}</strong> voor {{ giftName }}.
                    Je kreeg de gegevens ook per mail.
                </p>
            </template>
        </section>

        <section
            v-if="showPayment && payment.iban"
            class="flex flex-col gap-3 rounded-3xl bg-white p-4 inked"
            aria-labelledby="payment-heading"
        >
            <h2 id="payment-heading" class="font-display text-xl font-bold">
                Overschrijven
            </h2>

            <PaymentQr v-if="payment.qr_svg" :qr-svg="payment.qr_svg" />

            <dl class="flex flex-col divide-y-2 divide-ink/10">
                <div
                    v-for="field in paymentFields"
                    :key="field.key"
                    class="flex items-center justify-between gap-2 py-2"
                >
                    <div class="min-w-0">
                        <dt class="text-sm text-bark">{{ field.label }}</dt>
                        <dd
                            class="text-lg font-bold break-words"
                            :class="field.mono ? 'font-mono' : ''"
                        >
                            {{ field.display }}
                        </dd>
                    </div>
                    <button
                        type="button"
                        class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-cream inked"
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

            <p role="status" class="text-sm font-bold empty:hidden">
                {{ announcement }}
            </p>
        </section>

        <p v-else-if="showPayment" class="rounded-2xl bg-white p-4 inked">
            De ouders bezorgen je hun rekeningnummer. Zet deze mededeling bij je
            overschrijving:
            <span class="font-mono font-bold">{{
                contribution.reference
            }}</span>
        </p>

        <p v-if="showPayment" class="text-sm text-bark">
            Je krijgt een mail zodra je overschrijving binnen is.
        </p>

        <div class="flex flex-wrap items-center justify-between gap-x-4">
            <Link
                :href="GiftListController.view({ giftList: listSlug })"
                class="inline-flex min-h-11 items-center font-bold underline underline-offset-4"
            >
                Terug naar de lijst
            </Link>

            <button
                v-if="cancelUrl"
                type="button"
                class="min-h-11 text-sm font-bold text-red-700 underline underline-offset-4"
                @click="confirmingCancel = true"
            >
                {{ isPurchase ? 'Reservatie annuleren' : 'Bijdrage annuleren' }}
            </button>
        </div>

        <ConfirmDialog
            v-if="cancelUrl"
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
    </div>
</template>
