import { formatTimeLeft, useCountdown } from '@/composables/useCountdown';
import { usePhotoUrls } from '@/composables/usePhotoUrls';
import { usePromoCode } from '@/composables/usePromoCode';
import { photoPathUrl } from '@/lib/promoGallery';
import type { PromoPhoto } from '@/types/promo/PromoPhoto';
import assert from 'node:assert/strict';
import { afterEach, beforeEach, mock, test } from 'node:test';
import { effectScope, nextTick, ref, type EffectScope } from 'vue';

const SECOND = 1000;
const DAY = 86400 * SECOND;

let scope: EffectScope;

beforeEach(() => {
    scope = effectScope();
});

afterEach(() => {
    scope.stop();
    mock.timers.reset();
    mock.restoreAll();
    Reflect.deleteProperty(globalThis, 'window');
    Reflect.deleteProperty(globalThis, 'document');
});

function countTo(end: () => string | null) {
    return scope.run(() => useCountdown(end))!;
}

test('the time left keeps whole days and counts a started second as a whole one', () => {
    assert.equal(formatTimeLeft(45 * DAY + 3 * 3600 * SECOND + 4 * 60 * SECOND + 5 * SECOND), '45 дн. 03:04:05');
    assert.equal(formatTimeLeft(1), '0 дн. 00:00:01');
    assert.equal(formatTimeLeft(DAY - 1), '1 дн. 00:00:00');
    assert.equal(formatTimeLeft(0), '0 дн. 00:00:00');
});

test('the countdown stops exactly at the end in any time zone', () => {
    mock.timers.enable({ apis: ['Date', 'setInterval'], now: Date.parse('2027-01-01T11:59:58Z') });
    const stop = mock.method(globalThis, 'clearInterval');
    const { timeLeft, isOver } = countTo(() => '2027-01-01T15:00:00+03:00');

    assert.equal(timeLeft.value, '0 дн. 00:00:02');
    mock.timers.tick(SECOND);
    assert.equal(timeLeft.value, '0 дн. 00:00:01');
    assert.equal(isOver.value, false);

    const stoppedBefore = stop.mock.callCount();
    mock.timers.tick(SECOND);
    assert.equal(isOver.value, true);
    assert.equal(timeLeft.value, '0 дн. 00:00:00');
    assert.equal(stop.mock.callCount(), stoppedBefore + 1);

    mock.timers.tick(10 * SECOND);
    assert.equal(timeLeft.value, '0 дн. 00:00:00');
    assert.equal(stop.mock.callCount(), stoppedBefore + 1);
});

test('nothing is counted and nothing ends without a valid end', () => {
    mock.timers.enable({ apis: ['Date', 'setInterval'], now: Date.parse('2027-01-01T12:00:00Z') });

    for (const end of [null, '', 'not a date']) {
        const { timeLeft, isOver } = countTo(() => end);
        assert.equal(timeLeft.value, null);
        assert.equal(isOver.value, false);
    }
});

test('the countdown follows another promo and stops with its page', async () => {
    mock.timers.enable({ apis: ['Date', 'setInterval'], now: Date.parse('2027-01-01T12:00:00Z') });
    const end = ref<string | null>('2027-01-01T11:00:00Z');
    const { timeLeft, isOver } = countTo(() => end.value);
    assert.equal(isOver.value, true);

    end.value = '2027-01-01T12:00:10Z';
    await nextTick();
    mock.timers.tick(SECOND);
    assert.equal(timeLeft.value, '0 дн. 00:00:09');

    scope.stop();
    const stopped = timeLeft.value;
    mock.timers.tick(5 * SECOND);
    assert.equal(timeLeft.value, stopped);
});

interface Browser {
    /** What the clipboard does with a text. Undefined on a page without HTTPS. */
    writeText?: (text: string) => Promise<void>;
    canCopySelection?: boolean;
    canOpenTabs?: boolean;
}

