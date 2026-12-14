<div class="bx-install-site-config">

    <h1 class="bx-def-font-h1"><?php echo _t('_sys_inst_site_config'); ?></h1>
    <p class="bx-install-step-lead"><?php echo _t('_sys_inst_site_config_lead'); ?></p>

   <?=$sForm; ?>

</div>
<script>
(function () {
    var oForm = document.querySelector('.bx-install-site-config form');
    if (!oForm)
        return;

    // the form is shown a step at a time (the sections carry data-step), and sent once from the last step
    var aSteps = ['database', 'site', 'apps'];
    var oNext = oForm.querySelector('[data-nav="next"]');
    var oBack = oForm.querySelector('[data-nav="back"]');
    var oSubmit = oForm.querySelector('button[type="submit"]');
    var aNextTitles = {
        database: <?php echo json_encode(_t('_sys_inst_conf_next_site')); ?>,
        site: <?php echo json_encode(_t('_sys_inst_conf_next_apps')); ?>
    };
    var sCurrent = aSteps[0];
    var oMessages = {
        required: <?php echo json_encode(_t('_sys_inst_conf_err_required')); ?>,
        email: <?php echo json_encode(_t('_sys_inst_conf_err_email')); ?>,
        url: <?php echo json_encode(_t('_sys_inst_conf_err_url')); ?>
    };

    var sections = function (sStep) {
        return oForm.querySelectorAll('.bx-form-section-wrapper[data-step="' + sStep + '"]');
    };
    var markSteps = function () {
        var oMessage = document.querySelector('.bx-install-site-config .bx-install-error-message');
        if (oMessage)
            oMessage.hidden = oMessage.dataset.step && oMessage.dataset.step !== sCurrent;
        document.querySelectorAll('.bx-install-stepper li').forEach(function (oItem) {
            var sStep = oItem.dataset.step;
            var bError = Array.from(sections(sStep)).some(function (o) {
                return o.querySelector('[aria-invalid="true"]');
            }) || !!(oMessage && oMessage.dataset.step === sStep);
            oItem.classList.toggle('is-error', bError);
            if (bError) {
                oItem.setAttribute('role', 'button');
                oItem.tabIndex = 0;
            } else {
                oItem.removeAttribute('role');
                oItem.removeAttribute('tabindex');
            }
        });
    };
    var show = function (sStep, bFocus) {
        sCurrent = sStep;
        var iStep = aSteps.indexOf(sStep);
        oForm.querySelectorAll('.bx-form-section-wrapper[data-step]').forEach(function (o) {
            o.hidden = o.getAttribute('data-step') !== sStep;
        });
        oBack.hidden = 0 === iStep;
        oNext.hidden = iStep === aSteps.length - 1;
        oSubmit.hidden = !oNext.hidden;
        if (!oNext.hidden)
            oNext.textContent = aNextTitles[sStep];

        // the header's stepper follows
        document.querySelectorAll('.bx-install-stepper li').forEach(function (oItem) {
            var i = aSteps.indexOf(oItem.getAttribute('data-step'));
            if (-1 === i)
                return;
            oItem.classList.toggle('is-current', i === iStep);
            oItem.classList.toggle('is-done', i < iStep);
            if (i === iStep)
                oItem.setAttribute('aria-current', 'step');
            else
                oItem.removeAttribute('aria-current');
        });

        markSteps();
        if (bFocus) {
            var oFirst = sections(sStep)[0];
            var oInput = oFirst && oFirst.querySelector('input:not([type="hidden"]), select');
            window.scrollTo(0, 0);
            if (oInput)
                oInput.focus({preventScroll: true});
        }
    };

    document.querySelectorAll('.bx-install-stepper li').forEach(function (oItem) {
        var jump = function (e) {
            if (oItem.classList.contains('is-error') && !oSubmit.disabled) {
                e.preventDefault();
                show(oItem.dataset.step, true);
            }
        };
        oItem.addEventListener('click', jump);
        oItem.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ')
                jump(e);
        });
    });

    var clearWarning = function (oInput) {
        if (!oInput.hasAttribute('aria-invalid'))
            return;
        var oWarn = document.getElementById(oInput.id + '-error');
        if (oWarn)
            oWarn.remove();
        oInput.removeAttribute('aria-invalid');
        var sDesc = (oInput.getAttribute('aria-describedby') || '').replace(oInput.id + '-error', '').trim();
        if (sDesc)
            oInput.setAttribute('aria-describedby', sDesc);
        else
            oInput.removeAttribute('aria-describedby');
    };
    var warn = function (oInput, sMessage) {
        clearWarning(oInput);
        var oWarn = document.createElement('div');
        oWarn.className = 'bx-form-warn';
        oWarn.id = oInput.id + '-error';
        oWarn.textContent = sMessage;
        oInput.closest('.bx-form-input-wrapper').after(oWarn);
        oInput.setAttribute('aria-describedby', (oWarn.id + ' ' + (oInput.getAttribute('aria-describedby') || '')).trim());
        oInput.setAttribute('aria-invalid', 'true');
    };
    oForm.addEventListener('input', function (e) {
        if (!e.target.hasAttribute('aria-invalid'))
            return;
        clearWarning(e.target);
        var oMessage = document.querySelector('.bx-install-site-config .bx-install-error-message');
        if (oMessage && oMessage.dataset.step === sCurrent)
            oMessage.remove();
        markSteps();
    });

    // the browser's own checks of the step's fields, shown the way the server shows its messages
    var valid = function (sStep) {
        var oFirstBad = null;
        sections(sStep).forEach(function (oSection) {
            oSection.querySelectorAll('input, select').forEach(function (oInput) {
                if ('hidden' === oInput.type || 'checkbox' === oInput.type)
                    return;
                if (oInput.checkValidity())
                    return;
                var v = oInput.validity;
                warn(oInput, v.valueMissing ? oMessages.required : (v.typeMismatch && oMessages[oInput.type] ? oMessages[oInput.type] : oInput.validationMessage));
                if (!oFirstBad)
                    oFirstBad = oInput;
            });
        });
        markSteps();
        if (oFirstBad)
            oFirstBad.focus();
        return !oFirstBad;
    };

    oNext.addEventListener('click', function () {
        if (valid(sCurrent))
            show(aSteps[aSteps.indexOf(sCurrent) + 1], true);
    });
    oBack.addEventListener('click', function () {
        show(aSteps[aSteps.indexOf(sCurrent) - 1], true);
    });
    // Enter in a field goes to the next step instead of sending the form early
    oForm.addEventListener('keydown', function (e) {
        if ('Enter' === e.key && !e.isComposing && 'INPUT' === e.target.tagName && 'checkbox' !== e.target.type && !oNext.hidden) {
            e.preventDefault();
            oNext.click();
        }
    });

    // after the server sent the form back, open the step with the first message
    var oError = oForm.querySelector('[aria-invalid="true"]');
    var oErrorSection = oError && oError.closest('.bx-form-section-wrapper[data-step]');
    show(oErrorSection ? oErrorSection.getAttribute('data-step') : (document.querySelector('.bx-install-error-message') ? 'database' : aSteps[0]), false);
    if (oError)
        oError.focus();

    // the module list: starter set, all, none, and how many are checked
    var oModules = oForm.querySelector('.bx-install-modules');
    if (oModules) {
        var aStarter = JSON.parse(oModules.getAttribute('data-starter') || '[]');
        var oCount = oModules.querySelector('.bx-install-modules-count');
        var aBoxes = function () { return oModules.querySelectorAll('input[type="checkbox"]:not(:disabled)'); };
        var count = function () {
            var n = 0;
            aBoxes().forEach(function (o) { if (o.checked) n++; });
            oCount.textContent = oCount.getAttribute('data-template').replace('{0}', n).replace('{1}', aBoxes().length);
            oSubmit.textContent = oSubmit.getAttribute('data-template').replace('{0}', n);
        };
        oModules.addEventListener('change', count);
        oModules.querySelectorAll('[data-select]').forEach(function (oButton) {
            oButton.addEventListener('click', function () {
                var sWhat = oButton.getAttribute('data-select');
                aBoxes().forEach(function (o) {
                    o.checked = 'all' === sWhat || ('starter' === sWhat && aStarter.indexOf(o.value) !== -1);
                });
                count();
            });
        });
        count();
    }

    // switching the language reloads the page: keep what was typed, passwords aside
    var sKey = 'bx-install-site-config';
    var save = function () {
        var o = {modules: []};
        oForm.querySelectorAll('input, select').forEach(function (oInput) {
            if (!oInput.name || 'password' === oInput.type || 'hidden' === oInput.type)
                return;
            if ('checkbox' === oInput.type) {
                if (oInput.checked)
                    o.modules.push(oInput.value);
            }
            else if ('language' !== oInput.name) {
                o[oInput.name] = oInput.value;
            }
        });
        try { sessionStorage.setItem(sKey, JSON.stringify(o)); } catch (e) {}
    };
    // the switcher is in the footer, after this script: listen on the document
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest('.bx-install-lang-item'))
            save();
    });

    var sSaved = null;
    try { sSaved = sessionStorage.getItem(sKey); sessionStorage.removeItem(sKey); } catch (e) {}
    if (sSaved && !document.querySelector('.bx-install-error-message')) {
        var o = JSON.parse(sSaved);
        oForm.querySelectorAll('input, select').forEach(function (oInput) {
            if ('checkbox' === oInput.type && !oInput.disabled)
                oInput.checked = o.modules.indexOf(oInput.value) !== -1;
            else if (oInput.name && 'password' !== oInput.type && 'hidden' !== oInput.type && Object.prototype.hasOwnProperty.call(o, oInput.name))
                oInput.value = o[oInput.name];
        });
        if (oModules)
            oModules.dispatchEvent(new Event('change'));
    }

    // Keep password inputs in this document through a failed attempt.
    oForm.addEventListener('submit', async function (e) {
        if (!window.fetch)
            return;
        e.preventDefault();
        if (oSubmit.disabled)
            return;

        var oData = new FormData(oForm);
        oData.set(oSubmit.name, oSubmit.value);
        oForm.inert = true;
        oSubmit.disabled = true;
        oSubmit.setAttribute('aria-busy', 'true');
        var oResult;
        try {
            var oResponse = await fetch(oForm.action, {
                method: 'POST', body: oData, headers: {Accept: 'application/json'}, redirect: 'error'
            });
            oResult = await oResponse.json();
            if (oResponse.ok && oResult.ok === true) {
                window.location.assign('index.php?action=modules');
                return;
            }
            if (!oResponse.ok || !oResult.errors)
                throw new Error();
        } catch (e) {
            oResult = {step: sCurrent, errors: {general: <?php echo json_encode(_t('_sys_inst_modules_network_error')); ?>}};
        }
        oForm.inert = false;
        oSubmit.disabled = false;
        oSubmit.removeAttribute('aria-busy');

        var oMessage = document.querySelector('.bx-install-site-config .bx-install-error-message');
        if (!oMessage) {
            oMessage = document.createElement('div');
            oMessage.className = 'bx-install-error-message';
            oMessage.setAttribute('role', 'alert');
            oForm.before(oMessage);
        }
        oMessage.textContent = oResult.errors.general || '';
        oForm.querySelectorAll('input, select').forEach(function (oInput) {
            clearWarning(oInput);
            if (Object.prototype.hasOwnProperty.call(oResult.errors, oInput.name))
                warn(oInput, oResult.errors[oInput.name]);
        });
        var oBad = oForm.querySelector('[aria-invalid="true"]');
        var sStep = oBad ? oBad.closest('[data-step]').dataset.step : oResult.step;
        if (oMessage.textContent)
            oMessage.dataset.step = sStep;
        else
            oMessage.remove();
        show(sStep, true);
        if (oBad)
            oBad.focus();
    });
})();
</script>
