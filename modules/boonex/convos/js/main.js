
function bx_cnv_delete(e, iConvoId) {
    return bx_cnv_action('delete', e, iConvoId, true);
}

function bx_cnv_mark_unread(e, iConvoId) {
    return bx_cnv_action('mark_unread', e, iConvoId, false);
}

function bx_cnv_action(sAction, e, iConvoId, isConfirm) {
	var oPerform = function() {
		bx_loading_btn(e, 1);

	    $.post(sUrlRoot + 'modules/?r=convos/' + sAction + '/' + parseInt(iConvoId), function (s) {
	        bx_loading_btn(e, 0);
	        if (sUrlRoot == s.substring(0,sUrlRoot.length))
	            location.href = s;
	        else
	            bx_alert(s);
	    });
	};

    if (isConfirm)
    	bx_confirm(_t('_Are_you_sure'), oPerform);
    else
    	oPerform();    
}

$(document).ready(function () {
    var ePreviews = $('.bx-cnv-grid-preview');
    if (!ePreviews.length)
        return;

    var f = function () {

        // calculate width of all table rows, except the one which contains messages preview
        var iInnerWidth = $('.bx-grid-table').parent().innerWidth();
        var iCalcWidth = 0;
        $('.bx-grid-table tbody tr:first-child td').each(function () {
            if (!$(this).find('.bx-cnv-grid-preview').length)
                iCalcWidth += $(this).outerWidth();
        });

        // set width for messages previews
        $('.bx-cnv-grid-preview').each(function () {
            var eWrapper = $(this).parent();
            var w = iInnerWidth - iCalcWidth - parseInt(eWrapper.css('padding-left')) - parseInt(eWrapper.css('padding-right'));
            $(this).width(w + 'px');
        }); 
    };

    $(window).resize(function() {
        f();
    });

    BxDolGrid.prototype.onDataReloaded = function (isSkipSearchInput) {
        f();
    };

    f();
});

function bx_cnv_participants_page(link) {
    const container = $(link).closest('.bx-popup-content-wrapped');
    if (container.attr('aria-busy') === 'true') return;
    container.attr('aria-busy', 'true').load(link.href, function (_, status) {
        container.removeAttr('aria-busy');
        if (status === 'error') {
            container.closest('.bx-popup-applied').dolPopupHide();
            return;
        }
        container.bxProcessHtml().children().first().trigger('focus');
    });
}
