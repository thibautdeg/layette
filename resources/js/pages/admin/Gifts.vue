<script setup lang="ts">
import { Head, router, useForm, useHttp } from '@inertiajs/vue3';
import {
    ArrowDown,
    ArrowUp,
    Eye,
    EyeOff,
    Pencil,
    Plus,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { ref } from 'vue';
import GiftController from '@/actions/App/Http/Controllers/Admin/GiftController';
import GiftOrderController from '@/actions/App/Http/Controllers/Admin/GiftOrderController';
import GiftPreviewController from '@/actions/App/Http/Controllers/Admin/GiftPreviewController';
import GiftVisibilityController from '@/actions/App/Http/Controllers/Admin/GiftVisibilityController';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { centsToEuroInput, euroInputToCents, formatEuro } from '@/lib/money';

interface GiftInfo {
    id: number;
    title: string;
    description: string | null;
    price: number;
    image_url: string | null;
    shop_url: string | null;
    allows_partial_contributions: boolean;
    allows_purchase: boolean;
    is_hidden: boolean;
    status: string;
    status_label: string;
    pledged: number;
    confirmed: number;
    contribution_count: number;
}

const props = defineProps<{
    gifts: GiftInfo[];
}>();

const dialogOpen = ref(false);
const editingGift = ref<GiftInfo | null>(null);

const form = useForm({
    title: '',
    description: '',
    price: '',
    shop_url: '',
    allows_partial_contributions: true,
    allows_purchase: true,
    image: null as File | null,
    image_url: '',
});

const preview = useHttp({
    url: '',
});

function fetchPreview() {
    preview.post(GiftPreviewController.store.url(), {
        onSuccess: (response: unknown) => {
            const data = response as {
                title: string | null;
                description: string | null;
                image_url: string | null;
                price: number | null;
            };

            form.title = data.title ?? form.title;
            form.description = data.description ?? form.description;
            form.image_url = data.image_url ?? '';
            form.shop_url = preview.url;

            if (data.price !== null) {
                form.price = centsToEuroInput(data.price);
            }
        },
    });
}

function openCreate() {
    editingGift.value = null;
    form.reset();
    form.clearErrors();
    preview.url = '';
    preview.clearErrors();
    dialogOpen.value = true;
}

function openEdit(gift: GiftInfo) {
    editingGift.value = gift;
    form.title = gift.title;
    form.description = gift.description ?? '';
    form.price = centsToEuroInput(gift.price);
    form.shop_url = gift.shop_url ?? '';
    form.allows_partial_contributions = gift.allows_partial_contributions;
    form.allows_purchase = gift.allows_purchase;
    form.image = null;
    form.image_url = '';
    preview.url = '';
    preview.clearErrors();
    form.clearErrors();
    dialogOpen.value = true;
}

function submit() {
    const transformed = form.transform((data) => ({
        title: data.title,
        description: data.description === '' ? null : data.description,
        price: euroInputToCents(data.price),
        shop_url: data.shop_url === '' ? null : data.shop_url,
        allows_partial_contributions: data.allows_partial_contributions,
        allows_purchase: data.allows_purchase,
        ...(data.image
            ? { image: data.image }
            : data.image_url !== ''
              ? { image_url: data.image_url }
              : {}),
    }));

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            dialogOpen.value = false;
        },
    };

    if (editingGift.value) {
        transformed.post(
            GiftController.update.url({ gift: editingGift.value.id }),
            options,
        );
    } else {
        transformed.post(GiftController.store.url(), options);
    }
}

function toggleVisibility(gift: GiftInfo) {
    router.patch(
        GiftVisibilityController.update.url({ gift: gift.id }),
        {},
        { preserveScroll: true },
    );
}

const deleteTarget = ref<GiftInfo | null>(null);
const deleteOpen = ref(false);
const deleting = ref(false);

function askToDestroy(gift: GiftInfo) {
    deleteTarget.value = gift;
    deleteOpen.value = true;
}

