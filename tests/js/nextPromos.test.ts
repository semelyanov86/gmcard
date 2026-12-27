import { useNextPromos } from '@/composables/useNextPromos';
import { App, router } from '@inertiajs/vue3';
import assert from 'node:assert/strict';
import { afterEach, mock, test } from 'node:test';
import { createSSRApp, defineComponent, h } from 'vue';
import { renderToString } from 'vue/server-renderer';

type Listener = (event: { detail: { visit: { async: boolean } } }) => void;

const listeners: Record<string, Listener> = {};

afterEach(() => {
    mock.restoreAll();
});

/** Opens a page of Inertia whose list may have a next portion. */
async function openPage(nextCursor?: string | null) {
    const get = mock.method(router, 'get', () => {});
    mock.method(router, 'on', (type: string, listener: Listener) => {
        listeners[type] = listener;

        return () => {};
    });

    let list!: ReturnType<typeof useNextPromos>;
    const page = defineComponent({
        setup() {
            list = useNextPromos();

            return () => h('div');
        },
    });
    const initialPage = {
        component: 'Category/CategoryPromosPage',
        props: { promos: [], nextCursor },
        url: '/category/5/promos?city=7',
        version: '1',
    };

    await renderToString(createSSRApp({ render: () => h(App, { initialPage, initialComponent: page, resolveComponent: () => page } as never) }));

    return { list, get, fire: (type: 'start' | 'finish', isAsync = false) => listeners[type]({ detail: { visit: { async: isAsync } } }) };
}

test('the next portion continues the list of the opened address', async () => {
    const { list, get } = await openPage('after-12');

    assert.equal(list.hasNext.value, true);
    list.loadNext();

    const [url, data, options] = get.mock.calls[0].arguments as unknown as [string, object, object];
    assert.equal(url, '/category/5/promos?city=7');
    assert.deepEqual(data, { cursor: 'after-12' });
    assert.deepEqual(options, { only: ['promos', 'nextCursor'], preserveState: true, preserveScroll: true, replace: true });
});

test('a list without a next portion asks for nothing', async () => {
    for (const nextCursor of [null, undefined]) {
        const { list, get } = await openPage(nextCursor);

        assert.equal(list.hasNext.value, false);
        list.loadNext();

        assert.equal(get.mock.callCount(), 0);
        mock.restoreAll();
    }
});

test('the next portion waits for a filter that is still loading', async () => {
    const { list, get, fire } = await openPage('after-12');

    fire('start');
    list.loadNext();
    assert.equal(list.isLoading.value, true);
    assert.equal(get.mock.callCount(), 0);

    fire('finish');
    list.loadNext();
    assert.equal(get.mock.callCount(), 1);
});

test('a request in the background does not block the button', async () => {
    const { list, fire } = await openPage('after-12');

    fire('start', true);

    assert.equal(list.isLoading.value, false);
});
