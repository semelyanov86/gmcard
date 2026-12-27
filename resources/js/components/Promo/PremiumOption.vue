<script setup lang="ts">
import ToggleSwitch from '@/components/Promo/ToggleSwitch.vue';
import { computed, ref, useId } from 'vue';

const props = defineProps<{
    /** The name for screen readers */
    label: string;
    before: string;
    after: string;
    hint: string;
    max: number;
    /** What the option starts with when it is switched on */
    initial: number;
    isAllowed: boolean;
    error?: string;
}>();

/** Null when the option is off. */
const value = defineModel<number | null>({ required: true });

const inputId = useId();
const lastValue = ref(value.value || props.initial);
const isOn = computed(() => value.value !== null);
/** An option that the plan does not have any more can only be switched off. */
const isLocked = computed(() => !props.isAllowed && !isOn.value);

function toggle(isEnabled: boolean): void {
    if (!isEnabled) {
        lastValue.value = value.value || props.initial;
    }

    value.value = isEnabled ? lastValue.value : null;
}

/** An emptied input is not the same as a switched off option, so the server refuses the zero. */
function enter(event: Event): void {
    value.value = Number((event.target as HTMLInputElement).value);
}
</script>

<template>
    <div class="flex flex-row items-center justify-between gap-4 max-md:flex-col max-md:items-start">
        <div>
            <label :for="inputId" class="all_text flex flex-wrap items-center gap-2 text-base">
                {{ props.before }}
                <input
                    :id="inputId"
                    type="number"
                    min="1"
                    :max="props.max"
                    step="1"
                    :value="value || ''"
                    :disabled="!isOn || !props.isAllowed"
                    class="bg_inp no-spinner w-16 rounded-md border-gray-300 text-center"
                    :class="{ 'cursor-not-allowed opacity-50': !isOn || !props.isAllowed, 'border-red-500': !!props.error }"
                    :aria-invalid="!!props.error"
                    :aria-describedby="`${inputId}-hint`"
                    placeholder="—"
                    @input="enter"
                />
                {{ props.after }}
            </label>
            <p :id="`${inputId}-hint`" class="mt-1 text-sm">
                <span v-if="props.error" data-field-error class="text-red-600">{{ props.error }}</span>
                <span v-else class="text-black/60">{{ props.hint }}</span>
            </p>
        </div>
        <ToggleSwitch :model-value="isOn" :label="props.label" :described-by="`${inputId}-hint`" :disabled="isLocked" @update:model-value="toggle" />
    </div>
</template>

<style scoped>
.no-spinner::-webkit-outer-spin-button,
.no-spinner::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

.no-spinner {
    -moz-appearance: textfield;
}
</style>
