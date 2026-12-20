<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

defineProps<{
    togetherHint: string;
    errors: { together_with?: string; message?: string };
}>();

const togetherWith = defineModel<string>('togetherWith', { required: true });
const message = defineModel<string>('message', { required: true });
</script>

<template>
    <div class="flex flex-col gap-5 rounded-3xl bg-white p-4.5 chunky">
        <div class="grid gap-2">
            <Label for="together-with">Samen met (optioneel)</Label>
            <Input
                id="together-with"
                v-model="togetherWith"
                class="text-base"
                placeholder="Bijvoorbeeld: oma en opa"
                :aria-invalid="errors.together_with ? 'true' : undefined"
                aria-describedby="together-with-hint together-with-error"
            />
            <p id="together-with-hint" class="text-sm text-bark">
                {{ togetherHint }}
            </p>
            <InputError
                id="together-with-error"
                :message="errors.together_with"
            />
        </div>

        <div class="grid gap-2">
            <Label for="message">Een woordje voor de ouders (optioneel)</Label>
            <textarea
                id="message"
                v-model="message"
                rows="3"
                maxlength="1000"
                class="w-full resize-y bg-cream px-3 py-2.5 text-base"
                :aria-invalid="errors.message ? 'true' : undefined"
                aria-describedby="message-hint message-error"
            ></textarea>
            <p id="message-hint" class="text-sm text-bark">
                Alleen de ouders lezen dit.
            </p>
            <InputError id="message-error" :message="errors.message" />
        </div>
    </div>
</template>
