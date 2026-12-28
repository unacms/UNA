/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

function BxDolVoteReactions(oOptions)
{
    BxDolVote.call(this, oOptions);
    this._bQuickMode = oOptions.bQuickMode === undefined ? 0 : oOptions.bQuickMode; // enable 'quick' mode - vote with default reaction when clicked.
    this._bSingleMode = oOptions.bSingleMode === undefined ? 0 : oOptions.bSingleMode; // enable 'single' mode - vote with the only one available reaction when clicked.

    this._bEmojiPicker = !!oOptions.bEmojiPicker;
    this._iTimeoutShowId = 0;
    this._iTimeoutShowDelay = 800; // long enough that a click on the button, or a pointer passing over it, opens nothing
    this._iTimeoutHideId = 0;
    this._iTimeoutHideDelay = 1000;
    this._fOnVoteIn = null;
    this._fOnVoteOut = null;
    this._fOnDoPopupIn = null;
    this._fOnDoPopupOut = null;

    this._sClassDo = 'bx-vote-do-vote';
    this._sClassDoVoted = 'bx-vote-voted';
}

BxDolVoteReactions.prototype = Object.create(BxDolVote.prototype);
BxDolVoteReactions.prototype.constructor = BxDolVoteReactions;

/**
 * A count shown as an action's label (a menu's Counters "count") is text: pressing it presses the action.
 * The action's own control takes the keyboard, so the text needs no focus of its own.
 */
$(document).off('click.bxVoteCounterDo').on('click.bxVoteCounterDo', '.bx-vote-counter-do', function() {
    $(this).closest('.sys-action').find('.bx-vote-do-vote').first().trigger('click');
});

BxDolVoteReactions.prototype.init = function()
{
    BxDolVote.prototype.init.call(this);

    var $this = this;

    if(this._bEmojiPicker) {
        $('#' + this._aHtmlIds['main'] + ' .' + this._sClassDo).filter('[onclick]').not('[onclick=""]').attr({
            'aria-haspopup': 'dialog', 'aria-keyshortcuts': 'ArrowDown'
        }).off('keydown.bxEmoji').on('keydown.bxEmoji', function(event) {
            if(event.key !== 'ArrowDown' || $this.getDoPopup() || !this.getAttribute('onclick'))
                return;
            event.preventDefault();
            $this.toggleDoPopup(this, $(this).attr('bx-vote-value'));
        });
    }

    if(this._bQuickMode && !this._bSingleMode) {
        if(bx_is_mouse())
            $('#' + this._aHtmlIds['main'] + ' .' + this._sClassDo).hover(function() {
                $this.onVoteIn(this);
            }, function() {
                $this.onVoteOut(this);
            });
        else
            $('#' + this._aHtmlIds['main'] + ' .' + this._sClassDo).onLongTouch(function(oElement) {
                $this.onTouch(oElement);
                return $this._bEmojiPicker;
            });
    }
};

BxDolVoteReactions.prototype.vote = function(oLink, iValue, sReaction, onComplete)
{
    var $this = this;
    var oParams = this._getDefaultParams();
    oParams['action'] = 'Vote';
    oParams['value'] = iValue;
    oParams['reaction'] = sReaction;

    if(this._iTimeoutShowId)
        clearTimeout(this._iTimeoutShowId);

    $('#' + this._aHtmlIds['do_popup']).dolPopupHide({});

    $.post(
    	this._sActionsUrl,
    	oParams,
    	function(oData) {
            $this._cueOnVote(oData);

            if(oData && oData.message != undefined)
                bx_alert(oData.message, function() {
                    $this.onVote(oLink, oData, onComplete);
                });
            else
                $this.onVote(oLink, oData, onComplete);
        },
        'json'
    );
};

