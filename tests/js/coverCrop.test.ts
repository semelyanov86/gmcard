import { hasEnoughPixels, MIN_CROP_HEIGHT, MIN_CROP_WIDTH } from '@/lib/coverCrop';
import assert from 'node:assert/strict';
import { test } from 'node:test';

test('the frame is measured in the pixels of the photo and not of the screen', () => {
    // A photo of 1600 pixels takes 339 pixels on a phone and 568 on a computer.
    assert.equal(hasEnoughPixels(149, 339 / 1600), true);
    assert.equal(hasEnoughPixels(50, 339 / 1600), false);

    // A small photo is stretched to the same place on the screen.
    assert.equal(hasEnoughPixels(270, 568 / 300), false);
});

test('the smallest part has the shape of the cover', () => {
    assert.deepEqual([MIN_CROP_WIDTH, MIN_CROP_HEIGHT], [533, 260]);
    assert.equal(hasEnoughPixels(260, 1), true);
    assert.equal(hasEnoughPixels(259.9, 1), false);
});
