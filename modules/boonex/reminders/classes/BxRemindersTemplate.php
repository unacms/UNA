<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Reminders Reminders
 * @ingroup     UnaModules
 *
 * @{
 */

class BxRemindersTemplate extends BxBaseModGeneralTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_reminders';

        parent::__construct($oConfig, $oDb);
    }

    public function getBlockView($iProfileId, $bApi = false)
    {
        $aEntries = $this->_oDb->getEntry(array('type' => 'rmd_pid', 'rmd_pid' => $iProfileId, 'visible' => true, 'full' => true));
        if(empty($aEntries) || !is_array($aEntries))
            return $bApi ? '' : MsgBox(_t('_Empty'));

        $aTmplVarsItems = array();
        foreach($aEntries as $aEntry) {
            $aParams = $this->_oModule->getEntryParams($aEntry);
            $sUrl = $this->_oModule->getEntryUrl($aEntry, $aParams);
            $bLink = $sUrl !== '' && (preg_match('~^https?://~i', $sUrl) || !preg_match('~^[^/?#]*:~', $sUrl));
            foreach (['profile_name', 'title'] as $sField)
                if (isset($aParams[$sField]))
                    $aParams[$sField] = bx_process_output($aParams[$sField], BX_DATA_TEXT, ['no_process_macros']);

            $sContent = bx_replace_markers(_t($aEntry['text']), $aParams);
            $aTmplVarsItems[] = [
                'id' => (int)$aEntry['id'],
                'bx_if:link' => ['condition' => $bLink, 'content' => [
                    'link' => bx_html_attribute($sUrl), 'content' => $sContent
                ]],
                'bx_if:plain' => ['condition' => !$bLink, 'content' => ['content' => $sContent]],
            ];
        }

        if (!$bApi)
            $this->addCss(array('view.css'));
        return $this->parseHtmlByName('block_view.html', array(
            'bx_repeat:items' => $aTmplVarsItems
        ));
    }
}

/** @} */
