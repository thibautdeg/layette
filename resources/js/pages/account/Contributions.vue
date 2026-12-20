<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AccountContributionController from '@/actions/App/Http/Controllers/AccountContributionController';
import ContributionInstructionController from '@/actions/App/Http/Controllers/ContributionInstructionController';
import GiftListController from '@/actions/App/Http/Controllers/GiftListController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InputError from '@/components/InputError.vue';
import PaymentQr from '@/components/PaymentQr.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatEuro } from '@/lib/money';

interface ContributionInfo {
    id: number;
    reference: string;
    type: string;
    type_label: string;
    amount: number | null;
    message: string | null;
    together_with: string | null;
    status: string;
    status_label: string;
    is_editable: boolean;
    created_at: string | null;
    gift: { title: string; is_full: boolean };
    qr_svg: string | null;
}

defineProps<{
    contributions: ContributionInfo[];
    payment: {
        iban: string | null;
        account_holder: string | null;
    };
    listSlug: string;
}>();

const editing = ref<ContributionInfo | null>(null);

const editForm = useForm({
    message: '',
    together_with: '',
});

function openEdit(contribution: ContributionInfo) {
    editing.value = contribution;
    editForm.message = contribution.message ?? '';
    editForm.together_with = contribution.together_with ?? '';
    editForm.clearErrors();
}