function destroy() {
    if (!deleteTarget.value) {
        return;
    }

    router.delete(GiftController.destroy.url({ gift: deleteTarget.value.id }), {
        preserveScroll: true,
        onStart: () => (deleting.value = true),
        onFinish: () => {
            deleting.value = false;
            deleteOpen.value = false;
        },
    });
}

function move(gift: GiftInfo, direction: -1 | 1) {
    const ids = props.gifts.map((item) => item.id);
    const index = ids.indexOf(gift.id);
    const target = index + direction;

    if (target < 0 || target >= ids.length) {
        return;
    }

    [ids[index], ids[target]] = [ids[target], ids[index]];

    router.patch(
        GiftOrderController.update.url(),
        { ids },
        { preserveScroll: true },
    );
}

function onImageChange(event: Event) {
    const input = event.target as HTMLInputElement;
    form.image = input.files?.[0] ?? null;
}
</script>

<template>
    <Head title="Cadeaus" />

    <div class="flex flex-col gap-6 p-4">
        <div class="flex items-center justify-between">
            <Heading
                title="Cadeaus"
                description="Beheer wat er op de lijst staat"
            />
            <Button @click="openCreate">
                <Plus class="size-4" />
                Nieuw cadeau
            </Button>
        </div>

        <p
            v-if="gifts.length === 0"
            class="rounded-md bg-muted p-4 text-sm text-muted-foreground"
        >
            Nog geen cadeaus. Kies ‘Nieuw cadeau’ om het eerste toe te voegen.
        </p>

        <div class="flex flex-col gap-3">
            <Card
                v-for="(gift, index) in gifts"
                :key="gift.id"
                :class="{ 'border-dashed': gift.is_hidden }"
            >
                <CardContent class="flex items-center gap-4 p-4">
                    <div class="flex flex-col gap-1">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :disabled="index === 0"
                            :aria-label="`${gift.title} omhoog verplaatsen`"
                            @click="move(gift, -1)"
                        >
                            <ArrowUp class="size-4" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :disabled="index === gifts.length - 1"
                            :aria-label="`${gift.title} omlaag verplaatsen`"
                            @click="move(gift, 1)"
                        >
                            <ArrowDown class="size-4" aria-hidden="true" />
                        </Button>
                    </div>

                    <img
                        v-if="gift.image_url"
                        :src="gift.image_url"
                        alt=""
                        class="h-16 w-16 shrink-0 rounded-md object-cover"
                    />

                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ gift.title }}</span>
                            <Badge variant="outline">{{
                                gift.status_label
                            }}</Badge>
                            <Badge v-if="gift.is_hidden" variant="secondary">
                                <EyeOff class="size-3" aria-hidden="true" />
                                Verborgen
                            </Badge>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{ formatEuro(gift.price) }}
                            <template v-if="gift.contribution_count > 0">
                                — {{ formatEuro(gift.pledged) }} toegezegd,
                                {{ formatEuro(gift.confirmed) }} ontvangen ({{
                                    gift.contribution_count
                                }}
                                {{
                                    gift.contribution_count === 1
                                        ? 'bijdrage'
                                        : 'bijdragen'
                                }})
                            </template>
                        </p>
                    </div>

                    <div class="flex shrink-0 gap-1">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            :title="
                                gift.is_hidden ? 'Opnieuw tonen' : 'Verbergen'
                            "
                            :aria-label="`${gift.title} ${gift.is_hidden ? 'opnieuw tonen' : 'verbergen'}`"
                            @click="toggleVisibility(gift)"
                        >
                            <Eye
                                v-if="gift.is_hidden"
                                class="size-4"
                                aria-hidden="true"
                            />
                            <EyeOff v-else class="size-4" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            title="Aanpassen"
                            :aria-label="`${gift.title} aanpassen`"
                            @click="openEdit(gift)"
                        >
                            <Pencil class="size-4" aria-hidden="true" />
                        </Button>
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            title="Verwijderen"
                            :aria-label="`${gift.title} verwijderen`"
                            class="text-destructive"
                            @click="askToDestroy(gift)"
                        >
                            <Trash2 class="size-4" aria-hidden="true" />
                        </Button>
                    </div>
                </CardContent>
            </Card>
        </div>
    </div>

    <Dialog v-model:open="dialogOpen">
        <DialogContent class="max-h-[90vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>{{
                    editingGift ? 'Cadeau aanpassen' : 'Nieuw cadeau'
                }}</DialogTitle>
            </DialogHeader>

            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="grid gap-2 rounded-md bg-muted p-3">
                    <Label for="gift-import-url">
                        Invullen via een webshoplink
                    </Label>
                    <div class="flex gap-2">
                        <Input
                            id="gift-import-url"
                            v-model="preview.url"
                            type="url"
                            placeholder="https://www.dreambaby.be/…"
                        />
                        <Button
                            type="button"
                            variant="outline"
                            :disabled="preview.processing || preview.url === ''"
                            @click="fetchPreview"
                        >
                            <Sparkles class="size-4" />
                            {{ preview.processing ? 'Bezig…' : 'Ophalen' }}
                        </Button>
                    </div>
                    <InputError :message="preview.errors.url" />
                    <div
                        v-if="form.image_url"
                        class="flex items-center gap-2 text-sm text-muted-foreground"
                    >
                        <img
                            :src="form.image_url"
                            alt=""
                            class="h-12 w-12 rounded-md object-cover"
                        />
                        Foto gevonden — die slaan we mee op.
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="gift-title">Titel</Label>
                    <Input id="gift-title" v-model="form.title" required />
                    <InputError :message="form.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="gift-description">Korte omschrijving</Label>
                    <textarea
                        id="gift-description"
                        v-model="form.description"
                        rows="2"
                        class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs transition-colors placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                    ></textarea>
                    <InputError :message="form.errors.description" />
                </div>

                <div class="grid gap-2">
                    <Label for="gift-price">Richtprijs (euro)</Label>
                    <Input
                        id="gift-price"
                        v-model="form.price"
                        type="number"
                        step="0.01"
                        min="1"
                        required
                    />
                    <InputError :message="form.errors.price" />
                </div>

                <div class="grid gap-2">
                    <Label for="gift-shop-url">Link naar webshop</Label>
                    <Input
                        id="gift-shop-url"
                        v-model="form.shop_url"
                        type="url"
                        placeholder="https://"
                    />
                    <InputError :message="form.errors.shop_url" />
                </div>

                <div class="grid gap-2">
                    <Label for="gift-image">Foto</Label>
                    <Input
                        id="gift-image"
                        type="file"
                        accept="image/*"
                        @change="onImageChange"
                    />
                    <InputError :message="form.errors.image" />
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        :model-value="form.allows_partial_contributions"
                        @update:model-value="
                            (value: boolean | 'indeterminate') =>
                                (form.allows_partial_contributions =
                                    value === true)
                        "
                    />
                    Gedeeltelijk bijdragen mag
                </label>

                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        :model-value="form.allows_purchase"
                        @update:model-value="
                            (value: boolean | 'indeterminate') =>
                                (form.allows_purchase = value === true)
                        "
                    />
                    Zelf kopen mag
                </label>

                <DialogFooter>
                    <Button type="submit" :disabled="form.processing">
                        {{ editingGift ? 'Bewaren' : 'Toevoegen' }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>

    <ConfirmDialog
        v-model:open="deleteOpen"
        :title="deleteTarget ? `${deleteTarget.title} verwijderen?` : ''"
        :description="
            deleteTarget && deleteTarget.contribution_count > 0
                ? `Ook de ${deleteTarget.contribution_count} bijhorende bijdragen worden verwijderd. Dit kan je niet ongedaan maken.`
                : 'Dit kan je niet ongedaan maken.'
        "
        cancel-label="Nee, bewaren"
        confirm-label="Ja, verwijder het cadeau"
        :processing="deleting"
        @confirm="destroy"
    />
</template>
