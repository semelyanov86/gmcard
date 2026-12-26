import { tryOnMounted, tryOnScopeDispose } from '@vueuse/core';
import { computed, ref, watch } from 'vue';

const SECOND = 1000;

/** For example "4 дн. 02:59:49". A started second counts as a whole one, so zero is shown only at the end. */
export function formatTimeLeft(milliseconds: number): string {
    const seconds = Math.ceil(milliseconds / SECOND);
    const clock = [Math.floor(seconds / 3600) % 24, Math.floor(seconds / 60) % 60, seconds % 60];

    return `${Math.floor(seconds / 86400)} дн. ${clock.map((part) => String(part).padStart(2, '0')).join(':')}`;
}

/**
 * Counts down to a moment and stops there. The server sends the moment with its offset, so the time zone of
 * the visitor does not matter. Without a valid moment there is nothing to count and nothing ends.
 */
export function useCountdown(end: () => string | null) {
    const now = ref(Date.now());
    const endsAt = computed(() => Date.parse(end() ?? ''));
    const millisecondsLeft = computed(() => (Number.isNaN(endsAt.value) ? null : Math.max(0, endsAt.value - now.value)));
    let timer: ReturnType<typeof setInterval> | undefined;

    function stop(): void {
        clearInterval(timer);
        timer = undefined;
    }

    function tick(): void {
        now.value = Date.now();

        if (!millisecondsLeft.value) {
            stop();
        }
    }

    function start(): void {
        stop();
        timer = setInterval(tick, SECOND);
        tick();
    }

    tryOnMounted(start);
    watch(endsAt, start);
    tryOnScopeDispose(stop);

    return {
        /** Null when the end is not known. */
        timeLeft: computed(() => (millisecondsLeft.value === null ? null : formatTimeLeft(millisecondsLeft.value))),
        isOver: computed(() => millisecondsLeft.value === 0),
    };
}