function submitEdit() {
    if (!editing.value) {
        return;
    }

    editForm
        .transform((data) => ({
            message: data.message === '' ? null : data.message,
            together_with:
                data.together_with === '' ? null : data.together_with,
        }))
        .patch(
            AccountContributionController.update.url({
                contribution: editing.value.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => {
                    editing.value = null;
                },
            },
        );
}

const cancelTarget = ref<ContributionInfo | null>(null);
const cancelOpen = ref(false);
const cancelling = ref(false);

function askToCancel(contribution: ContributionInfo) {
    cancelTarget.value = contribution;
    cancelOpen.value = true;
}

function cancelContribution() {
    if (!cancelTarget.value) {
        return;
    }

    router.delete(
        AccountContributionController.destroy.url({
            contribution: cancelTarget.value.id,
        }),
        {
            preserveScroll: true,
            onStart: () => (cancelling.value = true),
            onFinish: () => {
                cancelling.value = false;
                cancelOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Mijn bijdragen" />

    <div
        v-if="contributions.length === 0"
        class="rounded-3xl border-dashed bg-white p-6 text-center font-semibold inked"
    >
        <p>Je hebt nog niets gegeven of gereserveerd.</p>
        <Button as-child class="mt-4 rounded-full font-bold">
            <Link :href="GiftListController.view({ giftList: listSlug })">
                Bekijk de cadeaus
            </Link>
        </Button>
    </div>

    <div class="flex flex-col gap-4">
        <Card
            v-for="contribution in contributions"
            :key="contribution.id"
            class="bg-white"
        >
            <CardHeader class="pb-2">
                <div class="flex items-start justify-between gap-2">
                    <CardTitle class="font-display text-lg font-semibold">{{
                        contribution.gift.title
                    }}</CardTitle>
                    <Badge
                        class="shrink-0"
                        :class="
                            {
                                confirmed: 'bg-lime',
                                pending: 'bg-sun',
                                cancelled: 'bg-sand',
                            }[contribution.status] ?? 'bg-white'
                        "
                    >
                        {{ contribution.status_label }}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent class="flex flex-col gap-3 text-sm">
                <div
                    class="flex flex-wrap gap-x-6 gap-y-1 text-muted-foreground"
                >
                    <span>{{ contribution.type_label }}</span>
                    <span v-if="contribution.together_with"
                        >samen met {{ contribution.together_with }}</span
                    >
                    <span
                        v-if="contribution.amount !== null"
                        class="font-medium text-foreground"
                    >
                        {{ formatEuro(contribution.amount) }}
                    </span>
                    <span v-if="contribution.created_at">{{
                        contribution.created_at
                    }}</span>
                    <span
                        v-if="contribution.gift.is_full"
                        class="text-foreground"
                        >Cadeau intussen volzet 🎉</span
                    >
                </div>

                <p
                    v-if="contribution.message"
                    class="rounded-2xl bg-cream p-3 font-semibold italic"
                >
                    "{{ contribution.message }}"
                </p>

                <div
                    v-if="
                        contribution.status === 'pending' &&
                        contribution.type === 'contribution'
                    "
                    class="rounded-2xl bg-cream p-3 inked"
                >
                    <p class="mb-1 font-display text-base font-semibold">
                        Nog over te schrijven
                    </p>

                    <PaymentQr
                        v-if="contribution.qr_svg"
                        :qr-svg="contribution.qr_svg"
                        class="my-3"
                    >
                        <template #fallback>
                            Liever zelf overtypen? Alle gegevens staan bij de
                            betaalinstructies hieronder.
                        </template>
                    </PaymentQr>

                    <p class="text-muted-foreground">
                        Referentie:
                        <span class="font-mono font-medium text-foreground">{{
                            contribution.reference
                        }}</span>
                    </p>
                    <p v-if="payment.iban" class="text-muted-foreground">
                        Rekening:
                        <span class="font-mono text-foreground">{{
                            payment.iban
                        }}</span>
                        <template v-if="payment.account_holder">
                            ({{ payment.account_holder }})</template
                        >
                    </p>
                    <Link
                        :href="
                            ContributionInstructionController.view({
                                contribution: contribution.reference,
                            })
                        "
                        class="mt-1 inline-block underline underline-offset-4"
                    >
                        Alle betaalinstructies
                    </Link>
                </div>

                <div v-if="contribution.is_editable" class="flex gap-2">
                    <Dialog
                        :open="editing?.id === contribution.id"
                        @update:open="
                            (open: boolean) => {
                                if (!open) editing = null;
                            }
                        "
                    >
                        <DialogTrigger as-child>
                            <Button
                                variant="outline"
                                size="sm"
                                @click="openEdit(contribution)"
                                >Aanpassen</Button
                            >
                        </DialogTrigger>
                        <DialogContent
                            class="public-theme rounded-3xl bg-white font-baby"
                        >
                            <DialogHeader>
                                <DialogTitle>Bijdrage aanpassen</DialogTitle>
                                <DialogDescription>
                                    Dit kan zolang de ouders je bijdrage nog
                                    niet bevestigd hebben.
                                </DialogDescription>
                            </DialogHeader>
                            <form
                                class="flex flex-col gap-4"
                                @submit.prevent="submitEdit"
                            >
                                <div class="grid gap-2">
                                    <Label for="edit-together-with"
                                        >Samen met (optioneel)</Label
                                    >
                                    <Input
                                        id="edit-together-with"
                                        v-model="editForm.together_with"
                                        class="text-base"
                                        placeholder="Bijvoorbeeld: oma en opa"
                                    />
                                    <InputError
                                        :message="editForm.errors.together_with"
                                    />
                                </div>
                                <div class="grid gap-2">
                                    <Label for="edit-message"
                                        >Een woordje voor de ouders
                                        (optioneel)</Label
                                    >
                                    <textarea
                                        id="edit-message"
                                        v-model="editForm.message"
                                        rows="3"
                                        maxlength="1000"
                                        class="w-full resize-y bg-cream px-3 py-2.5 text-base"
                                    ></textarea>
                                    <InputError
                                        :message="editForm.errors.message"
                                    />
                                </div>
                                <DialogFooter>
                                    <Button
                                        type="submit"
                                        :disabled="editForm.processing"
                                        >Wijzigingen bewaren</Button
                                    >
                                </DialogFooter>
                            </form>
                        </DialogContent>
                    </Dialog>

                    <Button
                        variant="ghost"
                        size="sm"
                        class="text-red-700 underline-offset-4 hover:underline"
                        @click="askToCancel(contribution)"
                    >
                        {{
                            contribution.type === 'purchase'
                                ? 'Reservatie annuleren'
                                : 'Bijdrage annuleren'
                        }}
                    </Button>
                </div>
            </CardContent>
        </Card>
    </div>

    <ConfirmDialog
        v-model:open="cancelOpen"
        playful
        :title="
            cancelTarget?.type === 'purchase'
                ? 'Je reservatie annuleren?'
                : 'Je bijdrage annuleren?'
        "
        :description="
            cancelTarget
                ? `Voor ${cancelTarget.gift.title}. Dit kan je niet ongedaan maken.`
                : undefined
        "
        :confirm-label="
            cancelTarget?.type === 'purchase'
                ? 'Ja, annuleer mijn reservatie'
                : 'Ja, annuleer mijn bijdrage'
        "
        :processing="cancelling"
        @confirm="cancelContribution"
    />
</template>