BxDolVoteReactions.prototype.onVote = function (oLink, oData, onComplete)
{
    var $this = this;

    if(oData && oData.code != 0)
        return;

    oLink = $('.' + this._aHtmlIds['main'] + ' .' + this._sClassDo);

    //--- Update Do button.
    oLink.each(function() {
        if(oData && oData.label_use)
            switch(oData.label_use) {
                case 'icon':
                    if($(this).find('.sys-action-do-icon .sys-icon').length && oData.label_icon.indexOf('<') === -1)
                        bx_set_icon($(this).find('.sys-action-do-icon .sys-icon'), oData.label_icon);
                    else {
                        var sIconHtml = oData.label_icon.indexOf('<') !== -1 ? oData.label_icon : '<i class="sys-icon ' + oData.label_icon + '"></i>';
                        $(this).find('.sys-action-do-icon').html(sIconHtml).bxProcessHtml();
                    }
                    break;

                case 'emoji':
                    if($(this).find('.sys-action-do-icon .sys-icon').length)
                        bx_set_icon($(this).find('.sys-action-do-icon .sys-icon'), 'sys-icon-emoji', oData.label_emoji);
                    else
                        $(this).find('.sys-action-do-icon').html($('<i>').attr('class', 'sys-icon sys-icon-emoji').text(oData.label_emoji));
                    break;

                case 'image':
                    $(this).find('.sys-action-do-icon').html(oData.label_image);
                    break;
            }

        if(oData && oData.label_title) {
            $(this).attr('title', oData.label_title);
            $(this).find('.sys-action-do-text').html(oData.label_title);
        }

        if(oData && oData.label_click)
            $(this).attr('onclick', 'javascript:' + oData.label_click)

        if(oData && oData.disabled)
            $(this).removeAttr('onclick').addClass($(this).hasClass('bx-btn') ? 'bx-btn-disabled' : 'bx-vote-disabled');

        if(oData && oData.voted != undefined)
            $(this).toggleClass($this._sClassDoVoted, oData.voted);
    });

    //--- Update Counter.
    var oCounter = this._getCounter(oLink);
    if(oCounter && oCounter.length > 0) {
        if(oData.api && oData.api.counter) {
            $.each(oData.api.counter, function(sKey, mVal) {
                if(sKey.indexOf('count_') === 0 && !parseInt(mVal, 10))
                    oCounter.filter('.' + sKey.substring(6)).addClass('bx-vc-hidden');
            });
        }

        oCounter.filter('.' + oData.reaction).each(function() {
            $(this).html(oData.countf).bxProcessHtml().toggleClass('bx-vc-hidden', !oData.count);            
        });

        //--- Update Total & simple counter wrapper visibility.
        if(oData.total) {
            oCounter.filter('.total-count').each(function() {
                $(this).html(oData.total.countf).bxProcessHtml().toggleClass('bx-vc-hidden', !oData.total.count);
                $(this).closest('.' + $this._sSP + '-counter-wrapper').toggleClass('bx-vc-hidden', !oData.total.count);
            });
        }

        //--- Show counter.
        oCounter.filter('.' + oData.reaction).each(function() {
            $(this).parents('.' + $this._sSP + '-counter-wrapper:first').toggleClass('bx-vc-hidden', !oData.count && !oData.total.count);
        });
    }

    if(typeof onComplete == 'function')
        onComplete(oLink, oData);
};

BxDolVoteReactions.prototype.onVoteIn = function(oLink)
{
    var $this = this;

    if($(oLink).hasClass('bx-vote-disabled') || $(oLink).hasClass('bx-btn-disabled'))
        return;

    if(this._iTimeoutHideId)
        clearTimeout(this._iTimeoutHideId);

    var oPopup = this.getDoPopup();
    if(oPopup !== false)
        return;

    this._iTimeoutShowId = setTimeout(function() {
        $this.toggleDoPopup(oLink, $(oLink).attr('bx-vote-value'));
    }, this._iTimeoutShowDelay);
};

BxDolVoteReactions.prototype.onVoteOut = function(oLink)
{
    if($(oLink).hasClass('bx-vote-disabled') || $(oLink).hasClass('bx-btn-disabled'))
        return;

    if(this._iTimeoutShowId)
        clearTimeout(this._iTimeoutShowId);

    this.hideDoPopup();
};

