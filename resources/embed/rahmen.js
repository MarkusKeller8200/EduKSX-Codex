/* Seite im iFrame: meldet der Website der Gemeinde ihre Höhe ({cxHoehe: Zahl}), damit kein zweiter Rollbalken entsteht. */
(() => {
    'use strict';
    let zuletzt = 0;
    new ResizeObserver(() => {
        const hoehe = Math.ceil(document.body.getBoundingClientRect().height);
        if (hoehe !== zuletzt && window.parent !== window) {
            zuletzt = hoehe;
            window.parent.postMessage({ cxHoehe: hoehe }, '*');
        }
    }).observe(document.body);
})();
