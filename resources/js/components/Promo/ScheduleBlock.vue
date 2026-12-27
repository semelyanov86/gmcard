<script setup lang="ts">
import Input from '@/components/primitives/Input.vue';
import type { ScheduleModel, WeekdayModel } from '@/types';
import { computed } from 'vue';
import ToggleSwitch from './ToggleSwitch.vue';

const props = defineProps<{
    weekdays: WeekdayModel[];
    modelValue: ScheduleModel;
    /** Validation errors of the whole form, keyed like "schedule.timeRange.start". */
    errors?: Partial<Record<string, string>>;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: ScheduleModel];
}>();

type TimeRange = ScheduleModel['timeRange'];

const switchedOffTimeRange: TimeRange = { enabled: false, start: '00:00', end: '23:59' };

/** Promos saved by a previous release may have an end without a start. */
const startWasLost = props.modelValue.timeRange.enabled && props.modelValue.timeRange.start === null;

const isEnabled = computed({
    get: () => props.modelValue.enabled,
    set: (enabled: boolean) => emit('update:modelValue', { enabled, days: [], timeRange: { ...switchedOffTimeRange } }),
});

const timeRangeEnabled = computed({
    get: () => props.modelValue.timeRange.enabled,
    set: (enabled: boolean) => updateTimeRange({ ...switchedOffTimeRange, enabled }),
});

const startHours = timePart('start', 0);
const startMinutes = timePart('start', 1);
const endHours = timePart('end', 0);
const endMinutes = timePart('end', 1);

const endsNextDay = computed(() => {
    const { start, end } = props.modelValue.timeRange;

    return isCompleteTime(start) && isCompleteTime(end) && end !== '00:00' && start > end;
});

function updateTimeRange(changes: Partial<TimeRange>) {
    emit('update:modelValue', { ...props.modelValue, timeRange: { ...props.modelValue.timeRange, ...changes } });
}

/** Hours (0) or minutes (1) of a bound. A bound with both parts empty is not entered. */
function timePart(bound: 'start' | 'end', index: 0 | 1) {
    return computed({
        get: () => props.modelValue.timeRange[bound]?.split(':')[index] ?? '',
        set: (value: string | number | null) => {
            const parts = (props.modelValue.timeRange[bound] ?? ':').split(':');
            parts[index] = String(value ?? '');
            updateTimeRange({ [bound]: parts.some((part) => part !== '') ? parts.join(':') : null });
        },
    });
}

function isCompleteTime(time: string | null): time is string {
    return /^\d{2}:\d{2}$/.test(time ?? '');
}

function toggleDay(dayCode: string) {
    const days = isDaySelected(dayCode) ? props.modelValue.days.filter((day) => day !== dayCode) : [...props.modelValue.days, dayCode];
    emit('update:modelValue', { ...props.modelValue, days });
}

function isDaySelected(dayCode: string) {
    return props.modelValue.days.includes(dayCode);
}
</script>

<template>
    <div class="mt-8 flex flex-col rounded-2xl bg-white p-8 max-md:p-4">
        <div class="flex flex-row items-start max-md:flex-col max-md:items-start">
            <div class="max-md:mb-4">
                <h3 class="font-bold">Если ваша акция доступна только в определенные дни и часы.</h3>
                <p class="all_text text-black/50">
                    Укажите их, и они появятся на странице акции. Сама акция остаётся на сайте и открывается в любое время, отсчет времени до ее конца
                    не прекращается.
                </p>
            </div>
            <ToggleSwitch v-model="isEnabled" class="ml-10 max-md:ml-0" />
        </div>
        <div v-show="isEnabled" class="mt-5">
            <div class="h-px w-full bg-black/20"></div>
            <div class="mt-5 flex flex-row items-center gap-3 max-md:flex-col max-md:items-start">
                <div class="flex items-center gap-2">
                    <label class="font-bold">Акция доступна в</label>
                </div>
                <ul class="flex flex-wrap items-center gap-2">
                    <li
                        v-for="day in weekdays"
                        :key="day.id"
                        @click="isEnabled ? toggleDay(day.id) : null"
                        class="rounded-md px-3 py-2"
                        :class="[
                            !isEnabled ? 'cursor-not-allowed opacity-50' : 'cursor-pointer',
                            isDaySelected(day.id) ? 'bg-blue-500 text-white' : 'bg-slate-100 hover:bg-blue-200',
                        ]"
                    >
                        {{ day.label }}
                    </li>
                </ul>
            </div>
            <div class="mt-5 flex flex-row items-center gap-3 max-md:flex-col max-md:items-start">
                <div class="flex items-center gap-2">
                    <input
                        v-model="timeRangeEnabled"
                        type="checkbox"
                        :disabled="!isEnabled"
                        class="rounded-md"
                        :class="{ 'cursor-not-allowed opacity-50': !isEnabled }"
                    />
                    <label class="font-bold" :class="{ 'opacity-50': !isEnabled }">Акция доступна с</label>
                </div>
                <div v-if="timeRangeEnabled" class="flex items-center gap-3">
                    <div class="flex items-center gap-2">
                        <Input
                            id="schedule-start"
                            v-model="startHours"
                            type="text"
                            :disabled="!isEnabled || !timeRangeEnabled"
                            placeholder="00"
                            maxlength="2"
                            class="w-11"
                        />
                        <span>:</span>
                        <Input
                            v-model="startMinutes"
                            type="text"
                            :disabled="!isEnabled || !timeRangeEnabled"
                            placeholder="00"
                            maxlength="2"
                            class="w-11"
                        />
                    </div>
                    <span>- до</span>
                    <div class="flex items-center gap-2">
                        <Input
                            id="schedule-end"
                            v-model="endHours"
                            type="text"
                            :disabled="!isEnabled || !timeRangeEnabled"
                            placeholder="00"
                            maxlength="2"
                            class="w-11"
                        />
                        <span>:</span>
                        <Input
                            v-model="endMinutes"
                            type="text"
                            :disabled="!isEnabled || !timeRangeEnabled"
                            placeholder="00"
                            maxlength="2"
                            class="w-11"
                        />
                    </div>
                </div>
            </div>
            <template v-if="timeRangeEnabled">
                <p v-if="startWasLost && !modelValue.timeRange.start" class="mt-2 text-sm text-amber-700">
                    Время начала этой акции не сохранилось, известно только окончание. Укажите начало заново или отключите часы.
                </p>
                <p v-if="endsNextDay" class="mt-2 text-sm text-black/50">Акция действует до {{ modelValue.timeRange.end }} следующего дня.</p>
                <p v-if="errors?.['schedule.timeRange.start']" data-field-error="schedule-start" class="mt-2 text-sm text-red-600">
                    {{ errors['schedule.timeRange.start'] }}
                </p>
                <p v-if="errors?.['schedule.timeRange.end']" data-field-error="schedule-end" class="mt-2 text-sm text-red-600">
                    {{ errors['schedule.timeRange.end'] }}
                </p>
            </template>
        </div>
    </div>
</template>