BxDolVoteReactions.prototype.onTouch = function(oLink)
{
    if($(oLink).hasClass('bx-vote-disabled') || $(oLink).hasClass('bx-btn-disabled'))
        return;

    var oPopup = this.getDoPopup();
    if(oPopup !== false)
        return;

    this.toggleDoPopup(oLink, $(oLink).attr('bx-vote-value'), {
        closeOnOuterClick: false
    });
};

BxDolVoteReactions.prototype.getDoPopup = function()
{
    var oPopup = $('#' + this._aHtmlIds['do_popup'] + ':visible');
    return oPopup.length > 0 && oPopup.hasClass('bx-popup-applied') ? oPopup : false;
};

BxDolVoteReactions.prototype.toggleDoPopup = function(oLink, iValue, oOptions)
{
    var $this = this;
    var oParams = this._getDefaultParams();
    oParams['action'] = 'GetDoVotePopup';

    if(this._iTimeoutShowId)
        clearTimeout(this._iTimeoutShowId);

    // the item that opened the popup keeps its hover look while the popup covers it
    this._oDoHeld = $(oLink).closest('.bx-menu-item').length ? $(oLink).closest('.bx-menu-item') : $(oLink);

    oOptions = oOptions || {};
    oOptions = $.extend({}, {
        id: {value: this._aHtmlIds['do_popup'], force: true}, 
        url: bx_append_url_params(this._sActionsUri, oParams),
        value: iValue,
        onShow: function(oPopup) {
            $this.onDoPopupShow(oPopup);
        },
        onLoad: function(oPopup) {
            var picker = $(oPopup).find('.bx-reaction-picker')[0];
            if(picker)
                $this.initEmojiPicker(picker, oLink, oPopup);
        },
        onHide: function(oPopup) {
            $this.onDoPopupHide(oPopup);
        },
        removeOnClose: true,
        cssClass: 'bx-popup-vote-reactions ' + $this._sSystem.replaceAll('_', '-')
    }, oOptions);

    if(this._bEmojiPicker)
        oOptions.pointer = $.extend({flip: true}, oOptions.pointer);

    $(oLink).dolPopupAjax(oOptions);
};

BxDolVoteReactions.prototype.hideDoPopup = function()
{
    var oPopup = this.getDoPopup();
    if(!oPopup)
        return;

    this._iTimeoutHideId = setTimeout(function() {
        if(oPopup.find('.bx-reaction-picker :focus').length)
            return;
        oPopup.dolPopupHide();
    }, this._iTimeoutHideDelay);
};

BxDolVoteReactions.prototype.onDoPopupShow = function(oPopup)
{
    var $this = this;

    this._fOnDoPopupIn = function() {
        $this.onDoPopupIn(this);
    };

    this._fOnDoPopupOut = function() {
        $this.onDoPopupOut(this);
    };

    $(oPopup).hover(this._fOnDoPopupIn, this._fOnDoPopupOut);

    if(this._oDoHeld)
        this._oDoHeld.addClass('bx-hover-held');
};

