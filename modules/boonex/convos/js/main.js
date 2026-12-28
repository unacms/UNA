
function bx_cnv_empty_trash(button) {
    function fail(message) {
        bx_loading_btn(button, 0);
        bx_alert(message);
    }

    function removeBatch(before) {
        const data = {
            o: 'bx_convos', a: 'empty_trash', folder_id: button.dataset.folder,
            csrf_token: button.dataset.csrf, confirmed: 1, viewer: button.dataset.viewer
        };
        if (before)
            data.before = before;

        $.post(sUrlRoot + 'grid.php', data, function(result) {
            if (result.msg)
                fail(result.msg);
            else if (result.before)
                removeBatch(result.before);
            else if (result.before === 0)
                location.reload();
            else
                fail(_t('_sys_txt_error_occured'));
        }, 'json').fail(() => fail(_t('_sys_txt_error_occured')));
    }

    bx_confirm(_t('_bx_cnv_grid_confirm_empty_trash'), function() {
        bx_loading_btn(button, 1);
        removeBatch();
    });
    return false;
}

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


