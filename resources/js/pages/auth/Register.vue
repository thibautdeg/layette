<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SocialLoginButtons from '@/components/SocialLoginButtons.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

const props = defineProps<{
    passwordRules: string;
    intent?: string | null;
}>();

defineOptions({
    layout: {
        title: 'Account aanmaken',
        description:
            'In een minuutje klaar, en je hoeft het maar één keer te doen',
    },
});

const loginUrl = props.intent
    ? login({ query: { bedoeling: props.intent } })
    : login();
</script>

<template>
    <Head title="Account aanmaken" />

    <div class="mb-4 rounded-2xl bg-cream p-3 text-sm font-semibold inked">
        Met een account vind je al je bijdragen op één plek terug. Je naam en
        mailadres worden alleen daarvoor gebruikt. Geven kan ook zonder account.
    </div>

    <SocialLoginButtons class="mb-6" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="name">Je naam</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    autofocus
                    autocomplete="name"
                    name="name"
                    placeholder="Voornaam en naam"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Mailadres</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    name="email"
                    placeholder="jij@voorbeeld.be"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Wachtwoord</Label>
                <PasswordInput
                    id="password"
                    required
                    autocomplete="new-password"
                    name="password"
                    placeholder="Wachtwoord"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Herhaal je wachtwoord</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Herhaal je wachtwoord"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Account aanmaken
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Heb je al een account?
            <TextLink :href="loginUrl" class="underline underline-offset-4"
                >Meld je aan</TextLink
            >
        </div>
    </Form>
</template>