// Keep the catalog shared, but never cache a person's selection or a popup.
BxDolVoteReactions.prototype.initEmojiPicker = function(picker, trigger, popup)
{
    var vote = this;
    $(popup).attr('aria-label', picker.getAttribute('aria-label'));
    var search = picker.querySelector('input');
    var tabs = picker.querySelector('.bx-reaction-groups');
    var site = picker.querySelector('.bx-reaction-site');
    var grid = picker.querySelector('.bx-reaction-grid');
    var status = picker.querySelector('.bx-reaction-status');
    var prototype = picker.querySelector('template').content.firstElementChild;
    var full = picker.dataset.full === '1';
    var undo = picker.dataset.undo === '1';
    var key = function(emoji) { return emoji.replace(/[\uFE0E\uFE0F]/g, ''); };
    var chosen = JSON.parse(picker.dataset.chosen).map(key);

    function setChoice(button, selected) {
        button.setAttribute('aria-pressed', String(selected));
        button.setAttribute('aria-disabled', String(selected ? !undo : full));
    }

    function rove(buttons) {
        var first = buttons.find(function(button) { return button.getAttribute('aria-disabled') !== 'true'; });
        buttons.forEach(function(button) { button.tabIndex = button === (first || buttons[0]) ? 0 : -1; });
    }

    var fixed = Array.from(site.querySelectorAll('a[aria-pressed]'));
    fixed.forEach(function(button) { setChoice(button, button.getAttribute('aria-pressed') === 'true'); });
    rove(fixed);
    picker.addEventListener('click', function(event) {
        if(event.target.closest('[aria-disabled="true"]')) {
            event.preventDefault();
            event.stopPropagation();
        }
    }, true);

    function show(group, entries) {
        site.hidden = group !== 0;
        grid.hidden = !site.hidden;
        Array.from(tabs.children).forEach(function(button, index) {
            button.setAttribute('aria-pressed', String(index === group));
            button.tabIndex = index === Math.max(0, group) ? 0 : -1;
        });

        var buttons = entries.map(function(entry) {
            var button = prototype.cloneNode();
            button.textContent = entry[0];
            button.setAttribute('aria-label', entry[1]);
            button.title = entry[1];
            setChoice(button, chosen.indexOf(key(entry[0])) !== -1);
            return button;
        });
        rove(buttons);
        grid.replaceChildren.apply(grid, buttons);
        grid.parentNode.scrollTop = 0;
        status.textContent = group === -1 && !entries.length ? status.dataset.empty : '';
    }

    grid.addEventListener('click', function(event) {
        var button = event.target.closest('button');
        if(button)
            vote.vote(trigger, Number(picker.dataset.value), button.textContent);
    });

    picker.addEventListener('keydown', function(event) {
        var current = event.target;
        if(event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            $(popup).dolPopupHide();
            trigger.focus({preventScroll: true});
            return;
        }
        var inTabs = tabs.contains(current);
        var panel = grid.hidden ? site : grid;
        var buttons = Array.from((inTabs ? tabs : panel).querySelectorAll('button, a[aria-pressed]'));
        var index = buttons.indexOf(current);
        if(current === search && (event.key === 'ArrowDown' || event.key === 'Enter')) {
            event.preventDefault();
            var first = panel.querySelector('[tabindex="0"]');
            if(first)
                first.focus();
            return;
        }
        if(index === -1)
            return;
        if(event.key === ' ' && current.tagName === 'A') {
            event.preventDefault();
            current.click();
            return;
        }
        var direction = getComputedStyle(picker).direction === 'rtl' ? -1 : 1;
        var columns = buttons.findIndex(function(button) { return button.offsetTop !== buttons[0].offsetTop; });
        var step = columns > 0 ? columns : 1;
        var offsets = {ArrowLeft: -direction, ArrowRight: direction, ArrowUp: -step, ArrowDown: step, Home: -index, End: buttons.length - 1 - index};
        if(!Object.hasOwn(offsets, event.key))
            return;
        event.preventDefault();
        var next = buttons[Math.max(0, Math.min(buttons.length - 1, index + offsets[event.key]))];
        current.tabIndex = -1;
        next.tabIndex = 0;
        next.focus();
        if(inTabs)
            next.click();
    });

    // The tab strip grows when the catalog arrives. Measure it before positioning again.
    function reposition() {
        if(picker.isConnected)
            $(popup)._dolPopupSetPosition({pointer: {el: $(trigger), align: 'center', flip: true}});
    }

    var url = picker.dataset.catalog;
    if(BxDolVoteReactions.catalogUrl !== url) {
        BxDolVoteReactions.catalogUrl = url;
        BxDolVoteReactions.catalog = $.getJSON(url).fail(function() {
            BxDolVoteReactions.catalogUrl = null;
        });
    }
    BxDolVoteReactions.catalog.fail(function() {
        status.textContent = status.dataset.error;
        reposition();
        if(trigger === document.activeElement)
            tabs.firstElementChild.focus({preventScroll: true});
    }).done(function(groups) {
        if(!picker.isConnected)
            return;
        var entries = [];
        var labels = {};
        picker.querySelectorAll('[data-group]').forEach(function(label) {
            labels[label.dataset.group] = label.textContent;
        });
        groups.forEach(function(group) {
            var button = prototype.cloneNode();
            button.setAttribute('aria-label', labels[group.id]);
            button.title = labels[group.id];
            button.textContent = group.emojis[0][0];
            tabs.appendChild(button);
            entries = entries.concat(group.emojis);
        });
        tabs.addEventListener('click', function(event) {
            var index = Array.from(tabs.children).indexOf(event.target.closest('button'));
            if(index >= 0) {
                search.value = '';
                show(index, index ? groups[index - 1].emojis : []);
            }
        });
        search.disabled = false;
        status.textContent = '';
        reposition();
        if(trigger === document.activeElement || tabs.contains(document.activeElement))
            search.focus({preventScroll: true});
        search.addEventListener('input', function() {
            var query = key(search.value.trim().toLowerCase());
            if(!query)
                return show(0, []);
            show(-1, entries.filter(function(entry) {
                return key(entry[0]) === query || entry[1].toLowerCase().includes(query);
            }));
        });
    });
};


