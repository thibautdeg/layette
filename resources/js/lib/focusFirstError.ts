import { nextTick } from 'vue';

export function focusFirstError(): void {
    nextTick(() => {
        document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus();
    });
}
