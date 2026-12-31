<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxBaseStudioExperiments extends BxDolStudioExperiments
{
    protected $sUrl = BX_DOL_URL_STUDIO . 'experiments.php';

    public function getPageMenu($aMenu = [], $aMarkers = [])
    {
        return parent::getPageMenu([
            [
                'name' => 'settings', 'icon' => 'mi-cog.svg', 'icon_bg' => true,
                'link' => $this->sUrl, 'title' => _t('_adm_exp_features'), 'selected' => $this->sPage === 'settings'
            ],
            [
                'name' => 'updates', 'icon' => 'mi-str-updates.svg', 'icon_bg' => true,
                'link' => $this->sUrl . '?page=updates', 'title' => _t('_adm_exp_updates'), 'selected' => $this->sPage === 'updates'
            ]
        ]);
    }

    protected function getSettings()
    {
        $aFlag = $this->sSelected !== '' ? BxDolExperimentsQuery::getFlag($this->sSelected) : [];
        $aInputs = [
            'feature' => [
                'type' => 'text', 'name' => 'feature', 'caption' => _t('_adm_exp_key'), 'info' => _t('_adm_exp_help'),
                'attrs' => ['maxlength' => 64, 'required' => 'required'] + ($aFlag ? ['readonly' => 'readonly'] : []),
                'value' => $aFlag['name'] ?? ''
            ],
            'availability' => [
                'type' => 'select', 'name' => 'availability', 'caption' => _t('_adm_exp_mode'),
                'values' => ['off' => _t('_adm_exp_off'), 'on' => _t('_adm_exp_on'), 'test' => _t('_adm_exp_test')],
                'value' => $aFlag['mode'] ?? 'off'
            ],
            'percent_b' => [
                'type' => 'text', 'name' => 'percent_b', 'caption' => _t('_adm_exp_share'), 'info' => _t('_adm_exp_split'),
                'attrs' => ['inputmode' => 'numeric', 'maxlength' => 2, 'required' => 'required'],
                'value' => $aFlag['percent_b'] ?? 50
            ]
        ];
        if($aFlag)
            $aInputs['remove'] = ['type' => 'checkbox', 'name' => 'remove', 'caption' => _t('_adm_exp_remove'), 'value' => 'on'];

        $sAction = $this->sUrl . ($aFlag ? '?edit=' . rawurlencode($aFlag['name']) : '');
        $aBlocks = [[
            'caption' => $aFlag ? '_adm_exp_edit' : '_adm_exp_new',
            'content' => $this->getExperimentForm($sAction, $aInputs)
        ]];

        $oPager = new BxTemplPaginate([
            'start' => (int)($_GET['start'] ?? 0),
            'page_url' => $this->sUrl . '?start={start}'
        ]);
        $aRows = BxDolExperimentsQuery::getPage($oPager->getStart(), $oPager->getPerPage() + 1);
        $oPager->setNumFromDataArray($aRows);
        if(!$aRows && !$oPager->getStart())
            return $aBlocks;

        $aFlags = [];
        foreach($aRows as $aRow) {
            $aFlags[] = [
                'link' => $this->sUrl . '?edit=' . rawurlencode($aRow['name']),
                'name' => htmlspecialchars($aRow['name'], ENT_QUOTES, 'UTF-8'),
                'mode' => $aRow['mode'] === 'test' ? _t('_adm_exp_distribution', (int)$aRow['percent_b']) : _t('_adm_exp_' . $aRow['mode']),
                'variant' => BxDolExperiments::variantFor($aRow, getLoggedId())
            ];
        }

        $aBlocks[] = [
            'caption' => '_adm_exp_features',
            'content' => BxDolStudioTemplate::getInstance()->parseHtmlByName('experiments_list.html', [
                'bx_if:edit' => ['condition' => (bool)$aFlag, 'content' => ['new_url' => $this->sUrl]],
                'bx_repeat:flags' => $aFlags,
                'paginate' => $oPager->getSimplePaginate()
            ])
        ];
        return $aBlocks;
    }

    protected function getUpdates()
    {
        return [
            'caption' => '_adm_exp_updates',
            'content' => $this->getExperimentForm($this->sUrl . '?page=updates', [
                'channel' => [
                    'type' => 'select', 'name' => 'channel', 'caption' => _t('_adm_stg_cpt_option_sys_upgrade_channel'),
                    'info' => _t('_adm_exp_channel_help'), 'value' => getParam('sys_upgrade_channel'),
                    'values' => ['stable' => _t('_adm_exp_stable'), 'beta' => _t('_adm_exp_beta'), 'dev' => _t('_adm_exp_dev')]
                ]
            ])
        ];
    }

    protected function getExperimentForm($sAction, $aInputs)
    {
        $aInputs['save'] = ['type' => 'submit', 'name' => 'save', 'value' => _t('_adm_btn_settings_save')];
        $oForm = new BxTemplStudioFormView([
            'form_attrs' => ['id' => 'adm-experiments-' . $this->sPage, 'action' => $sAction, 'method' => 'post'],
            'params' => ['db' => ['submit_name' => 'save']],
            'inputs' => $aInputs
        ]);
        return ($this->sNotice !== '' ? MsgBox(_t($this->sNotice)) : '') . $oForm->getCode();
    }
}