/** The parts of a browser that the promo code needs. */
function openBrowser({ writeText, canCopySelection = false, canOpenTabs = true }: Browser) {
    const tab = { opener: 'the promo page' as unknown };
    const selection = { selectAllChildren: mock.fn(), removeAllRanges: mock.fn() };
    const open = mock.fn<Window['open']>(() => (canOpenTabs ? (tab as Window) : null));

    mock.getter(globalThis, 'navigator', () => ({ clipboard: writeText && { writeText } }));
    Object.assign(globalThis, { window: { getSelection: () => selection, open }, document: { execCommand: () => canCopySelection } });

    return { tab, selection, open };
}

const codeElement = {} as HTMLElement;
const denied = () => Promise.reject(new Error('Denied'));

test('copying only copies', async () => {
    const writeText = mock.fn(() => Promise.resolve());
    const { open } = openBrowser({ writeText });
    const { result, copy } = usePromoCode();

    await copy('CODE', codeElement);

    assert.deepEqual(writeText.mock.calls[0].arguments, ['CODE']);
    assert.equal(result.value, 'copied');
    assert.equal(open.mock.callCount(), 0);
});

test('copying and opening the site leaves the promo page open', async () => {
    const { tab, open } = openBrowser({ writeText: () => Promise.resolve() });
    const { result, copyAndOpen } = usePromoCode();

    await copyAndOpen('CODE', codeElement, 'https://shop.example');

    assert.deepEqual(open.mock.calls[0].arguments, ['https://shop.example', '_blank']);
    assert.equal(tab.opener, null);
    assert.equal(result.value, 'opened');
});

test('a blocked tab is not reported as opened', async () => {
    openBrowser({ writeText: () => Promise.resolve(), canOpenTabs: false });
    const { result, copyAndOpen } = usePromoCode();

    await copyAndOpen('CODE', codeElement, 'https://shop.example');

    assert.equal(result.value, 'blocked');
});

test('without the access to the clipboard the selected code is copied', async () => {
    for (const writeText of [undefined, denied]) {
        const { selection } = openBrowser({ writeText, canCopySelection: true });
        const { result, copy } = usePromoCode();

        await copy('CODE', codeElement);

        assert.equal(result.value, 'copied');
        assert.equal(selection.removeAllRanges.mock.callCount(), 1);
    }
});

test('a refused copying leaves the visitor on the page with the selected code', async () => {
    const { selection, open } = openBrowser({ writeText: denied });
    const { result, copyAndOpen } = usePromoCode();

    await copyAndOpen('CODE', codeElement, 'https://shop.example');

    assert.equal(result.value, 'failed');
    assert.equal(open.mock.callCount(), 0);
    assert.equal(selection.selectAllChildren.mock.callCount(), 1);
    assert.equal(selection.removeAllRanges.mock.callCount(), 0);
});

test('temporary addresses of photos live as long as their files are shown', async () => {
    let number = 0;
    mock.method(URL, 'createObjectURL', () => `blob:${++number}`);
    const revoke = mock.method(URL, 'revokeObjectURL', () => {});
    const revoked = () => revoke.mock.calls.map((call) => call.arguments[0]);
    const [first, second] = ['first.jpg', 'second.jpg'].map((name) => ({ file: new File([name], name) }));
    const photos = ref<PromoPhoto[]>([]);
    const urls = scope.run(() => usePhotoUrls(() => photos.value))!;

    photos.value = [first, { path: 'promos/stored.jpg' }, second] as PromoPhoto[];
    assert.deepEqual(urls.value, ['blob:1', '/storage/promos/stored.jpg', 'blob:2']);
    // The preview gives them to the page of the promo, which gets paths from the server.
    assert.deepEqual(urls.value.map(photoPathUrl), urls.value);

    photos.value = [second] as PromoPhoto[];
    await nextTick();
    assert.deepEqual(urls.value, ['blob:2']);
    assert.deepEqual(revoked(), ['blob:1']);

    scope.stop();
    assert.deepEqual(revoked(), ['blob:1', 'blob:2']);
});
