/** The cover is saved in this size, whatever part of the photo is chosen. */
export const COVER_WIDTH = 1200;
export const COVER_HEIGHT = 585;

/** A smaller part of the photo would look blurred in the size of the cover. */
export const MIN_CROP_HEIGHT = 260;
export const MIN_CROP_WIDTH = Math.round((MIN_CROP_HEIGHT * COVER_WIDTH) / COVER_HEIGHT);

/**
 * Whether the chosen part has enough pixels of the photo itself. On a phone the photo is shown much smaller than it
 * is, so the size of the frame on the screen tells nothing.
 *
 * @param frameHeight Height of the frame on the screen
 * @param scale How many pixels of the screen one pixel of the photo takes
 */
export function hasEnoughPixels(frameHeight: number, scale: number): boolean {
    return frameHeight / scale >= MIN_CROP_HEIGHT;
}
