<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import SocialLoginButtons from '@/components/SocialLoginButtons.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Aanmelden',
        description: 'Meld je aan met het account van de geboortelijst',
    },
});

const props = defineProps<{
    status?: string;
    canResetPassword: boolean;
    intent?: string | null;
}>();

const registerUrl = props.intent
    ? register({ query: { bedoeling: props.intent } })
    : register();
</script>

<template>
    <Head title="Aanmelden" />

    <div
        v-if="intent === 'opvolgen'"
        class="mb-4 rounded-2xl bg-cream p-3 text-sm font-semibold inked"
    >
        Meld je aan om je eigen bijdragen te bekijken en op te volgen.
    </div>

    <div
        v-if="status"
        class="mb-4 rounded-2xl bg-mint p-3 text-center text-sm font-bold text-ink inked"
    >
        {{ status }}
    </div>

    <PasskeyVerify />

    <SocialLoginButtons class="mb-6" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label for="email">Mailadres</Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    autocomplete="email"
                    placeholder="jij@voorbeeld.be"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <div class="flex items-center justify-between">
                    <Label for="password">Wachtwoord</Label>
                    <TextLink
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm"
                    >
                        Wachtwoord vergeten?
                    </TextLink>
                </div>
                <PasswordInput
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="Wachtwoord"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center justify-between">
                <Label for="remember" class="flex items-center space-x-3">
                    <Checkbox id="remember" name="remember" />
                    <span>Aangemeld blijven</span>
                </Label>
            </div>

            <Button
                type="submit"
                class="mt-4 w-full"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Aanmelden
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Nog geen account?
            <TextLink :href="registerUrl">Maak er een in een minuutje</TextLink>
        </div>
    </Form>
</template>
