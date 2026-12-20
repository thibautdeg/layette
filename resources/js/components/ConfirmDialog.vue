<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        confirmLabel: string;
        cancelLabel?: string;
        processing?: boolean;
        playful?: boolean;
    }>(),
    {
        description: undefined,
        cancelLabel: 'Nee, behouden',
        processing: false,
        playful: false,
    },
);

const open = defineModel<boolean>('open', { required: true });

const emit = defineEmits<{
    confirm: [];
}>();
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            :show-close-button="false"
            :class="
                playful ? 'public-theme rounded-3xl bg-white font-baby' : ''
            "
        >
            <DialogHeader>
                <DialogTitle
                    :class="playful ? 'font-display text-2xl font-bold' : ''"
                >
                    {{ title }}
                </DialogTitle>
                <DialogDescription
                    v-if="description"
                    :class="playful ? 'text-base font-medium text-ink' : ''"
                >
                    {{ description }}
                </DialogDescription>
            </DialogHeader>
            <DialogFooter class="gap-3">
                <Button variant="outline" class="h-11" @click="open = false">
                    {{ cancelLabel }}
                </Button>
                <Button
                    variant="destructive"
                    class="h-11"
                    :disabled="processing"
                    @click="emit('confirm')"
                >
                    {{ confirmLabel }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
