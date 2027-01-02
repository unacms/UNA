/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Classes Classes
 * @ingroup     UnaModules
 *
 * @{
 */

function bx_classes_mark_as_completed (iClassId)
{
    var sActionUrl = sUrlRoot + 'modules/index.php?r=classes/mark_class_as_completed/' + iClassId;
    $.post(sActionUrl, function (sData) {
        if (sData.length)
            bx_alert(sData);
        else
            document.location.reload();
    });
}

function bx_classes_show_module_add_form(iContextProfileId)
{
    var sActionUrl = sUrlRoot + 'modules/index.php?r=classes/add_module/' + iContextProfileId + '/html';
    $(window).dolPopupAjax({url: sActionUrl, closeOnOuterClick: false, removeOnClose: true});
}

function bx_classes_show_module_edit_form(iContextProfileId, iModuleId)
{
    var sActionUrl = sUrlRoot + 'modules/index.php?r=classes/edit_module/' + iContextProfileId + '/' + iModuleId;
    $(window).dolPopupAjax({url: sActionUrl, closeOnOuterClick: false, removeOnClose: true});
}

function bx_classes_delete_module(iContextProfileId, iModuleId)
{
    var sActionUrl = sUrlRoot + 'modules/index.php?r=classes/delete_module/' + iContextProfileId + '/' + iModuleId;
    bx_confirm(_t('_Are_you_sure'), function () {
        $.post(sActionUrl, function (sData) {
            if (sData.length)
                bx_alert(sData);
            else
                loadDynamicBlockAuto('.bx-course-controls');
        });
    });
}

function bx_classes_init_modules(profileId)
{
    $('.bx-course-controls[data-course="' + profileId + '"]').each(function () {
        const controls = $(this);
        const course = controls.next('.bx-course-classes');
        const template = controls.find('template')[0];
        course.find('.bx-form-section').each(function () {
            const section = $(this);
            const title = section.children('.bx-form-section-title');
            if (title.children('.bx-classes-module-action').length)
                return;
            const actions = $(template.content.cloneNode(true)).children();
            actions.attr('data-val', this.id.slice('module_'.length));
            actions.filter('[data-action="delete"]').toggleClass('bx-classes-module-in-use', !!section.find('.bx-classes-class').length);
            actions.on('click', function (event) {
                event.stopPropagation();
                event.preventDefault();
                if (this.dataset.action === 'edit')
                    bx_classes_show_module_edit_form(profileId, this.dataset.val);
                else
                    bx_classes_delete_module(profileId, this.dataset.val);
            });
            title.append(actions);
        });
    });
}

function bx_classes_reorder_classes(profileId, enable, trigger)
{
    bx_classes_reorder(profileId, enable, trigger, true);
}

function bx_classes_reorder_modules(profileId, enable, trigger)
{
    bx_classes_reorder(profileId, enable, trigger, false);
}

function bx_classes_reorder(profileId, enable, trigger, classes)
{
    const controls = trigger ? $(trigger).closest('.bx-course-controls') : $('.bx-course-controls').first();
    const course = controls.next('.bx-course-classes');
    const wrapper = course.find('.bx-form-advanced-wrapper');
    const sections = wrapper.children('.bx-form-section-wrapper').children('.bx-form-section');
    const lists = sections.find('.bx-form-input-wrapper-custom').get();
    const containers = classes ? lists : wrapper.get();
    const item = classes ? '.bx-classes-class' : '.bx-form-section-wrapper';

    if (!enable) {
        containers.forEach(container => bx_reorder(container, null));
        course.find('.bx-classes-order-handle').remove();
        course.add(controls).removeClass('bx-course-reordering-mode bx-course-sort-modules');
        return;
    }
    if (!wrapper.find(item).length || controls.hasClass('bx-course-reordering-mode'))
        return;

    course.add(controls).addClass('bx-course-reordering-mode');
    if (classes) {
        // The form initially collapses empty modules. Make them reachable drop targets.
        sections.filter('.bx-form-collapsed').children('.bx-form-section-title').trigger('click');
    } else {
        course.addClass('bx-course-sort-modules');
    }
    const titles = classes ? wrapper.find('.bx-classes-class-title') : sections.parent();
    titles.prepend($('<i>', {class: 'bx-classes-order-handle sys-icon move bx-def-padding-right'}));

    function save() {
        const order = {};
        const modules = wrapper.children('.bx-form-section-wrapper').children('.bx-form-section');
        if (classes) {
            modules.each(function () {
                const rows = $(this).find('.bx-classes-class');
                order['classes_order_' + this.id.slice('module_'.length)] = rows.map(function () {
                    return this.id.slice('class_'.length);
                }).get().join(',');
                $(this).find('.bx-classes-module-action[data-action="delete"]').toggleClass('bx-classes-module-in-use', !!rows.length);
            });
        } else {
            order.modules_order = modules.map(function () {
                return this.id.slice('module_'.length);
            }).get();
        }
        const action = classes ? 'reorder_classes/' : 'reorder_modules/';
        const url = sUrlRoot + 'modules/index.php?r=classes/' + action + profileId;
        // Arrow keys can generate successive changes faster than the server can save them.
        course.queue(function (next) {
            $.post(url, order).done(function (message) {
                if (message)
                    bx_alert(message);
            }).fail(function () {
                bx_alert(_t('_sys_txt_error_occured'));
            }).always(next);
        });
    }

    containers.forEach(container => bx_reorder(container, {
        item,
        handle: '.bx-classes-order-handle',
        connected: classes ? lists : undefined,
        save
    }));
}

/** @} */
