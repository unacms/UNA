/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Feedback Feedback
 * @ingroup     UnaModules
 *
 * @{
 */

function BxFdbQuestion(oOptions) {
    this._sActionsUrl = oOptions.sActionUrl;
    this._sObjName = oOptions.sObjName == undefined ? 'oBxFdbQuestion' : oOptions.sObjName;

    this._sAnimationEffect = oOptions.sAnimationEffect == undefined ? 'slide' : oOptions.sAnimationEffect;
    this._iAnimationSpeed = oOptions.iAnimationSpeed == undefined ? 'slow' : oOptions.iAnimationSpeed;

    this._aHtmlIds = oOptions.aHtmlIds == undefined ? {} : oOptions.aHtmlIds;
    this._oRequestParams = oOptions.oRequestParams == undefined ? {} : oOptions.oRequestParams;
}

/**
 * Methods for 'Answers' custom field.
 */
BxFdbQuestion.prototype.answerAdd = function(oButton, sName) {
    var oField = $(oButton).parents('#bx-form-element-' + sName);

    var oIndex = oField.find("input[type = 'hidden'][name = '" + sName + "_ind']");
    var iIndex = oIndex.val();

    var sSample = oField.find('.bx-form-input-answer-sample:first').html().replace(/\|x\|/g, iIndex);

    oField.find('.bx-form-input-answer:last').after($(sSample));
    oIndex.val(parseInt(iIndex) + 1);
};

BxFdbQuestion.prototype.answerDelete = function(oButton) {
    $(oButton).parents('.bx-form-input-answer:first').remove();
};

/**
 * Internal methods.
 */
BxFdbQuestion.prototype._getDefaultParams = function() {
    var oDate = new Date();
    return {_t:oDate.getTime()};
};