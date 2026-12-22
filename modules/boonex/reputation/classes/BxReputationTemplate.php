<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Reputation Reputation
 * @ingroup     UnaModules
 *
 * @{
 */

class BxReputationTemplate extends BxBaseModNotificationsTemplate
{
    private $_aHomePoints = [];

    public function __construct(&$oConfig, &$oDb)
    {
        parent::__construct($oConfig, $oDb);
    }

    public function getBlockActions($iStart = 0, $iLimit = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        if(!$iLimit)
            $iLimit = !$this->_bIsApi ? (int)getParam($CNF['PARAM_ACTIONS_LIMIT']) : 9999;

        $aHandlers = $this->_oDb->getHandlers([
            'type' => 'all', 
            'active' => true,
            'start' => $iStart,
            'limit' => $iLimit + 1
        ]);

        $aTmplVarsActions = [];
        foreach($aHandlers as $aHandler) {
            $aTmplVarsActions[] = [
                'action' => _t('_bx_reputation_txt_unit_action_value', $this->_oModule->getUnitTitle($aHandler['alert_unit']), $this->_oModule->getActionTitle($aHandler['alert_action'])),
                'points_active' => ($iPa = (int)$aHandler['points_active']) > 0 ? '+' . $iPa : (string)$iPa,
                'points_passive' => ($iPp = (int)$aHandler['points_passive']) > 0 ? '+' . $iPp : (string)$iPp
            ];
        }

        if($this->_bIsApi)
            return $aTmplVarsActions;

        $oPaginate = new BxTemplPaginate([
            'start' => $iStart,
            'per_page' => $iLimit,
            'on_change_page' => "return !loadDynamicBlockAutoPaginate(this, '{start}', '{per_page}')"
        ]);
        $oPaginate->setNumFromDataArray($aTmplVarsActions);
        $sPaginate = $oPaginate->getSimplePaginate();

        $this->addCss(['main.css', 'home.css']);
        return $this->parseHtmlByName('block_actions.html', [
            'bx_repeat:actions' => $aTmplVarsActions,
            'bx_if:show_paginate' => [
                'condition' => !empty($sPaginate),
                'content' => [
                    'paginate' => $sPaginate
                ]
            ]
        ]);
    }

    public function getBlockLevels()
    {
        $aLevels = $this->_oDb->getLevels(['sample' => 'all', 'active' => true]);
        $aMetals = BxReputationConfig::levelMetals($aLevels);
        $aRows = [];
        foreach($aLevels as $aLevel) {
            $iStart = (int)$aLevel['points_in'];
            $aRows[] = [
                'id' => $aLevel['id'],
                'name' => $aLevel['name'],
                'title' => _t($aLevel['title']),
                'points_in' => $iStart,
                'points_out' => (int)$aLevel['points_out'],
            ] + $this->getLevelBadge($aLevel, $aMetals[$iStart]);
        }
        if($this->_bIsApi)
            return $aRows;

        $this->addCss(['home.css']);
        return $this->parseHtmlByName('block_levels.html', ['bx_repeat:levels' => $aRows]);
    }

    private function getLevelBadge($aLevel, $sMetal)
    {
        $sIcon = ($aLevel['icon'] ?? '') ?: 'flame';
        $oFunctions = BxTemplFunctions::getInstance();
        [$sFont, $sUrl, , $sHtml] = $oFunctions->getIcon($sIcon);
        if($this->_bIsApi)
            return [
                'metal' => $sMetal,
                'icon' => $sFont ? BxDolIconset::getObjectInstance()->getIcon($sFont) : ($sHtml ?: 'Flame'),
                'image' => $sUrl ?: '',
            ];

        return ['badge' => $this->parseHtmlByName('level_badge.html', [
            'metal' => $sMetal,
            'bx_if:image' => ['condition' => !!$sUrl, 'content' => ['url' => bx_html_attribute($sUrl)]],
            'bx_if:glyph' => ['condition' => !$sUrl, 'content' => ['icon' => $sHtml ?: $oFunctions->getIconAsHtml($sIcon)]],
        ])];
    }

    private function getHomePoints($iViewer)
    {
        return $this->_aHomePoints[$iViewer] ??= $this->_oDb->getPeriodPoints($iViewer) + [0 => $this->_oDb->getProfilePoints($iViewer)];
    }

    private function getHomeUrl($sUrl)
    {
        return ($this->_bIsApi ? '/' : BX_DOL_URL_ROOT) . ltrim(BxDolPermalinks::getInstance()->permalink($sUrl), '/');
    }

    public function getHomeScore($iViewer)
    {
        $oProfile = BxDolProfile::getInstance($iViewer);
        if(!$oProfile)
            return false;

        $aPoints = $this->getHomePoints($iViewer);
        $aLevels = $this->_oDb->getLevels(['sample' => 'all', 'active' => true]);
        $aAssigned = $this->_oDb->getLevels(['sample' => 'profile_id', 'profile_id' => $iViewer, 'context_id' => 0]);
        $aProgress = BxReputationConfig::homeProgress($aPoints[0], $aLevels, array_column($aAssigned, 'id'));
        $aLevel = $aProgress['level'];
        $aNext = $aProgress['next'];
        $sProgress = '';
        if($aNext) {
            $iLeft = $aNext['points_in'] - $aPoints[0];
            $sNext = _t($aNext['title']);
            $sProgress = $iLeft == 1 ? _t('_bx_reputation_home_one', $sNext) : _t('_bx_reputation_home_next', $iLeft, $sNext);
        }
        else if($aLevel)
            $sProgress = _t('_bx_reputation_home_highest');

        $aData = [
            'name' => $oProfile->getDisplayName(),
            'level' => $aLevel ? _t($aLevel['title']) : _t('_bx_reputation'),
            'percent' => $aProgress['percent'],
            'progress' => $sProgress,
            'history' => _t('_bx_reputation_page_title_sys_history'),
            'history_url' => $this->getHomeUrl($this->_oConfig->CNF['URL_HISTORY']),
            'levels' => _t('_bx_reputation_home_levels'),
            'levels_url' => $this->getHomeUrl('page.php?i=points-info'),
        ];
        $aCounts = [];
        foreach([0 => '_bx_reputation_home_total', 7 => '_bx_reputation_page_block_title_leaderboard_week', 30 => '_bx_reputation_page_block_title_leaderboard_month'] as $iDays => $sKey)
            $aCounts[] = ['title' => _t($sKey), 'score' => ($iDays && $aPoints[$iDays] > 0 ? '+' : '') . $aPoints[$iDays]];

        $aData += $this->getLevelBadge($aLevel, $aProgress['metal']);
        if($this->_bIsApi)
            return $aData + ['counts' => $aCounts];

        $this->addCss(['home.css']);
        $aData['name'] = htmlspecialchars($aData['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
        return $this->parseHtmlByName('home_score.html', $aData + [
            'bx_repeat:counts' => $aCounts,
            'bx_if:progress' => ['condition' => !!$sProgress, 'content' => $aData]
        ]);
    }

    public function getHomeLeaders($iViewer, $iHiddenOn)
    {
        $aPoints = $this->getHomePoints($iViewer);
        $iLimit = max(1, min(3, (int)getParam($this->_oConfig->CNF['PARAM_LEADERBOARD_LIMIT'])));
        $aTabs = [];
        $aProfiles = [];
        foreach([7 => 'week', 30 => 'month', 0 => 'all_time'] as $iDays => $sPeriod) {
            $aRows = [];
            foreach($this->_oDb->getHomeLeaders($iDays, $iLimit, $iViewer, $aPoints[$iDays]) as $iId => $aEntry) {
                if(!isset($aProfiles[$iId])) {
                    $oProfile = BxDolProfile::getInstance($iId);
                    if(!$oProfile || !$oProfile->isActive())
                        continue;
                    $aProfiles[$iId] = $this->_bIsApi ? BxDolProfile::getData($oProfile) : [
                        'name' => htmlspecialchars($oProfile->getDisplayName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false),
                        'url' => bx_html_attribute($oProfile->getUrl()),
                        'avatar' => $oProfile->getUnit($iId, ['template' => ['name' => 'unit_wo_info', 'size' => 'icon']])
                    ];
                }
                $bMe = $iId == $iViewer;
                $aRows[] = [
                    'position' => (int)$aEntry['position'],
                    'score' => (int)$aEntry['points'],
                    'me' => $bMe,
                    'pinned' => !empty($aEntry['pinned']),
                    'label' => $bMe ? _t('_bx_reputation_home_you') : ($aProfiles[$iId]['name'] ?? $aProfiles[$iId]['display_name'])
                ] + ($this->_bIsApi ? ['profile' => $aProfiles[$iId]] : $aProfiles[$iId]);
            }

            $sTitle = '_bx_reputation_page_block_title_leaderboard_' . $sPeriod;
            $aTabs[] = $this->_bIsApi ? ['title' => _t($sTitle), 'rows' => $aRows] : [
                'title' => $sTitle,
                'period' => $sPeriod,
                'hidden_panel' => $aTabs ? 'hidden' : '',
                'bx_repeat:rows' => $aRows,
                'bx_if:empty' => ['condition' => !$aRows, 'content' => []]
            ];
        }
        $aData = [
            'title' => _t('_bx_reputation_page_block_title_leaderboard'),
            'more' => _t('_bx_reputation_home_more'),
            'url' => $this->getHomeUrl($this->_oConfig->CNF['URL_LEADERBOARD'])
        ];
        $aHidden = BxTemplPage::getHiddenOnNamesAPI($iHiddenOn);
        if($this->_bIsApi)
            return $aData + ['hidden_on' => $aHidden, 'tabs' => $aTabs, 'empty' => _t('_bx_reputation_home_empty')];

        $this->addCss(['home.css', 'ranks.css']);
        $this->addJs(['leaderboard.js']);
        return [
            'content' => $this->parseHtmlByName('home_leaders.html', ['menu' => $this->getPeriodsMenu($aTabs, $aTabs[0]['period']), 'bx_repeat:panels' => $aTabs]),
            'class' => implode(' ', array_map(static fn($sName) => 'bx-def-media-' . $sName . '-hide', $aHidden)),
            'buttons' => [['href' => $aData['url'], 'title' => $aData['more'], 'size' => 'mini', 'class' => 'bx-btn-capsule bx-db-more']]
        ];
    }

    public function getBlockSummary($iProfileId, $iContextId = 0)
    {
        $CNF = &$this->_oConfig->CNF;

        $oProfile = BxDolProfile::getInstance($iProfileId);
        if(!$oProfile)
            return false;

        $aProfileInfo = $this->_oDb->getProfiles([
            'sample' => 'profile_id', 
            'profile_id' => $iProfileId, 
            'context_id' => $iContextId
        ]);
        $bProfileInfo = !empty($aProfileInfo) && is_array($aProfileInfo);
        $aProfileLevels = $this->_oDb->getLevels([
            'sample' => 'profile_id', 
            'profile_id' => $iProfileId,
            'context_id' => $iContextId
        ]);

        $oFunctions = BxTemplFunctions::getInstance();

        $aTmplVarsLevels = [];
        foreach($aProfileLevels as $aProfileLevel) {
            list($sIconFont, $sIconUrl, $sIconA, $sIconHtml) = $oFunctions->getIcon($aProfileLevel['icon']);
            $bIconFont = !empty($sIconFont);
            $bIconHtml = !empty($sIconHtml);

            $sTitle = _t($aProfileLevel['title']);

            $aTmplVarsLevels[] = !$this->_bIsApi ? [
                'bx_if:icon' => [
                    'condition' => $bIconFont || $bIconHtml,
                    'content' => [
                        'bx_if:icon_font' => [
                            'condition' => $bIconFont,
                            'content' => [
                                'icon' => $sIconFont
                            ]
                        ],
                        'bx_if:icon_html' => [
                            'condition' => $bIconHtml,
                            'content' => [
                                'icon' => $sIconHtml
                            ]
                        ],
                    ]
                ],
                'title' => $sTitle
            ] : [
                'name' => $aProfileLevel['name'],
                'title' => $sTitle,
                'icon' => $bIconHtml ? $sIconHtml : '',
            ];
        }

        $iProfilePoints = $bProfileInfo ? (int)$aProfileInfo['points'] : 0;

        if($this->_bIsApi) {
            $aPeriods = $this->_oDb->getPeriodPoints($iProfileId, $iContextId);
            return [
                'points_7d' => $aPeriods[7],
                'points_30d' => $aPeriods[30],
                'author_data' => BxDolProfile::getData($iProfileId, ['with_online' => true]),
                'points' => $iProfilePoints,
                'points_label' => _t('_bx_reputation_txt_points'),
                'history_url' => '/' . ltrim(BxDolPermalinks::getInstance()->permalink($CNF['URL_HISTORY']), '/'),
                'levels' => $aTmplVarsLevels,
                'actions_list' => $this->getBlockActions(),
                'levels_list' => $this->getBlockLevels()
            ];
        }

        return $this->parseHtmlByName('block_summary.html', [
            'profile_image' => $oProfile->getUnit($iProfileId, ['template' => ['name' => 'unit_wo_info', 'size' => 'ava']]),
            'profile_name' => $oProfile->getDisplayName(),
            'points' => $iProfilePoints,
            'history_url' => BxDolPermalinks::getInstance()->permalink($CNF['URL_HISTORY']),
            'bx_repeat:levels' => $aTmplVarsLevels
        ]);
    }

    public function getBlockHistory($iProfileId, $iContextId = 0, $iStart = 0, $iLimit = 0)
    {
        $CNF = &$this->_oConfig->CNF;
        $oModule = $this->getModule();

        if(!$iLimit)
            $iLimit = !$this->_bIsApi ? (int)getParam($CNF['PARAM_HISTORY_LIMIT']) : 9999;

        $aItems = $this->_oDb->getEvents([
            'sample' => 'owner_id', 
            'owner_id' => $iProfileId,
            'context_id' => ($iContextId = (int)$iContextId) ? $iContextId : false,
            'start' => $iStart,
            'limit' => $iLimit + 1
        ]);

        $aTmplVarsItems = [];        
        foreach($aItems as $aItem) {
            $aTmplVarsItems[] = [
                'unit' => $oModule->getUnitTitle($aItem['type']),
                'action' => $oModule->getActionTitle($aItem['action']),
                'points' => ($iPoints = (int)$aItem['points']) > 0 ? '+' . $iPoints : '-' . abs($iPoints),
                'date' => $this->_bIsApi ? $aItem['date'] : bx_time_js($aItem['date'])
            ];
        }

        if($this->_bIsApi)
            return [
                bx_api_get_block('reputation_history', $aTmplVarsItems)
            ];

        $oPaginate = new BxTemplPaginate([
            'start' => $iStart,
            'per_page' => $iLimit,
            'on_change_page' => "return !loadDynamicBlockAutoPaginate(this, '{start}', '{per_page}')"
        ]);
        $oPaginate->setNumFromDataArray($aTmplVarsItems);
        $sPaginate = $oPaginate->getSimplePaginate();

        $this->addCss(['main.css']);
        return $this->parseHtmlByName('block_history.html', [
            'bx_repeat:items' => $aTmplVarsItems,
            'bx_if:show_paginate' => [
                'condition' => !empty($sPaginate),
                'content' => [
                    'paginate' => $sPaginate
                ]
            ]
        ]);
    }

    private function getPeriodsMenu($aTabs, $sSelected)
    {
        $aItems = [];
        foreach($aTabs as $i => $aTab)
            $aItems[] = [
                'name' => $aTab['period'],
                'title' => $aTab['title'],
                'link' => 'javascript:void(0)',
                'onclick' => "return BxReputationLeaderboard.selectPeriod(this, '" . $aTab['period'] . "')",
                'attrs_add' => 'aria-pressed="' . ($aTab['period'] === $sSelected ? 'true' : 'false') . '"'
            ];

        $oMenu = new BxTemplMenu(['menu_items' => $aItems], $this);
        $oMenu->setTemplateById(BX_DB_MENU_TEMPLATE_TABS);
        $oMenu->setSelected('', $sSelected);
        return $oMenu->getCode();
    }

    private function getStandingsBlock($aParams, $iLimit)
    {
        $aPeriods = [0 => 'all_time', 7 => 'week', 30 => 'month'];
        $iDays = (int)($aParams['days'] ?? 0);
        if(!isset($aPeriods[$iDays]))
            $iDays = 0;
        $iContext = (int)($aParams['context_id'] ?? 0);
        $iViewer = (int)bx_get_logged_profile_id();
        $aScores = $this->_oDb->getStandings($iDays, $iLimit, $iViewer, $iContext, trim((string)($aParams['username'] ?? '')));
        $aViewer = $aScores['viewer'];
        $aRows = [];
        foreach($aScores['rows'] as $iId => $aRow) {
            $oProfile = BxDolProfile::getInstance($iId);
            if(!$oProfile || !$oProfile->isActive())
                continue;

            $iPoints = (int)$aRow['points'];
            $bMe = $iViewer === (int)$iId;
            $aRows[] = [
                'position' => (int)$aRow['position'],
                'me' => $bMe,
                'percent' => $aScores['maximum'] ? round(100 * max(0, $iPoints) / $aScores['maximum'], 2) : 0,
                'sign' => $iDays ? ($iPoints > 0 ? '+' : '-') : '',
                'points' => $iDays ? abs($iPoints) : $iPoints,
            ] + ($this->_bIsApi ? ['unit' => BxDolProfile::getData($oProfile)] : [
                'avatar' => $oProfile->getUnit($iId, ['template' => ['name' => 'unit_wo_info', 'size' => 'icon']]),
                'url' => bx_html_attribute($oProfile->getUrl()),
                'label' => htmlspecialchars($oProfile->getDisplayName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false),
                'bx_if:you' => ['condition' => $bMe, 'content' => []],
            ]);
        }

        $aTabs = [];
        foreach($aPeriods as $iPeriod => $sPeriod) {
            $sKey = '_bx_reputation_page_block_title_leaderboard_' . $sPeriod;
            $aTabs[] = ['period' => $this->_bIsApi ? (string)$iPeriod : 'd-' . $iPeriod, 'title' => $this->_bIsApi ? _t($sKey) : $sKey];
        }
        $sSearch = _t('_bx_reputation_leaderboard_search');
        $sRank = $aViewer ? '#' . $aViewer['position'] : '—';
        $iScore = (int)($aViewer['points'] ?? 0);
        if($this->_bIsApi)
            return [
                'days' => $iDays,
                'context_id' => $iContext,
                'profiles' => $aRows,
                'periods' => $aTabs,
                'viewer' => $iViewer ? ['rank' => $sRank, 'points' => $iScore] : null,
                'labels' => [
                    'title' => _t('_bx_reputation_page_block_title_leaderboard'),
                    'rank' => _t('_bx_reputation_leaderboard_rank'),
                    'points' => _t('_bx_reputation_grid_column_title_mng_lb_points'),
                    'search' => $sSearch,
                    'you' => _t('_bx_reputation_home_you'),
                    'empty' => _t('_Empty'),
                ],
                'request_url' => '/api.php?r=' . $this->_oConfig->getName() . '/get_leaderboard/&params[]=',
            ] + (!empty($aParams['filters']) ? [
                'filter_form' => ['name' => 'filterform', 'data' => $this->getFiltersLeaderboard($aParams)]
            ] : []);

        $this->addCss(['home.css', 'ranks.css']);
        $this->addJs(['leaderboard.js']);
        return ['content' => $this->parseHtmlByName('standings.html', [
            'menu' => $this->getPeriodsMenu($aTabs, 'd-' . $iDays),
            'endpoint' => bx_html_attribute(BX_DOL_URL_ROOT . $this->_oConfig->getBaseUri() . 'get_leaderboard'),
            'context' => $iContext,
            'days' => $iDays,
            'search' => bx_html_attribute($sSearch),
            'bx_if:viewer' => ['condition' => !!$iViewer, 'content' => ['rank' => $sRank, 'points' => $iScore]],
            'bx_repeat:rows' => $aRows,
            'bx_if:empty' => ['condition' => !$aRows, 'content' => []],
        ])];
    }

    public function getBlockLeaderboard($aParams)
    {
        $CNF = &$this->_oConfig->CNF;

        $iContextId = $aParams['context_id'] ?? 0;
        $iDays = $aParams['days'] ?? 0;
        $sUsername = !empty($aParams['username']) ? $aParams['username'] : false;
        $iLimit = !empty($aParams['limit']) ? (int)$aParams['limit'] : (int)getParam($CNF['PARAM_LEADERBOARD_LIMIT']);
        $bGrowth = $iDays > 0;

        $sName = $aParams['name'] ?? $iContextId . '-' . $iDays;
        $bFilters = $aParams['filters'] ?? false;
        $bManage = $aParams['manage'] ?? false;

        if($bFilters || !empty($aParams['standings'])) {
            $aResult = $this->getStandingsBlock($aParams, $iLimit);
            if(!$this->_bIsApi && $bManage && $this->getModule()->checkAllowedManage($iContextId) === CHECK_ACTION_RESULT_ALLOWED)
                $aResult['buttons'][] = [
                    'title' => _t('_bx_reputation_txt_manage'),
                    'href' => BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink($CNF['URL_MANAGE'], ['context_id' => $iContextId])
                ];
            return $aResult;
        }

        if($bGrowth) 
            $aItems = $this->_oDb->getEventsStats([
                'context_id' => $iContextId,
                'days' => $iDays,
                'username' => $sUsername,
                'limit' => $iLimit
            ]);
        else
            $aItems = $this->_oDb->getProfiles([
                'sample' => 'stats',
                'context_id' => $iContextId,
                'username' => $sUsername,
                'limit' => $iLimit
            ]);

        $aTmplVarsProfiles = [];
        foreach($aItems as $iProfileId => $aItem)
            if(($iPoints = (int)$aItem['points']) != 0 && ($iProfileId = abs($iProfileId)) && ($oProfile = BxDolProfile::getInstance($iProfileId)) !== false)
                $aTmplVarsProfiles[] = [
                    'position' => $aItem['position'] ?? 0,
                    'unit' => !$this->_bIsApi ? $oProfile->getUnit($iProfileId) : BxDolProfile::getData($oProfile),
                    'sign' => $bGrowth ? ($iPoints > 0 ? '+' : '-') : '',
                    'points' => $bGrowth ? abs($iPoints) : $iPoints
                ];

        if($this->_bIsApi)
            return [
                'days' => $iDays,
                'profiles' => $aTmplVarsProfiles,
            ];

        $this->addCss(['ranks.css']);
        $aResult = [
            'content' => $this->parseHtmlByName('block_leaderboard.html', [
                'html_id' => $this->_oConfig->getHtmlIds('leaderboard') . $sName,
                'bx_repeat:profiles' => $aTmplVarsProfiles,
                'bx_if:show_empty' => [
                    'condition' => !$aTmplVarsProfiles,
                    'content' => [
                        'empty' => MsgBox(_t('_Empty'))
                    ]
                ]
            ])
        ];

        if($bManage && $this->getModule()->checkAllowedManage($iContextId) === CHECK_ACTION_RESULT_ALLOWED)
            $aResult['buttons'][] = [
                'title' => _t('_bx_reputation_txt_manage'), 
                'href' => BX_DOL_URL_ROOT . BxDolPermalinks::getInstance()->permalink($CNF['URL_MANAGE'], ['context_id' => $iContextId])
            ];

        $this->addCss(['main.css']);
        return $aResult;
    }

    public function getFiltersLeaderboard($aParams)
    {
        $sJsObject = $this->_oConfig->getJsObject('leaderboard');

        $aForm = [
            'form_attrs' => [
                'name' => $this->_oConfig->getName() . '_filters',
            ],
            'inputs' => [
                'days' => [
                    'name' => 'days',
                    'type' => 'select',
                    'caption' => _t('_bx_reputation_form_filters_input_days'),
                    'values' => [
                        ['key' => 'd-0', 'value' => _t('_bx_reputation_form_filters_input_days_0')],
                        ['key' => 'd-7', 'value' => _t('_bx_reputation_form_filters_input_days_7')],
                        ['key' => 'd-30', 'value' => _t('_bx_reputation_form_filters_input_days_30')]
                    ],
                    'value' => 'd-0',
                ],
                'username' => [
                    'name' => 'username',
                    'type' => 'text',
                    'caption' => _t('_bx_reputation_form_filters_input_username'),
                    'value' => '',
                ],
                'controls' => [
                    'name' => 'controls',
                    'type' => 'input_set',
                    [
                        'name' => 'apply',
                        'type' => 'button',
                        'value' => _t('_bx_reputation_form_filters_input_do_apply'),
                        'attrs' => ['onclick' => $sJsObject . '.onFiltersApply(this)']
                    ],
                    [
                        'name' => 'reset',
                        'type' => 'button',
                        'value' => _t('_bx_reputation_form_filters_input_do_reset'),
                        'attrs' => ['onclick' => $sJsObject . '.onFiltersReset(this)', 'class' => 'bx-def-margin-sec-left']
                    ]
                ],
            ]
        ];
        $oForm = new BxTemplFormView($aForm);

        if($this->_bIsApi) {
            unset($oForm->aInputs['controls']);

            return $oForm->getCodeApi();
        }

        $sViewFiltersPopupId = $this->_oConfig->getHtmlIds('filters_popup');
        $sViewFiltersPopupContent = $this->parseHtmlByName('popup_filters.html', [
            'js_object' => $sJsObject,
            'content' => $oForm->genRows()
        ]);

        return BxTemplFunctions::getInstance()->transBox($sViewFiltersPopupId, $sViewFiltersPopupContent, true);
    }
}

/** @} */
