<script setup lang="ts">
import { Plus } from '@lucide/vue';
import { ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    errors: { together_with?: string; message?: string };
}>();

const togetherWith = defineModel<string>('togetherWith', { required: true });
const message = defineModel<string>('message', { required: true });

const open = ref(togetherWith.value !== '' || message.value !== '');

watch(
    () => [props.errors.together_with, props.errors.message],
    ([togetherError, messageError]) => {
        if (togetherError || messageError) {
            open.value = true;
        }
    },
);
</script>

<template>
    <details
        :open="open"
        class="group"
        @toggle="open = ($event.target as HTMLDetailsElement).open"
    >
        <summary
            class="flex min-h-11 cursor-pointer list-none items-center gap-2 font-bold [&::-webkit-details-marker]:hidden"
        >
            <Plus
                class="size-4 transition-transform group-open:rotate-45"
                aria-hidden="true"
            />
            Berichtje of samen geven
        </summary>

        <div class="mt-3 flex flex-col gap-4">
            <div class="grid gap-1.5">
                <Label for="message">Berichtje voor de ouders</Label>
                <textarea
                    id="message"
                    v-model="message"
                    rows="3"
                    maxlength="1000"
                    class="w-full resize-y bg-white px-3 py-2.5 text-base"
                    :aria-invalid="errors.message ? 'true' : undefined"
                    aria-describedby="message-error"
                ></textarea>
                <InputError id="message-error" :message="errors.message" />
            </div>

            <div class="grid gap-1.5">
                <Label for="together-with">Samen met</Label>
                <Input
                    id="together-with"
                    v-model="togetherWith"
                    class="text-base"
                    placeholder="Bijvoorbeeld: oma en opa"
                    :aria-invalid="errors.together_with ? 'true' : undefined"
                    aria-describedby="together-with-error"
                />
                <InputError
                    id="together-with-error"
                    :message="errors.together_with"
                />
            </div>
        </div>
    </details>
</template>
