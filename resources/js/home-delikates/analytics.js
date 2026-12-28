const noop = Object.freeze({
    track() {},
});

/**
 * Deliberately provider-free in the first MVP. A future Umami integration can
 * replace this object without coupling storefront components to window.umami.
 */
export const analytics = noop;
