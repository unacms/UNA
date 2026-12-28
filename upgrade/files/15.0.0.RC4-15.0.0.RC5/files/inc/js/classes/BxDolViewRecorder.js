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
 * - otherwise (a feed card) once half of it (or half of the screen, for a tall one) has been on screen for a second
 *   while the tab shows. `data-bx-view-card` (a selector) names the card around the marker; without it the marker's
 *   parent is the card.
 * Views go to view.php?action=Record, up to 50 per request, a few seconds after the first one waiting, and when
 * the page is hidden. The server counts each person once per object per period. The totals it answers with go to
 * the counters on the page as a `bx-view-counted` event (BxDolView.js).
 */
var oBxDolViewRecorder = oBxDolViewRecorder || (function() {
    var DWELL_MS = 1000;
    var VISIBLE_RATIO = 0.5;
    var FLUSH_MS = 3000;
    var BATCH_MAX = 50;
    var ATTR = 'data-bx-view-k';
    var SENT_TTL_MS = 30 * 60 * 1000; // the server keeps the real period; an old page open for long sends again

    var aQueue = [];
    var oSent = {};
    var oTimers = {};
    var oOnScreen = {}; // key → card, the cards partly on screen: scrolling checks them again
    var iFrame = 0;
    var iFlushTimer = null;
    var oObserver = null;

    function key(e) {
        return e.getAttribute('data-bx-view-s') + ':' + e.getAttribute('data-bx-view-o');
    }

    function enqueue(e) {
        var sKey = key(e);
        if(oSent[sKey] && Date.now() - oSent[sKey] < SENT_TTL_MS)
            return;

        oSent[sKey] = Date.now();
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
                $.post(sUrl, {items: sItems}, function(oData) {
                    if(oData && $.isArray(oData.counted))
                        $.each(oData.counted, function(i, oItem) {
                            $(document).trigger('bx-view-counted', [oItem]);
                        });
                }, 'json');
        }
    }

    // Half of the card on screen, or half of the window for a card taller than two windows. What shows is the card's
    // box clipped by the window and by every ancestor that clips (a scrolling side column).
    function isSeen(e) {
        var oRect = e.getBoundingClientRect();
        var iTop = Math.max(oRect.top, 0);
        var iBottom = Math.min(oRect.bottom, window.innerHeight);
        for(var eParent = e.parentElement; eParent && eParent !== document.body && iBottom > iTop; eParent = eParent.parentElement) {
            if(window.getComputedStyle(eParent).overflowY == 'visible')
                continue;

            var oBox = eParent.getBoundingClientRect();
            iTop = Math.max(iTop, oBox.top);
            iBottom = Math.min(iBottom, oBox.bottom);
        }

        var iVisible = iBottom - iTop;
        return oRect.height > 0 && iVisible > 0 && (iVisible / oRect.height >= VISIBLE_RATIO || iVisible >= window.innerHeight * VISIBLE_RATIO);
    }

    function stopTimer(sKey) {
        if(!oTimers[sKey])
            return;

        clearTimeout(oTimers[sKey]);
        delete oTimers[sKey];
    }

    function check(e) {
        var sKey = key(e);
        if(document.visibilityState != 'hidden' && oOnScreen[sKey] === e && isSeen(e)) {
            if(!oTimers[sKey])
                oTimers[sKey] = setTimeout(function() {
                    delete oTimers[sKey];
                    delete oOnScreen[sKey];
                    oObserver.unobserve(e);
                    enqueue(e);
                }, DWELL_MS);
        }
        else
            stopTimer(sKey);
    }

    function checkOnScreen() {
        iFrame = 0;
        $.each(oOnScreen, function(sKey, e) {
            check(e);
        });
    }

    function onIntersect(aEntries) {
        aEntries.forEach(function(oEntry) {
            var sKey = key(oEntry.target);
            if(oEntry.isIntersecting)
                oOnScreen[sKey] = oEntry.target;
            else
                delete oOnScreen[sKey];

            // Off screen: check stops its wait.
            check(oEntry.target);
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
        var sCard = e.getAttribute('data-bx-view-card');
        var eCard = sCard && e.closest ? e.closest(sCard) : null;
        var eTarget = eCard || (e.offsetParent === null && e.parentElement ? e.parentElement : e);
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

        // The thresholds miss "half the window" on a tall card: scrolling checks the cards on screen again.
        $(window).on('scroll resize', function() {
            if(!iFrame)
                iFrame = window.requestAnimationFrame(checkOnScreen);
        });
        document.addEventListener('scroll', function() {
            if(!iFrame)
                iFrame = window.requestAnimationFrame(checkOnScreen);
        }, {passive: true, capture: true});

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

        // A hidden tab sees nothing: the second starts again when it shows.
        document.addEventListener('visibilitychange', function() {
            if(document.visibilityState == 'hidden') {
                $.each(oTimers, function(sKey) {
                    stopTimer(sKey);
                });
                flush(true);
            }
            else
                checkOnScreen();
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
