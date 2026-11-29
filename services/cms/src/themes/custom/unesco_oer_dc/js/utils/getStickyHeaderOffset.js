/** @module utils/getStickyHeaderOffset */

const HEADER_SELECTOR = '.c-page-header';

/**
 * Visible sticky/fixed header offset from the top of the viewport.
 *
 * Includes Drupal admin toolbar displace when present.
 *
 * @param {string} [selector] - Sticky header selector.
 * @returns {number}
 */
export default function getStickyHeaderOffset(selector = HEADER_SELECTOR) {
    const header = document.querySelector(selector);
    const headerHeight = header ? header.getBoundingClientRect().height : 0;

    let displaceTop = 0;
    if (typeof Drupal !== 'undefined' && Drupal.displace?.offsets?.top != null) {
        displaceTop = Number(Drupal.displace.offsets.top) || 0;
    } else {
        displaceTop =
            parseFloat(
                getComputedStyle(document.documentElement).getPropertyValue(
                    '--drupal-displace-offset-top',
                ),
            ) || 0;
    }

    // If the sticky header already sits below the toolbar via CSS `top`,
    // height alone is enough; otherwise add displace.
    if (header) {
        const top = parseFloat(getComputedStyle(header).top) || 0;
        if (top > 0) {
            return headerHeight + top;
        }
    }

    return headerHeight + displaceTop;
}
