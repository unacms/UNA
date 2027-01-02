<?php defined('BX_DOL') or die('hack attempt');

class BxBaseContextContent
{
    public function getCode($iContext)
    {
        if($iContext <= 0 || !BxDolContextContent::canReview($iContext)) {
            return MsgBox(_t('_sys_txt_access_denied'));
        }

        $oQuery = BxDolContextContentQuery::getInstance();
        $oKeys = BxDolKey::getInstance();
        $sSalt = 'context-review-' . $iContext . '-' . bx_get_logged_profile_id() . '-' . BxDolSession::getInstance()->getId();
        $sMessage = isset($_POST['context_action']) ? $this->submit($iContext, $sSalt) : '';
        $sToken = bx_html_attribute($oKeys->getNewKey(false, (int)getParam('sys_security_form_token_lifetime'), $sSalt));
        $aRows = $oQuery->pending($iContext, max(0, (int)bx_get('after')));
        $bNext = count($aRows) > 20;
        if($bNext) {
            array_pop($aRows);
        }

        $aItems = $this->reviewItems($iContext, $aRows, $sToken);

        return BxDolTemplate::getInstance()->parseHtmlByName('context_content.html', [
            'context' => htmlspecialchars_adv(BxDolProfile::getInstance($iContext)->getDisplayName()),
            'message' => $sMessage,
            'approval_label' => htmlspecialchars_adv(_t('_sys_context_review_enable')),
            'token' => $sToken,
            'checked' => $oQuery->enabled($iContext) ? 'checked' : '',
            'bx_repeat:items' => $aItems,
            'empty' => !$aItems ? _t('_sys_context_review_empty') : '',
            'bx_if:next' => ['condition' => $bNext, 'content' => [
                'url' => $bNext ? bx_html_attribute(bx_append_url_params(BxDolContextContent::reviewUrl($iContext),
                    ['after' => (int)end($aRows)['id']])) : ''
            ]]
        ]);
    }

    protected function submit($iContext, $sSalt)
    {
        $oKeys = BxDolKey::getInstance();
        $sToken = $_POST['review_token'] ?? '';
        if(!is_string($sToken) || !$sToken || !$oKeys->isKeyExists($sToken, $sSalt)) {
            return _t('_sys_txt_access_denied');
        }

        $oKeys->removeKey($sToken);
        if($_POST['context_action'] === 'configure') {
            BxDolContextContentQuery::getInstance()->configure($iContext, isset($_POST['require_approval']));
        } elseif($_POST['context_action'] !== 'approve' || !BxDolContextContent::approve($iContext, (int)($_POST['review_id'] ?? 0))) {
            return _t('_sys_context_review_changed');
        }

        header('Location: ' . bx_absolute_url(BxDolContextContent::reviewUrl($iContext)), true, 303);
        exit;
    }

    protected function loadEntries($aRows)
    {
        // Fetch one batch per module, preserving the original queue order below.
        $aIds = $aConfigs = $aEntries = [];
        foreach($aRows as $aReview) {
            $aIds[$aReview['module']][] = $aReview['content_id'];
        }

        foreach($aIds as $sModule => $aContentIds) {
            $oModule = BxDolContextContent::module($sModule);
            if(!$oModule) {
                continue;
            }

            $aConfigs[$sModule] = $oModule->_oConfig->CNF;
            $aEntries[$sModule] = $oModule->_oDb->getContentInfoByIds($aContentIds);
        }

        return [$aConfigs, $aEntries];
    }

    protected function reviewItems($iContext, $aRows, $sToken)
    {
        [$aConfigs, $aEntries] = $this->loadEntries($aRows);
        $aItems = [];
        foreach($aRows as $aReview) {
            $sModule = $aReview['module'];
            if(!isset($aConfigs[$sModule])) {
                continue;
            }

            $aConfig = $aConfigs[$sModule];
            $iId = (int)$aReview['content_id'];
            $bEntry = $aReview['kind'] == 'entry';
            $aEntry = $aEntries[$sModule][$iId] ?? [];
            if(!$aEntry || $aEntry[$aConfig['FIELD_STATUS_ADMIN']] != 'pending') {
                continue;
            }

            $sField = $aConfig[$bEntry ? 'FIELD_ALLOW_VIEW_TO' : 'FIELD_OWNER_ID'];
            if((int)$aEntry[$sField] != ($bEntry ? -$iContext : $iContext)) {
                continue;
            }

            $sText = $aEntry[$aConfig['FIELD_TEXT']] ?? '';
            if(!$bEntry && !$sText) {
                $aData = unserialize($aEntry['content'], ['allowed_classes' => false]);
                $sText = $aData['text'] ?? '';
            }

            $aItems[] = [
                'id' => (int)$aReview['id'],
                'token' => $sToken,
                'title' => htmlspecialchars_adv(($aEntry[$aConfig['FIELD_TITLE'] ?? ''] ?? '') ?: $aReview['content_info_object'] . ' #' . $iId),
                'summary' => htmlspecialchars_adv(get_mb_substr(strip_tags($sText), 0, 500)),
                'site' => $aReview['site_pending'] ? _t('_sys_context_review_site') : ''
            ];
        }

        return $aItems;
    }
}
