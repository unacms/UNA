<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * The AI assistants of the signed-in account (BxDolAgentMark) in account settings > Connectors: each one's
 * name, whether others see it on what it adds, and disconnecting it. Only the account's own rows are listed and
 * changed.
 */
class BxDolGridAgentsClients extends BxTemplGrid
{
    protected $_iAccountId = 0;

    public function __construct ($aOptions, $oTemplate = false)
    {
        parent::__construct ($aOptions, $oTemplate);

        $this->_iAccountId = (int)getLoggedId();
        $this->addMarkers(['account_id' => $this->_iAccountId]);
        // the account is the signed-in one, never one a request names
        $this->_aQueryAppendExclude[] = 'account_id';
    }

    public function getCode ($isDisplayHeader = true)
    {
        return $this->_iAccountId ? parent::getCode($isDisplayHeader) : '';
    }

    public function performActionEdit()
    {
        $sAction = 'edit';

        $mixedIds = bx_get('ids');
        $iId = (int)(is_array($mixedIds) ? reset($mixedIds) : bx_get('id'));
        $aClient = $this->_iAccountId && $iId ? BxDolAgentMarkQuery::getInstance()->getClientById($iId, $this->_iAccountId) : [];
        if (!$aClient)
            return $this->_getErrorResult(_t('_sys_txt_access_denied'));

        $oForm = new BxTemplFormView($this->_getNameForm($sAction, $aClient));
        $oForm->initChecker();

        if ($oForm->isSubmittedAndValid()) {
            if (!BxDolAgentMark::updateClient($iId, $this->_iAccountId, ['name' => $oForm->getCleanValue('name')]))
                return $this->_getErrorResult(_t('_sys_agents_clients_err_name', BxDolAgentMark::NAME_MAX));

            return $this->_bIsApi ? [] : $this->_getActionResult(['grid' => $this->getCode(false), 'blink' => $iId]);
        }

        if ($this->_bIsApi)
            return [
                bx_api_get_block('form', $oForm->getCodeAPI(), [
                    'ext' => [
                        'name' => 'system',
                        'title' => _t('_sys_agents_clients_popup_edit'),
                        'request' => ['url' => $this->getFormCallBackUrlAPI($sAction, $iId), 'immutable' => true],
                    ],
                ]),
            ];

        $sContent = $this->_oFunctions->popupBox('sys-agents-client-edit', _t('_sys_agents_clients_popup_edit'), $this->_oTemplate->parseHtmlByName('api_token_form.html', [
            'form_id' => $oForm->getId(),
            'form' => $oForm->getCode(true),
            'object' => $this->_sObject,
            'action' => $sAction,
        ]));

        return $this->_getActionResult(['popup' => ['html' => $sContent, 'options' => ['closeOnOuterClick' => false]]]);
    }

    public function getFormCallBackUrlAPI($sAction, $iId = 0)
    {
        return '/api.php?r=system/perfom_action_api/TemplServiceGrid/&params[]=&o=' . $this->_sObject . '&a=' . $sAction . '&id=' . (int)$iId;
    }

    /** An error of an action: a block for the apps, which show nothing else, a message on the site. */
    protected function _getErrorResult($sMsg)
    {
        return $this->_bIsApi ? [bx_api_get_block('msg', $sMsg)] : $this->_getActionResult(['msg' => $sMsg]);
    }

    protected function _getNameForm($sAction, $aClient)
    {
        return [
            'form_attrs' => [
                'id' => 'sys_agents_clients_' . $sAction,
                'action' => BX_DOL_URL_ROOT . bx_append_url_params('grid.php', [
                    'o' => $this->_sObject,
                    'a' => $sAction,
                    'id' => (int)$aClient['id'],
                    $this->_oTemplate->getCodeKey() => $this->_oTemplate->getCode(),
                ]),
                'method' => 'post',
            ],
            'params' => [
                'db' => [
                    'submit_name' => 'do_submit',
                ],
            ],
            'inputs' => [
                'name' => [
                    'type' => 'text',
                    'name' => 'name',
                    'caption' => _t('_sys_agents_clients_txt_name'),
                    'info' => _t('_sys_agents_clients_txt_name_info'),
                    'required' => true,
                    'value' => $aClient['name'],
                    'checker' => [
                        'func' => 'Length',
                        'params' => [1, BxDolAgentMark::NAME_MAX],
                        'error' => _t('_sys_agents_clients_err_name', BxDolAgentMark::NAME_MAX),
                    ],
                    'db' => ['pass' => 'Xss'],
                ],
                'controls' => [
                    'type' => 'input_set',
                    [
                        'type' => 'submit',
                        'name' => 'do_submit',
                        'value' => _t('_sys_agents_clients_btn_save'),
                    ],
                    [
                        'type' => 'reset',
                        'name' => 'close',
                        'value' => _t('_sys_close'),
                        'attrs' => [
                            'class' => 'bx-def-margin-sec-left',
                            'onclick' => '$(\'.bx-popup-applied:visible\').dolPopupHide();',
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function _enable ($mixedId, $isChecked)
    {
        return $this->_iAccountId && BxDolAgentMark::updateClient((int)$mixedId, $this->_iAccountId, ['public' => $isChecked ? 1 : 0]);
    }

    /** Disconnects the assistant; what it added stays, with its name. */
    protected function _delete ($mixedId)
    {
        return $this->_iAccountId && BxDolAgentMark::disconnectClient((int)$mixedId, $this->_iAccountId);
    }

    /** An assistant whose marks only its person sees works all the same. */
    protected function _isRowDisabled($aRow)
    {
        return false;
    }

    protected function _getDataSqlOrderClause ($sOrderByFilter, $sOrderField, $sOrderDir, $bFieldsOnly = false)
    {
        $s = parent::_getDataSqlOrderClause($sOrderByFilter, $sOrderField, $sOrderDir, $bFieldsOnly);
        if ($s !== '')
            return $s;

        return $bFieldsOnly ? '`last_used` DESC' : ' ORDER BY `last_used` DESC';
    }

    protected function _getCellName ($mixedValue, $sKey, $aField, $aRow)
    {
        // the apps show it as plain text
        return parent::_getCellDefault($this->_bIsApi ? $mixedValue : bx_process_output($mixedValue), $sKey, $aField, $aRow);
    }

    protected function _getCellLastUsed ($mixedValue, $sKey, $aField, $aRow)
    {
        if ($this->_bIsApi)
            return ['type' => 'time', 'data' => (int)$mixedValue];

        return parent::_getCellDefault(bx_time_js($mixedValue), $sKey, $aField, $aRow);
    }
}

/** @} */
