import { useSocialLinks } from '@/composables/useSocialLinks';
import { socialLinkHref } from '@/lib/socialLinks';
import assert from 'node:assert/strict';
import { test } from 'node:test';

function openLinks(initial: Record<string, string[]>) {
    const published: Record<string, string[]>[] = [];

    return { ...useSocialLinks(['web', 'vk'], initial, (links) => published.push(links)), published };
}

test('a second link of a network can be added, entered and removed', () => {
    const { inputs, addLink, updateLink, removeLink, published } = openLinks({ vk: ['https://vk.com/a'] });

    addLink('vk');
    assert.deepEqual(inputs.value.vk, ['https://vk.com/a', '']);
    assert.deepEqual(published.at(-1), { web: [], vk: ['https://vk.com/a'] });

    updateLink('vk', 1, 'https://vk.com/b');
    assert.deepEqual(published.at(-1), { web: [], vk: ['https://vk.com/a', 'https://vk.com/b'] });

    removeLink('vk', 0);
    assert.deepEqual(inputs.value.vk, ['https://vk.com/b']);
    assert.deepEqual(published.at(-1), { web: [], vk: ['https://vk.com/b'] });
});

test('a network without links keeps one empty input that is not sent', () => {
    const { inputs, removeLink, clearLinks, published } = openLinks({ web: ['https://example.com'], vk: [] });

    assert.deepEqual(inputs.value.vk, ['']);

    removeLink('web', 0);
    clearLinks('vk');

    assert.deepEqual(inputs.value, { web: [''], vk: [''] });
    assert.deepEqual(published.at(-1), { web: [], vk: [] });
});

test('a mailbox opens a letter and every other link opens as it is', () => {
    assert.equal(socialLinkHref('email', 'shop@example.com'), 'mailto:shop@example.com');
    assert.equal(socialLinkHref('email', 'mailto:shop@example.com'), 'mailto:shop@example.com');
    assert.equal(socialLinkHref('email', 'https://example.com/feedback'), 'https://example.com/feedback');
    assert.equal(socialLinkHref('vk', 'https://vk.com/shop'), 'https://vk.com/shop');
});