BxDolVoteReactions.prototype.onDoPopupHide = function(oPopup)
{
    $(oPopup).unbind('mouseenter', this._fOnDoPopupIn).unbind('mouseleave', this._fOnDoPopupOut);

    if(this._oDoHeld)
        this._oDoHeld.removeClass('bx-hover-held');
};

BxDolVoteReactions.prototype.onDoPopupIn = function(oPopup)
{
    if(this._iTimeoutHideId)
        clearTimeout(this._iTimeoutHideId);
};

BxDolVoteReactions.prototype.onDoPopupOut = function(oPopup)
{
    this.hideDoPopup();
};

BxDolVoteReactions.prototype.toggleByPopup = function(oLink, sReaction)
{
    var oParams = this._getDefaultParams();
    oParams['action'] = 'GetVotedBy';
    if(sReaction)
        oParams['reaction'] = sReaction;

    $(oLink).dolPopupAjax({
        id: {value: this._aHtmlIds['by_popup'], force: true}, 
        url: bx_append_url_params(this._sActionsUri, oParams),
        removeOnClose: true
    });
};

BxDolVoteReactions.prototype.changeVotedBy = function(oLink, sReaction)
{
    var oContent = $('#' + this._aHtmlIds['by_popup'] + ' .' + this._sSP + '-bls-content');
    if(oContent.length > 0)
        oContent.children(':visible').hide().siblings('.' + this._sSP + '-bl-' + sReaction).show();
};

BxDolVoteReactions.prototype._getCounter = function(oElement)
{
    // The counter inside the action and the object's other counters on the page (a stats row's summary): each
    // takes the part of the answer in its own format, a reaction's count or the total.
    var oCounter = BxDolVote.prototype._getCounter.call(this, oElement);
    var oOthers = $('.' + this._aHtmlIds['counter']).find('.' + this._sSP + '-counter');

    return oCounter && oCounter.length > 0 ? oCounter.add(oOthers) : oOthers;
};

(function($) {
    $.fn.onLongTouch = function(fCallback) {
        return this.each(function() {
            var oSource = this;
            var iTimeoutId = null;
            var suppressTap = false;

            this.addEventListener('touchstart', function(e) {
                suppressTap = false;
                clearTimeout(iTimeoutId);
                if(e.touches.length !== 1)
                    return;

                iTimeoutId = setTimeout(function() {
                    iTimeoutId = null;
                    suppressTap = fCallback(oSource) === true;
                }, 500);
            });

            this.addEventListener('contextmenu', function(e) {
                e.preventDefault();
            });

            this.addEventListener('touchend', function(event) {
                clearTimeout(iTimeoutId);
                // Releasing a long press must not also submit the quick reaction.
                if(suppressTap && event.cancelable)
                    event.preventDefault();
            }, {passive: false});

            this.addEventListener('touchcancel', function() {
                clearTimeout(iTimeoutId);
                suppressTap = false;
            });

            this.addEventListener('touchmove', function() {
                if(iTimeoutId) 
                    clearTimeout(iTimeoutId);
            });
        });
    };
})(jQuery);

/** @} */
