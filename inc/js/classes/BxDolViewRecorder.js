/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Records views of what the page showed, after the page rendered and in batches: no view is written while a page
 * or a feed renders. An element marked `data-bx-view-s` (view system), `data-bx-view-o` (object id) and
 * `data-bx-view-k` (the key the server gave this viewer for it) is a view:
 * - with `data-bx-view-page="1"` (the page's own content) at once;
 * - otherwise (a feed card) once half of it (or half of the screen, for a tall one) has been on screen for a second.
 * Views go to view.php?action=Record, up to 50 per request, a few seconds after the first one waiting, and when
 * the page is hidden. The server counts each person once per object per period.
 */
var oBxDolViewRecorder = oBxDolViewRecorder || (function() {
    var DWELL_MS = 1000;
    var VISIBLE_RATIO = 0.5;
    var FLUSH_MS = 3000;
    var BATCH_MAX = 50;
    var ATTR = 'data-bx-view-k';

    var aQueue = [];
    var oSent = {};
    var oTimers = {};
    var iFlushTimer = null;
    var oObserver = null;

    function key(e) {
        return e.getAttribute('data-bx-view-s') + ':' + e.getAttribute('data-bx-view-o');
    }

    function enqueue(e) {
        var sKey = key(e);
        if(oSent[sKey])
            return;

        oSent[sKey] = true;
        aQueue.push({s: e.getAttribute('data-bx-view-s'), o: parseInt(e.getAttribute('data-bx-view-o'), 10), k: e.getAttribute(ATTR)});

        if(aQueue.length >= BATCH_MAX)
            flush(false);
        else if(!iFlushTimer)
            iFlushTimer = setTimeout(function() { flush(false); }, FLUSH_MS);
    }

    function flush(bUnload) {
        if(iFlushTimer) {
            clearTimeout(iFlushTimer);
            iFlushTimer = null;
        }

        while(aQueue.length) {
            var aBatch = aQueue.splice(0, BATCH_MAX);
            var sUrl = sUrlRoot + 'view.php?action=Record';
            var sItems = JSON.stringify(aBatch);

            if(bUnload && navigator.sendBeacon) {
                var oForm = new FormData();
                oForm.append('items', sItems);
                navigator.sendBeacon(sUrl, oForm);
            }
            else
                $.post(sUrl, {items: sItems});
        }
    }

    function onIntersect(aEntries) {
        aEntries.forEach(function(oEntry) {
            var sKey = key(oEntry.target);
            // Half of the card on screen, or half of the screen for a card taller than two screens.
            var bSeen = oEntry.isIntersecting && (oEntry.intersectionRatio >= VISIBLE_RATIO || oEntry.intersectionRect.height >= window.innerHeight * VISIBLE_RATIO);
            if(bSeen) {
                if(!oTimers[sKey])
                    oTimers[sKey] = setTimeout(function() {
                        delete oTimers[sKey];
                        oObserver.unobserve(oEntry.target);
                        enqueue(oEntry.target);
                    }, DWELL_MS);
            }
            else if(oTimers[sKey]) {
                clearTimeout(oTimers[sKey]);
                delete oTimers[sKey];
            }
        });
    }

    function watch(e) {
        if(e.__bxViewWatched)
            return;
        e.__bxViewWatched = true;

        if(e.getAttribute('data-bx-view-page') == '1') {
            enqueue(e);
            return;
        }

        // A card that can't be watched (an old browser) counts as seen.
        if(!oObserver) {
            enqueue(e);
            return;
        }

        // A marker without a box of its own is watched by the card it is in.
        var eTarget = e.offsetParent === null && e.parentElement ? e.parentElement : e;
        if(eTarget !== e) {
            ['data-bx-view-s', 'data-bx-view-o', ATTR].forEach(function(sAttr) {
                if(!eTarget.hasAttribute(sAttr))
                    eTarget.setAttribute(sAttr, e.getAttribute(sAttr));
            });
            eTarget.__bxViewWatched = true;
        }
        oObserver.observe(eTarget);
    }

    function scan(eRoot) {
        if(!eRoot || !eRoot.querySelectorAll)
            return;

        if(eRoot.hasAttribute && eRoot.hasAttribute(ATTR))
            watch(eRoot);

        var aFound = eRoot.querySelectorAll('[' + ATTR + ']');
        for(var i = 0; i < aFound.length; i++)
            watch(aFound[i]);
    }

    function init() {
        if(window.IntersectionObserver)
            oObserver = new IntersectionObserver(onIntersect, {threshold: [0, 0.25, VISIBLE_RATIO, 0.75, 1]});

        scan(document.body);

        // Feeds add cards as they load more.
        if(window.MutationObserver)
            new MutationObserver(function(aMutations) {
                aMutations.forEach(function(oMutation) {
                    for(var i = 0; i < oMutation.addedNodes.length; i++)
                        if(oMutation.addedNodes[i].nodeType == 1)
                            scan(oMutation.addedNodes[i]);
                });
            }).observe(document.body, {childList: true, subtree: true});

        document.addEventListener('visibilitychange', function() {
            if(document.visibilityState == 'hidden')
                flush(true);
        });
        window.addEventListener('pagehide', function() { flush(true); });
    }

    $(document).ready(init);

    return {
        flush: flush,
        scan: scan
    };
})();

/** @} */
