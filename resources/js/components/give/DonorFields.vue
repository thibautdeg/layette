<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    mailPurpose: string;
    errors: { name?: string; email?: string };
}>();

const name = defineModel<string>('name', { required: true });
const email = defineModel<string>('email', { required: true });
</script>

<template>
    <div class="rounded-3xl bg-white p-4.5 chunky">
        <fieldset class="flex flex-col gap-5">
            <legend class="mb-5 font-display text-xl font-semibold">
                Van wie komt het?
            </legend>

            <div class="grid gap-2">
                <Label for="donor-name">Je naam</Label>
                <Input
                    id="donor-name"
                    v-model="name"
                    class="text-base"
                    autocomplete="name"
                    required
                    :aria-invalid="errors.name ? 'true' : undefined"
                    aria-describedby="donor-name-error"
                />
                <InputError id="donor-name-error" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="donor-email">Je mailadres</Label>
                <Input
                    id="donor-email"
                    v-model="email"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    class="text-base"
                    required
                    :aria-invalid="errors.email ? 'true' : undefined"
                    aria-describedby="donor-email-hint donor-email-error"
                />
                <p id="donor-email-hint" class="text-sm text-bark">
                    {{ mailPurpose }} Je adres wordt nergens anders voor
                    gebruikt.
                </p>
                <InputError id="donor-email-error" :message="errors.email" />
            </div>
        </fieldset>
    </div>
</template>
