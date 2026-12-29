<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    BaseProfile Base classes for profile modules
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Profile based modules representation.
 */
class BxBaseModProfileTemplate extends BxBaseModGeneralTemplate
{
    protected $_sUnitDefault;    
    protected $_sUnitSizeDefault;

    protected $_sUnitClass;
    protected $_sUnitClassWithCover;
    protected $_sUnitClassWoInfo;
    protected $_sUnitClassWoInfoShowCase;
    protected $_sUnitClassShowCase;

    /*
     * Enable/Disable Letter based thumbnail in "Unit with Cover" only.
     */
    protected $_bLetterAvatar;

    /**
     * The gallery card (unit_with_cover.html) is drawn as the apps draw a profile's card (unit_card.html): a square
     * picture, the name, the friends and followers, and two buttons. People and organizations turn it on; the
     * modules of contexts (groups, events, spaces ...) keep the card with a cover.
     */
    protected $_bUnitCard;
    protected $_sUnitCard;
    protected $_aUnitCardTemplates;
    protected $_sUnitCardViewIcon;
    protected $_bCardImageChecked = false;
    
    function __construct(&$oConfig, &$oDb)
    {
        parent::__construct($oConfig, $oDb);

        $this->_sUnitDefault = 'unit.html';
        $this->_sUnitSizeDefault = 'thumb';
                
        $this->_sUnitClass = 'bx-base-pofile-unit';
        $this->_sUnitClassWithCover = 'bx-base-pofile-unit-with-cover';
        $this->_sUnitClassWoInfo = 'bx-base-pofile-unit-wo-info';
        $this->_sUnitClassWoInfoShowCase = 'bx-base-pofile-unit-wo-info bx-base-unit-showcase bx-base-pofile-unit-wo-info-showcase';
        $this->_sUnitClassShowCase = 'bx-base-pofile-unit-with-cover bx-base-unit-showcase bx-base-pofile-unit-showcase';

        $this->_bLetterAvatar = true;

        $this->_bUnitCard = false;
        $this->_sUnitCard = 'unit_card.html';
        $this->_aUnitCardTemplates = ['unit_with_cover.html', 'unit_with_cover_showcase.html'];
        $this->_sUnitCardViewIcon = 'user-circle';
    }

    public function addLocationBase()
    {
        parent::addLocationBase();

        $this->addLocation('mod_profile', BX_DIRECTORY_PATH_MODULES . 'base' . DIRECTORY_SEPARATOR . 'profile' . DIRECTORY_SEPARATOR, BX_DOL_URL_MODULES . 'base/profile/');
    }

    /**
     * Get profile unit
     */
    function unit ($aData, $isCheckPrivateContent = true, $mixedTemplate = false, $aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        list($sTemplate, $sTemplateSize) = is_array($mixedTemplate) ? $mixedTemplate : array($mixedTemplate, false);

        if(!empty($aParams['template_name']))
            $sTemplate = $aParams['template_name'];
        if(empty($sTemplate))
            $sTemplate = $this->_sUnitDefault;

        if(!empty($aParams['template_size']))
            $sTemplateSize = $aParams['template_size'];
        if(empty($sTemplateSize))
            $sTemplateSize = $this->_getUnitSize($aData, $sTemplate);

        /**
         * Allow use separate template for private profiles. 
         * These templates will be used if privacy field "Visible to" don't allow to view content.
         * To use them you need to create a template with a postfix "_private" and put it in specified module
         * Example: "unit_private.html" for "unit.html" or "unit_wo_links_private.html" for "unit_wo_links.html"
         */ 
        $oModule = $this->getModule();
        $bAllowedView = $oModule->serviceCheckAllowedViewForProfile($aData) === CHECK_ACTION_RESULT_ALLOWED;
        if (!$bAllowedView){
            $sTemplatePrivate = str_replace('.html', '_private.html' , $sTemplate);
            if($this->parseHtmlByName($sTemplatePrivate, array())){
                $sTemplate = $sTemplatePrivate;
            }
        }

        // check visibility
        $isAllowedViewCoverImage = ($oModule->checkAllowedViewCoverImage($aData) === CHECK_ACTION_RESULT_ALLOWED);
        $isAllowedViewProfileImage = ($oModule->checkAllowedViewProfileImage($aData) === CHECK_ACTION_RESULT_ALLOWED);
        $isProfilePublic = $this->isProfilePublic($aData);
        $bPublic = $isCheckPrivateContent && !empty($CNF['OBJECT_PRIVACY_VIEW']) ? $isProfilePublic : true;

        // prepare params
        $aParams = array_merge($aParams, [
            'is_allowed_view_cover_img' => $isAllowedViewCoverImage, 
            'is_allowed_view_profile_img' => $isAllowedViewProfileImage, 
            'is_profile_public' => $isProfilePublic,
        ]);

        // profile
        if (isset($aData['profile_id']))
            $oProfile = BxDolProfile::getInstance($aData['profile_id']);
        else
            $oProfile = BxDolProfile::getInstanceByContentAndType((int)$aData[$CNF['FIELD_ID']], $this->MODULE);
        
        $iProfile = $oProfile->id();

        // try to get template variables from cache; an API request builds them differently (badges as an array), so it has its own entry
        $sCacheKey = 'sprofile_unit_vars:' . $iProfile . ':' . $sTemplateSize . ':onl' . ($oProfile->isOnline() ? 1 : 0) . ':' . $sTemplate . ':avci' . ($isAllowedViewCoverImage ? '1' : '0') . ':avpi' . ($isAllowedViewProfileImage ? '1' : '0') . ':pp' . ($isProfilePublic ? '1' : '0') . ':api' . ($this->_bIsApi ? '1' : '0');
        $aVars = bx_content_cache_get($sCacheKey);
        if (null === $aVars) {
            // get template variables if not found in cache
            $aVars = $this->unitVars($aData, $isCheckPrivateContent, $mixedTemplate, $aParams);
            bx_content_cache_set($sCacheKey, $aVars);
        }

        // Loading depends on the placement, so keep it out of the shared profile cache.
        if($sTemplate === 'unit_wo_info_links.html')
            $aVars['bx_if:show_thumb_image']['content']['bx_if:lazy_image'] = [
                'condition' => !empty($aParams['lazy_image']) && $this->_isCounterIcon($sTemplate, $sTemplateSize),
                'content' => [true],
            ];

        // get snippet menu
        $bCard = $this->_isUnitCard($sTemplate);
        $bRow = !empty($aParams['suggestion_row']) && $sTemplate === 'unit_with_cover.html';
        $aParams['suggestion_row'] = $bRow;
        $aTmplVarsMeta = array();
        if($this->_isTemplateWithMeta($sTemplate)) {
            $aTmplVarsMeta = $this->getSnippetMenuVars ($iProfile, $bPublic, array_merge($aParams, ['card' => $bCard || $bRow]));
        }

        // snippet meta menu is never cached
        $aVars['bx_if:meta']['condition'] = !empty($aTmplVarsMeta);
        $aVars['bx_if:meta']['content'] = $aTmplVarsMeta;

        if ($bRow) {
            $sTemplate = 'unit_suggestion.html';
            $this->addCss('unit_suggestion.css');
            $aSummary = $bAllowedView && !empty($aTmplVarsMeta['count_key'])
                ? $this->getSuggestionSummary($iProfile, $aTmplVarsMeta['count_key']) : [];
            $aVars['bx_if:summary'] = ['condition' => !empty($aSummary), 'content' => $aSummary];
        }
        elseif ($bCard) {
            // Resolve ready images outside the shared unit cache.
            if ($sTemplateSize === 'card')
                $this->_resolveCardImage($aVars, $aData, $aParams);

            $aVars = array_merge($aVars, $this->_getUnitCardVars($aVars, $iProfile, !empty($aTmplVarsMeta['buttons'])));
            $sTemplate = $this->_sUnitCard;
            $this->addCss('unit_card.css');
        }

        $aExtras = [
            'module' => $oModule->getName(),
            'data' => $aData,
            'check_private_content' => $isCheckPrivateContent,
            'template' => $mixedTemplate,
            'params' => $aParams,

            'tmpl_name' => &$sTemplate,
            'tmpl_vars' => &$aVars,
            'tmpl_name_ref' => &$sTemplate,
            'tmpl_vars_ref' => &$aVars,

            'tmpl_name_ref' => &$sTemplate,
            'tmpl_vars_ref' => &$aVars,
            'tmpl_name_ref' => &$sTemplate,
            'tmpl_vars_ref' => &$aVars
        ];
        
        /**
         * @hooks
         * @hookdef hook-profile-unit 'profile', 'unit' - hook to override profile browsing unit
         * - $unit_name - equals `profile`
         * - $action - equals `unit`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `module` - [string] module name
         *      - `data` - [array] profile info array as key&value pairs
         *      - `check_private_content` - [boolean] check if it's a provate profile
         *      - `template` - [string] or [array] with template for profile unit
         *      - `params` - [array] additional params array as key&value pairs
         *      - `tmpl_name` - [string] by ref, template name, can be overridden in hook processing
         *      - `tmpl_vars` - [array] by ref, template parsable variables as key&value pairs, can be overridden in hook processing
         * @hook @ref hook-profile-unit
         */
        bx_alert('profile', 'unit', 0, 0, $aExtras);
        
        /**
         * @hooks
         * @hookdef hook-bx_base_profile-unit '{module_name}', 'unit' - hook to override profile browsing unit
         * It's equivalent to @ref hook-profile-unit
         * @hook @ref hook-bx_base_profile-unit
         */
        bx_alert($aExtras['module'], 'unit', 0, 0, $aExtras);
 
        return $this->parseHtmlByName($sTemplate, $aVars);
    }

    public function unitAPI($aData, $aParams = [])
    {
        return $this->getModule()->getDataAPI($aData, $aParams);
    }

    public function getBadgeImage($aData, $bSubstituteNoImage = false)
    {
        $CNF = &$this->_oConfig->CNF;

        return $this->_image($CNF['FIELD_BADGE'], $CNF['OBJECT_IMAGES_TRANSCODER_BADGE'], 'no-picture-thumb.png', $aData, $bSubstituteNoImage);
    }
    
    public function getBadgeLink($aData)
    {
        $CNF = &$this->_oConfig->CNF;

        $sLink = $aData[$CNF['FIELD_BADGE_LINK']];
        if(!$sLink && ($oProfile = BxDolProfile::getInstanceByContentAndType($aData[$CNF['FIELD_ID']], $this->_oConfig->getName())) !== false) 
            $sLink = $oProfile->getUrl();

        return $sLink;
    }

    public function getBadge($mixedData, $sSize = 'icon')
    {
        $CNF = &$this->_oConfig->CNF;

        if(!is_array($mixedData))
            $mixedData = $this->_oDb->getContentInfoById((int)$mixedData);

        $oModule = $this->getModule();
        if(!$mixedData || !$oModule->isBadge($mixedData) || $oModule->checkAllowedViewBadgeImage($mixedData) !== CHECK_ACTION_RESULT_ALLOWED)
            return $this->_bIsApi ? [] : '';

        $sBadgeUrl = $this->getBadgeImage($mixedData);
        if(empty($sBadgeUrl))
            return $this->_bIsApi ? [] : '';
        
        $aBadge = [
            'badge_url' => $sBadgeUrl,
            'badge_link' => $this->getBadgeLink($mixedData),
            'title_attr' => bx_html_attribute($mixedData[$CNF['FIELD_TITLE']])
        ];

        return $this->_bIsApi ? $aBadge : $this->parseHtmlByName('badge.html', array_merge([
            'size' => $sSize
        ], $aBadge));
    }

    function unitVars ($aData, $isCheckPrivateContent = true, $mixedTemplate = false, $aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        list($sTemplate, $sTemplateSize, $aTemplateVars) = is_array($mixedTemplate) ? $mixedTemplate : array($mixedTemplate, false, array());

        if(!empty($aParams['template_name']))
            $sTemplate = $aParams['template_name'];
        if(empty($sTemplate))
            $sTemplate = $this->_sUnitDefault;

        if(!empty($aParams['template_size']))
            $sTemplateSize = $aParams['template_size'];
        if(empty($sTemplateSize))
            $sTemplateSize = $this->_getUnitSize($aData, $sTemplate);

        if(!empty($aParams['template_vars']) && is_array($aParams['template_vars']))
            $aTemplateVars = $aParams['template_vars'];
        if(empty($aTemplateVars) || !is_array($aTemplateVars))
            $aTemplateVars = array();

        $oModule = $this->getModule();
        $iContentId = (int)$aData[$CNF['FIELD_ID']];

        $bPublic = $isCheckPrivateContent && !empty($CNF['OBJECT_PRIVACY_VIEW']) ? ($aParams['is_profile_public'] ?? false) : true;
        
        $oProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->MODULE);
        $iProfile = $oProfile->id();

        // get profile's url
        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $iContentId));

        // get profile's title
        $sTitle = $oModule->serviceProfileName($iContentId);
        $sTitleAttr = bx_html_attribute($sTitle);

        $sText = $sSummary = '';
        if(!empty($CNF['FIELD_TEXT']) && !empty($aData[$CNF['FIELD_TEXT']])) {
            $sText = $this->getText($aData);
            $sSummary = $this->getSummary($aData, $sTitle, $sText, $sUrl);
        }

        $sCoverUrl = '';
        if(!$isCheckPrivateContent || ($aParams['is_allowed_view_cover_img'] ?? false))
            $sCoverUrl = $this->urlCoverUnit($aData, false);
        $bCoverUrl = !empty($sCoverUrl);

        if(empty($sCoverUrl) && ($iCoverId = (int)getParam('sys_unit_cover_profile')) != 0)
            $sCoverUrl = BxDolTranscoder::getObjectInstance(BX_DOL_TRANSCODER_OBJ_COVER_UNIT_PROFILE)->getFileUrlById($iCoverId);
        if(empty($sCoverUrl))
            $sCoverUrl = $this->getImageUrl('cover.svg');

        // the unit is HTML: badges an API request gets as an array would be parsed as an error text
        $mixedBadges = $oModule->serviceGetBadges($iContentId, false, true);
        $sBadges = is_string($mixedBadges) ? $mixedBadges : '';

        $sThumbUrl = '';
        if($this->_isUnitThumb($aData, $sTemplate) && (!$isCheckPrivateContent || ($aParams['is_allowed_view_profile_img'] ?? false)))
            $sThumbUrl = $this->_getUnitThumbUrl($sTemplateSize, $aData, false);
        $bThumbUrl = !empty($sThumbUrl);

        // Only offer a second rendition for an already visible profile picture.
        // A cover fallback or a private photo must never acquire a srcset.
        $sThumb2x = $bThumbUrl && (($sTemplate === 'unit.html' && $sTemplateSize === 'thumb')
            || $this->_isAuthorThumb($sTemplate, $sTemplateSize))
            ? $this->urlAvatar($aData, false) : '';
        if($bThumbUrl && $this->_isCounterIcon($sTemplate, $sTemplateSize))
            $sThumb2x = $this->urlThumb($aData, false);

        // Before the cover fallback: an allowed cover never authorizes a profile picture.
        $aCardSources = $bThumbUrl && $sTemplateSize === 'card' && $this->_isUnitCard($sTemplate)
            ? $this->_getCardImageSources($aData, $sThumbUrl) : [];

        // a card with no picture of its own (a group, an event) shows its cover in the picture's place
        if(!$bThumbUrl && $bCoverUrl && $this->_isUnitCard($sTemplate)) {
            $sThumbUrl = $sCoverUrl;
            $bThumbUrl = true;
        }

        $aTmplVarsThumbnail = array(
            'class_size' => '',
            'bx_if:show_thumb_image' => array(
                'condition' => $bThumbUrl,
                'content' => array(
                    'class_size' => '',
                    'size' => $sTemplateSize,
                    'thumb_url' => $sThumbUrl,
                    'bx_if:card_sources' => [
                        'condition' => !empty($aCardSources),
                        'content' => $aCardSources,
                    ],
                    'bx_if:retina' => [
                        'condition' => !empty($sThumb2x) && $sThumb2x !== $sThumbUrl,
                        'content' => ['thumb_2x' => bx_html_attribute((string)$sThumb2x)],
                    ],
                )
            ),
            'bx_if:show_thumb_letter' => array(
                'condition' => !$bThumbUrl,
                'content' => array(
                    'class_size' => '',
                    'size' => $sTemplateSize,
                    'color' => implode(', ', BxDolTemplate::getColorCode($iProfile, 1.0)),
                    'letter' => mb_strtoupper(mb_substr($sTitle, 0, 1))
                )
            ),
            'bx_if:show_online' => array(
                'condition' => $oProfile->isOnline(),
                'content' => array()
            ),
            'size' => $sTemplateSize,
            'badges' => $sBadges,
            'thumb_url' => $bThumbUrl ? $sThumbUrl : $this->getImageUrl('no-picture-thumb.png'),
        );

        $sCoverData = $aData['cover_data'] ?? '';
        $sCoverSettings = $this->_getImageSettings($CNF['FIELD_COVER'], $sCoverData, 'unit_cover');

        return array_merge(array (
            'class' => $this->_getUnitClass($aData, $sTemplate) . (!$bCoverUrl ? ' bx-cover-empty' : ''),
            'id' => $iContentId,
            'public' => $bPublic,
            'bx_if:show_thumbnail' => array(
                // a card always has its picture's place filled: the letter where there is no picture and no cover
                'condition' => $bThumbUrl || $this->_bLetterAvatar || $this->_isUnitCard($sTemplate),
                'content' => $aTmplVarsThumbnail
            ),
            'cover_url' => $sCoverUrl,
            'cover_settings' => $sCoverSettings,
            'bx_if:show_cover' => array(
                'condition' => $bCoverUrl,
                'content' => array(
                    'cover_url' => $sCoverUrl,
                    'cover_settins' => $sCoverSettings,
                    'title' => $sTitle,
                )
            ),
            'content_url' => $bPublic ? $sUrl : 'javascript:void(0);',
            'content_click' => !$bPublic ? 'javascript:bx_alert(' . bx_js_string('"' . _t('_sys_access_denied_to_private_content') . '"') . ');' : '',
            'content_target' => !empty($aParams['link_target']) ? $aParams['link_target'] : '_self',
            'title' => $sTitle,
            'title_attr' => $sTitleAttr,
            'addon' => !empty($aData['addon']) ? $aData['addon'] : '',
            'module_name' => _t($CNF['T']['txt_sample_single']),
            'ts' => $aData[$CNF['FIELD_ADDED']],
            'bx_if:meta' => array(
                'condition' => !empty($aParams['snippet_menu_vars']),
                'content' => $aParams['snippet_menu_vars'] ?? [],
            ),
            'text' => $sText,
            'summary' => $sSummary,
        ), $aTmplVarsThumbnail, $aTemplateVars);
    }

    function isProfilePublic($aData)
    {
        $CNF = &$this->_oConfig->CNF;

        $oPrivacy = BxDolPrivacy::getObjectInstance($CNF['OBJECT_PRIVACY_VIEW']);
        if ($oPrivacy && !$oPrivacy->check($aData[$CNF['FIELD_ID']]) && !$oPrivacy->isPartiallyVisible($aData[$CNF['FIELD_ALLOW_VIEW_TO']]))
            return false;
        return true;
    }

    /**
     * One group of avatars for a profile's friends and followers together, shown before their counts on a card and
     * on the profile's page (BxBaseModProfileModule::getConnectionsPreviewIds); empty when there is nobody to show.
     */
    public function getConnectionsPreview ($iProfileId, $aShow = [])
    {
        $aTmplVarsProfiles = [];
        $aUnitParams = ['template' => ['name' => 'unit_wo_info_links', 'size' => 'icon']];
        if(!empty($aShow['lazy_images']))
            $aUnitParams['lazy_image'] = true;
        unset($aShow['lazy_images']);

        foreach($this->getModule()->getConnectionsPreviewIds($iProfileId, $aShow) as $iId) {
            if(($oProfile = BxDolProfile::getInstanceMagic($iId)) !== false) {
                $aTmplVarsProfiles[] = [
                    'unit' => $oProfile->getUnit(0, $aUnitParams)
                ];
            }
        }

        if(empty($aTmplVarsProfiles)) {
            return '';
        }

        return $this->parseHtmlByName('connections_preview.html', [
            'bx_repeat:profiles' => $aTmplVarsProfiles
        ]);
    }

    // Resolve viewer-specific metadata outside the shared profile unit cache.
    protected function getSuggestionSummary($iProfileId, $sKey)
    {
        $bMutual = $sKey === 'mutual_friends';
        $oConnection = BxDolConnection::getObjectInstance($bMutual ? 'sys_profiles_friends' : 'sys_profiles_subscriptions');
        if (!$oConnection) {
            return [];
        }

        $iViewer = bx_get_logged_profile_id();
        $iCount = $bMutual ? $oConnection->getCommonContentCount($iProfileId, $iViewer, true)
            : $oConnection->getConnectedInitiatorsCount($iProfileId);
        if (!$iCount) {
            return [];
        }

        $aProfiles = [];
        if ($bMutual) {
            foreach ($this->getModule()->getSuggestionMutuals($iProfileId) as $oProfile) {
                $aProfiles[] = ['unit' => $oProfile->getUnit(0, ['template' => ['name' => 'unit_wo_info_links', 'size' => 'icon'], 'lazy_image' => true])];
            }
        }
        return [
            'count' => _tn($bMutual ? '_sys_menu_item_title_sm_friends_mutual' : '_sys_menu_item_title_sm_subscribers', $iCount),
            'avatars' => $aProfiles ? $this->parseHtmlByName('connections_preview.html', ['bx_repeat:profiles' => $aProfiles]) : '',
        ];
    }

    function getSnippetMenuVars ($iProfileId, $bPublic = null, $aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        $oProfile = false;
        if(empty($CNF['OBJECT_MENU_SNIPPET_META']) || !($oProfile = BxDolProfile::getInstance($iProfileId)))
            return [];

        $oMetaMenu = BxDolMenu::getObjectInstance($CNF['OBJECT_MENU_SNIPPET_META'], $this);
        if(!$oMetaMenu) 
            return [];

        if ($bPublic === null) {
            $aData = $this->getModule()->serviceGetContentInfoById($oProfile->getContentId());
            $bPublic = $this->isProfilePublic($aData);
        }

        $oMetaMenu->setContentId($oProfile->getContentId());
        $oMetaMenu->setContentPublic($bPublic);
        if(isset($aParams['context']))
            $oMetaMenu->setContext($aParams['context']);

        $bCard = !empty($aParams['card']) && method_exists($oMetaMenu, 'setCard');
        if(method_exists($oMetaMenu, 'setCard')) {
            $oMetaMenu->setCard($bCard);
        }

        $bRow = !empty($aParams['suggestion_row']) && $oMetaMenu instanceof BxBaseModProfileMenuSnippetMeta;
        if ($bRow) {
            $oMetaMenu->setSuggestionRow();
        }

        $aResult = ['meta' => $oMetaMenu->getCode()];
        if ($bRow) {
            $aResult['count_key'] = $oMetaMenu->getSuggestionCountKey();
        }
        if($bCard) {
            $aResult['buttons'] = $oMetaMenu->getButtonsCount();
        }

        return $aResult;
    }

    /**
     * The parts of a profile's card (unit_card.html) which depend on the viewer, so they are never cached.
     */
    protected function _getUnitCardVars($aVars, $iProfile, $bButtons)
    {
        $bOwn = $iProfile && $iProfile == bx_get_logged_profile_id();

        // "View profile"; a group, an event or a space names itself (View group)
        $CNF = &$this->_oConfig->CNF;
        $sView = !empty($CNF['T']['txt_unit_view']) ? $CNF['T']['txt_unit_view'] : '_sys_profile_unit_view';
        // A person's card has no button of its own: it would only repeat the name's link, as an icon.
        $bViewButton = !empty($CNF['T']['txt_unit_view']);

        // a line under the name: an event's date
        $sSubtitle = !empty($aVars['date_start_f']) ? $aVars['date_start_f'] : '';

        return [
            'bx_if:show_subtitle' => [
                'condition' => $sSubtitle !== '',
                'content' => [
                    'subtitle' => $sSubtitle
                ]
            ],
            'bx_if:show_view' => [
                'condition' => !$bButtons && ($bViewButton || $bOwn),
                'content' => [
                    'bx_if:show_view_button' => [
                        'condition' => $bViewButton,
                        'content' => [
                            'content_url' => $aVars['content_url'],
                            'content_click' => $aVars['content_click'],
                            'view' => _t($sView),
                            'view_icon' => $this->_sUnitCardViewIcon,
                        ]
                    ],
                    'bx_if:show_you' => [
                        'condition' => $bOwn,
                        'content' => [
                            'you' => _t('_sys_profile_unit_you'),
                        ]
                    ],
                ]
            ],
        ];
    }

    protected function _resolveCardImage(&$aVars, $aData, $aParams)
    {
        $aConfig = &$this->_oConfig->CNF;
        // Outside a primed result set, keep the lookup budget to one image.
        if (($this->_bCardImageChecked && empty($aParams['card_images_primed'])) ||
            empty($aVars['bx_if:show_thumbnail']['content']['bx_if:show_thumb_image']['condition']))
            return;

        $this->_bCardImageChecked = true;
        if (empty($aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY']) || bx_is_api() || !bx_is_mobile())
            return;

        $aImage = &$aVars['bx_if:show_thumbnail']['content']['bx_if:show_thumb_image']['content'];
        $bCover = $aImage['thumb_url'] === $aVars['cover_url'];
        $sField = $aConfig[$bCover ? 'FIELD_COVER' : 'FIELD_PICTURE'] ?? '';
        if (empty($aParams[$bCover ? 'is_allowed_view_cover_img' : 'is_allowed_view_profile_img']) || empty($aData[$sField]))
            return;

        $oGallery = BxDolTranscoderImage::getObjectInstance($aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY']);
        if (!($oGallery instanceof BxDolTranscoderImage))
            return;

        $sUrl = $oGallery->getReadyMobileImageUrl($aData[$sField], $aImage['thumb_url']);
        if (!$sUrl)
            return;

        $aImage['thumb_url'] = $sUrl;
        if (!empty($aImage['bx_if:card_sources']['condition']))
            $aImage['bx_if:card_sources']['content']['gallery_src'] = bx_html_attribute($sUrl);
    }

    /**
     * Offer a smaller image for narrow cards. The browser knows the actual
     * slot width, including side columns and compact mode. Resize settings
     * are cached by the transcoders, and only the selected URL is requested.
     */
    protected function _getCardImageSources($aData, $sGalleryUrl)
    {
        $aConfig = &$this->_oConfig->CNF;
        if (bx_is_api() || empty($aConfig['FIELD_PICTURE']) || empty($aData[$aConfig['FIELD_PICTURE']]) ||
           empty($aConfig['OBJECT_IMAGES_TRANSCODER_AVATAR_BIG']) || empty($aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY']) ||
           preg_match('/[.]svg(?:[?#]|$)/i', $sGalleryUrl)) {
            return [];
        }

        $oAvatar = BxDolTranscoderImage::getObjectInstance($aConfig['OBJECT_IMAGES_TRANSCODER_AVATAR_BIG']);
        $oGallery = BxDolTranscoderImage::getObjectInstance($aConfig['OBJECT_IMAGES_TRANSCODER_GALLERY']);
        $iAvatar = $oAvatar ? (int)$oAvatar->getMaxResizeDimention('Resize', 'w') : 0;
        $iGallery = $oGallery ? (int)$oGallery->getMaxResizeDimention('Resize', 'w') : 0;
        if ($iAvatar <= 0 || $iAvatar >= $iGallery) {
            return [];
        }

        // The browser already accounts for pixel density when selecting a width
        // from srcset. Keep this candidate at its advertised width without
        // changing the shared transcoder used by other pictures.
        $oAvatar = clone $oAvatar;
        $oAvatar->forceDevicePixelRatio(1);

        // Defer the storage lookup to the signed image endpoint. Most desktop
        // cards never request the alternate image.
        $sAvatar = $oAvatar->getFileUrlNotReady($aData[$aConfig['FIELD_PICTURE']]);
        return [
            'avatar_src' => bx_html_attribute($sAvatar),
            'avatar_width' => $iAvatar,
            'gallery_src' => bx_html_attribute($sGalleryUrl),
            'gallery_width' => $iGallery,
        ];
    }

    public function usesCardImages($mixedTemplate)
    {
        $sTemplate = is_array($mixedTemplate) ? $mixedTemplate[0] : $mixedTemplate;
        return $this->_isUnitCard($sTemplate ?: $this->_sUnitDefault);
    }

    protected function _isUnitCard($sTemplateName = 'unit.html')
    {
        return $this->_bUnitCard && in_array($sTemplateName, $this->_aUnitCardTemplates);
    }

    /**
     * Get the picture of a profile's card: wider than the avatars, since the card shows it across its whole width.
     */
    public function urlCard ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;

        $sTranscoder = !empty($CNF['OBJECT_IMAGES_TRANSCODER_GALLERY']) ? $CNF['OBJECT_IMAGES_TRANSCODER_GALLERY'] : $CNF['OBJECT_IMAGES_TRANSCODER_AVATAR_BIG'];
        return $this->_image ($CNF['FIELD_PICTURE'], $sTranscoder, 'no-picture-preview.png', $aData, $bSubstituteNoImage);
    }

    function getBlockCover($aData, $aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;

        $oProfile = BxDolProfile::getInstanceByContentAndType($aData[$CNF['FIELD_ID']], $this->MODULE);
        if(!$oProfile)
            return '';

        $aTmplVars = $this->prepareCover($aData, array_merge($aParams, [
            'use_as_block' => true
        ]));
    
        $this->addCss(array('cover.css'));
        
        return $this->parseHtmlByName('cover_block.html', $aTmplVars);
    }
    
    function prepareCover($aData, $aParams = [])
    {
        $CNF = &$this->_oConfig->CNF;
        $oModule = $this->getModule();
        $sClass = isset($aParams['class']) ? $aParams['class'] : '';
        $sShowData = isset($aParams['show_data']) ? $aParams['show_data'] : '';
        $bShowCover = !isset($aParams['show_cover']) || $aParams['show_cover'] === true;
        $bShowAvatar = !isset($aParams['show_avatar']) || $aParams['show_avatar'] === true;
        $bShowBadge = $oModule->isBadge($aData) && (!isset($aParams['show_badge']) || $aParams['show_badge'] === true);
        $sAddCode = "";
        

        $bUseAsAuthor = isset($aParams['use_as_author']) && $aParams['use_as_author'] === true;
        $bUseAsBlock = $bUseAsAuthor || (isset($aParams['use_as_block']) && $aParams['use_as_block'] === true);

        if($bUseAsAuthor)
            $sClass .= ' bx-base-author';
        else
            BxDolTemplate::getInstance()->addInjection('injection_main_class', 'text', 'bx-base-profile-view');

        $bProfileViewAllowed = $oModule->checkAllowedView($aData) === CHECK_ACTION_RESULT_ALLOWED;

        if($oModule->checkAllowedViewProfileImage($aData) !== CHECK_ACTION_RESULT_ALLOWED)
            $aData[$CNF['FIELD_PICTURE']] = 0;

        if($oModule->checkAllowedViewCoverImage($aData) !== CHECK_ACTION_RESULT_ALLOWED)
            $aData[$CNF['FIELD_COVER']] = 0;

        $oProfile = BxDolProfile::getInstanceByContentAndType($aData[$CNF['FIELD_ID']], $this->MODULE);
        $iProfile = $oProfile->id();

        $sUrl = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_VIEW_ENTRY'] . '&id=' . $aData[$CNF['FIELD_ID']]));
        $sTitle = bx_process_output($oProfile->getDisplayName());

        //--- Process Cover
        $bTmplVarsShowCover = $bShowCover;
        $aTmplVarsShowCover = [];

        if($bTmplVarsShowCover) {
            $sCoverPopupId = $this->MODULE . '-popup-cover';
            $bIsAllowEditCover = $oModule->checkAllowedChangeCover($aData) === CHECK_ACTION_RESULT_ALLOWED;

            // A profile without a cover picture has the site's (Studio > Designer > Cover), else the template's art: not
            // the picture of the page it is shown on, which would differ from tab to tab and from the apps.
            $bUrlCover = false;
            $sUrlCover = $this->urlCover($aData, false);
            if(!$sUrlCover && ($iSiteCover = (int)getParam('sys_site_cover_common')) != 0)
                $sUrlCover = BxDolCover::getCoverImageUrl(['id' => $iSiteCover, 'transcoder' => BX_DOL_TRANSCODER_OBJ_COVER]);

            if(!empty($sUrlCover))
                $bUrlCover = true;
            else
                $sUrlCover = $this->getImageUrl('cover.svg');

            $sAddClassCover = "";
            if(isset($CNF['FIELD_COVER']) && isset($CNF['OBJECT_UPLOADERS_COVER']) && isset($CNF['OBJECT_STORAGE_COVER']) && isset($CNF['OBJECT_IMAGES_TRANSCODER_COVER'])){
                /**
                 * @hooks
                 * @hookdef hook-system-image_editor 'system', 'image_editor' - hook to override profile cover editor
                 * - $unit_name - equals `system`
                 * - $action - equals `image_editor`
                 * - $object_id - not used
                 * - $sender_id - not used
                 * - $extra_params - array of additional params with the following array keys:
                 *      - `module` - [string] module name
                 *      - `content_id` - [int] profile content id
                 *      - `is_allow_edit` - [boolean] if edit action is allowed to current user
                 *      - `image_type` - [string] image type equals to `cover`
                 *      - `image_url` - [string] image URL
                 *      - `uploader` - [string] uploader name
                 *      - `storage` - [string] storage name
                 *      - `transcoder` - [string] transcoder name
                 *      - `field` - [string] field name
                 *      - `is_background` - [boolean] if image is used as background, always `true`
                 *      - `add_class` - [string] by ref, class to add, can be overridden in hook processing
                 *      - `add_code` - [array] by ref, code to add, can be overridden in hook processing
                 * @hook @ref hook-system-image_editor
                 */
                bx_alert('system', 'image_editor', 0, 0, [
                   'module' => $oModule->getName(),
                   'content_id' => $aData[$CNF['FIELD_ID']],
                   'is_allow_edit' => $bIsAllowEditCover,
                   'image_type' => 'cover',
                   'image_url' => $CNF['FIELD_COVER'] && $aData[$CNF['FIELD_COVER']] ? $sUrlCover : '',
                   'uploader' => $CNF['OBJECT_UPLOADERS_COVER'][0],
                   'storage' => $CNF['OBJECT_STORAGE_COVER'],
                   'transcoder' => $CNF['OBJECT_IMAGES_TRANSCODER_COVER'],
                   'field' => $CNF['FIELD_COVER'],
                   'is_background' => true,

                   'add_class' => &$sAddClassCover,
                   'add_code' => &$sAddCode,

                   'add_class_ref' => &$sAddClassCover,
                   'add_code_ref' => &$sAddCode
                ]);
            }
            
            $sCoverTweak = '';
            $sUniqIdCover = genRndPwd (8, false);
            if ($bIsAllowEditCover && empty($sAddCode)){
                $sCoverTweak = $this->_prepareImage($aData, $sUniqIdCover, $CNF['OBJECT_UPLOADERS_COVER'], $CNF['OBJECT_STORAGE_COVER'], $CNF['FIELD_COVER'], true);
            }
            
            $aTmplVarsShowCover = [
                'cover_popup_id' => $sCoverPopupId,
                'cover_url' => $sUrlCover,
                'unique_id' => $sUniqIdCover,
                'cover_settins' => isset($CNF['FIELD_COVER_POSITION']) ? $this->_getImageSettings($CNF['FIELD_COVER'], $aData[$CNF['FIELD_COVER_POSITION']], 'page_cover') : '',
                'add_class' => $sAddClassCover,
                'img_class' => $sAddClassCover != '' ? 'bx-media-editable-src' : '',
            ];
        }
        else
            $sClass .= ' bx-no-cover';

        //--- Process Avatar
        $sUrlAvatar = $this->urlAvatarBig($aData, false);
        $bUrlAvatar = !empty($sUrlAvatar);

        $bTmplVarsShowAvatar = $bShowAvatar && ($bUrlAvatar || $this->_bLetterAvatar);
        $aTmplVarsShowAvatar = [];
        $sPicturePopup = '';

        if($bTmplVarsShowAvatar) {
            $sPicturePopupId = $this->MODULE . '-popup-picture';
            $bIsAllowEditPicture = $oModule->checkAllowedEdit($aData) === CHECK_ACTION_RESULT_ALLOWED;

            $sUrlPicture = $this->urlPicture ($aData);
            $sUrlPictureChange = bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=' . $CNF['URI_EDIT_ENTRY'] . '&id=' . $aData[$CNF['FIELD_ID']]));

            $sAddClassPicture = "";
            if(isset($CNF['FIELD_PICTURE']) && isset($CNF['OBJECT_UPLOADERS_PICTURE']) && isset($CNF['OBJECT_STORAGE']) && isset($CNF['OBJECT_IMAGES_TRANSCODER_THUMB'])){
                /**
                 * @hooks
                 * @hookdef hook-system-image_editor 'system', 'image_editor' - hook to override profile avatar editor
                 * - $unit_name - equals `system`
                 * - $action - equals `image_editor`
                 * - $object_id - not used
                 * - $sender_id - not used
                 * - $extra_params - array of additional params with the following array keys:
                 *      - `module` - [string] module name
                 *      - `content_id` - [int] profile content id
                 *      - `is_allow_edit` - [boolean] if edit action is allowed to current user
                 *      - `image_type` - [string] image type equals to `avatar`
                 *      - `image_url` - [string] image URL
                 *      - `uploader` - [string] uploader name
                 *      - `storage` - [string] storage name
                 *      - `transcoder` - [string] transcoder name
                 *      - `field` - [string] field name
                 *      - `is_background` - [boolean] if image used is as background, always `false`
                 *      - `add_class` - [string] by ref, class to add, can be overridden in hook processing
                 *      - `add_code` - [array] by ref, code to add, can be overridden in hook processing
                 * @hook @ref hook-system-image_editor
                 */
                bx_alert('system', 'image_editor', 0, 0, [
                   'module' => $oModule->getName(),
                   'content_id' => $aData[$CNF['FIELD_ID']],
                   'is_allow_edit' => $bIsAllowEditPicture,
                   'image_type' => 'avatar',
                   'image_url' => $CNF['FIELD_PICTURE'] && $aData[$CNF['FIELD_PICTURE']] ? $sUrlPicture : '',
                   'uploader' => $CNF['OBJECT_UPLOADERS_PICTURE'][0],
                   'storage' => $CNF['OBJECT_STORAGE'],
                   'transcoder' => $CNF['OBJECT_IMAGES_TRANSCODER_AVATAR_BIG'],
                   'field' => $CNF['FIELD_PICTURE'],
                   'is_background' => false,

                   'add_class' => &$sAddClassPicture,
                   'add_code' => &$sAddCode,

                   'add_class_ref' => &$sAddClassPicture,
                   'add_code_ref' => &$sAddCode,
                ]); 
            }
            
            $sPictureTweak = '';
            $sUniqIdPicture = genRndPwd (8, false);
            if ($bIsAllowEditPicture && empty($sAddCode)){
                $sPictureTweak = $this->_prepareImage($aData, $sUniqIdPicture, $CNF['OBJECT_UPLOADERS_PICTURE'], $CNF['OBJECT_STORAGE'], $CNF['FIELD_PICTURE'], false);
            }

            $bHasPicture = !empty($CNF['FIELD_PICTURE']) && !empty($aData[$CNF['FIELD_PICTURE']]);
            $bShowPicture = $bProfileViewAllowed && $bHasPicture && $sUrlPicture;
            $sPictureHref = $bShowPicture ? $sUrlPicture : '';
            if(!$bHasPicture && $bIsAllowEditPicture)
                $sPictureHref = $sUrlPictureChange;

            $aAvatarPopup = array(
                'condition' => $bShowPicture && $bUrlAvatar,
                'content' => [
                    'picture_popup_id' => $sPicturePopupId,
                    'picture_url' => $sUrlPicture,
                ]
            );
            $aTmplVarsShowAvatar = array(
                'add_class' => $sAddClassPicture,
                'title_attr' => bx_html_attribute($sTitle),
                'letter' => mb_strtoupper(mb_substr($sTitle, 0, 1)),
                'img_class' => $sAddClassPicture != '' ? 'bx-media-editable-src' : '',
                'ava_url' => $sUrlAvatar,
                'color' => implode(', ', BxDolTemplate::getColorCode($iProfile, 1.0)),
                
                'bx_if:show_ava_image' => array(
                    'condition' => $bUrlAvatar,
                    'content' => [true]
                ),
                'bx_if:show_ava_letter' => array(
                    'condition' => !$bUrlAvatar,
                    'content' => [true]
                ),
                'bx_if:show_online' => array(
                    'condition' => $oProfile->isOnline(),
                    'content' => [true]
                ),
                'bx_if:is_avatar' => $aAvatarPopup,
                'picture_avatar_url' => $bUrlAvatar ? $sUrlAvatar : $this->getImageUrl('no-picture-preview.png'),
                'unique_id' => $sUniqIdPicture,
                'picture_tweak' => $sPictureTweak, 
                'cover_settins' => isset($CNF['FIELD_PICTURE_POSITION']) ? $this->_getImageSettings($CNF['FIELD_PICTURE'], $aData[$CNF['FIELD_PICTURE_POSITION']], 'page_cover') : '',
                'picture_href' => $sPictureHref,
                'bx_if:picture_link_end' => ['condition' => !empty($sPictureHref), 'content' => [true]],
                'bx_if:picture_link' => [
                    'condition' => !empty($sPictureHref),
                    'content' => ['href' => bx_html_attribute($sPictureHref), 'bx_if:is_avatar' => $aAvatarPopup],
                ],
            );

            if($bShowPicture) {
                $sPicturePopup = BxTemplFunctions::getInstance()->transBox($sPicturePopupId, $this->parseHtmlByName('image_popup.html', [
                    'image_url' => $sUrlPicture,
                    'bx_if:lazy_picture' => ['condition' => !isLogged(), 'content' => [true]],
                    'title_attr' => bx_html_attribute($sTitle),
                ]), true, true);
            }
        }
        
        //--- Process Badge
        $bTmplVarsShowBadge = false;
        $aTmplVarsShowBadge = [];

        if($bShowBadge) {
            $sUrlBadge = $this->getBadgeImage($aData);

            if(($bTmplVarsShowBadge = !empty($sUrlBadge))) 
                $aTmplVarsShowBadge = [
                    'size' => 'ava-big',
                    'badge_url' => $sUrlBadge,
                    'badge_link' => $this->getBadgeLink($aData),
                    'title_attr' => bx_html_attribute($sTitle),
                ];
        }

        //--- Process Actions menu
        $sActionsMenu = '';
        if(!isset($aParams['show_menu_actions']) || $aParams['show_menu_actions'] === true) {
            $sActionsMenu = $oModule->serviceEntityAllActions([$aData[$CNF['FIELD_ID']], $aData]);
            if(!$sActionsMenu && ($oMenu = BxTemplMenu::getObjectInstance($CNF['OBJECT_MENU_ACTIONS_VIEW_ENTRY'], $this)) !== false)
                $sActionsMenu = $oMenu->getCode();
        }

        //--- The page's Search (a group's: in the group; a person's: what they created), after the actions,
        //--- as a section's Search is in its title row.
        if(!$bUseAsBlock && !empty($aParams['page']) && $aParams['page'] instanceof BxDolPage && ($aSearch = $aParams['page']->getSearchAction()))
            $sActionsMenu = $this->parseHtmlByName('cover_actions_search.html', [
                'search' => BxDolCover::getInstance(BxDolTemplate::getInstance())->getSearchButton($aSearch, 'self-start ms-2'),
                'actions' => $sActionsMenu,
            ]);

        //--- Process Meta menu
        $sMetaMenu = '';
        if((!isset($aParams['show_menu_meta']) || $aParams['show_menu_meta'] === true) && !empty($CNF['OBJECT_MENU_VIEW_ENTRY_META'])) {
            $oMetaMenu = BxTemplMenu::getObjectInstance($CNF['OBJECT_MENU_VIEW_ENTRY_META']);
            if($oMetaMenu !== false) {
                $oMetaMenu->setContentId($aData[$CNF['FIELD_ID']]);
                $oMetaMenu->setContentPublic($this->isProfilePublic($aData));
                $sMetaMenu = $oMetaMenu->getCode();
            }
        }

        $aTmplVars = [
            'module' => $this->_oConfig->getName(),
            'class' => trim($sClass),
            'id' => $aData[$CNF['FIELD_ID']],
            'content_url' => $sUrl,
            
            'title' => $sTitle,
            'bx_if:show_title_as_tag' => [
                'condition' => !$bUseAsAuthor,
                'content' => [
                    'title' => $sTitle,
                    'bx_if:show_badge' => [
                        'condition' => $bTmplVarsShowBadge,
                        'content' => $aTmplVarsShowBadge
                    ]
                ]
            ],
            'bx_if:show_title_as_text' => [
                'condition' => $bUseAsAuthor,
                'content' => [
                    'title' => $sTitle,
                    'bx_if:show_badge' => [
                        'condition' => $bTmplVarsShowBadge,
                        'content' => $aTmplVarsShowBadge
                    ]
                ]
            ],
            'bx_if:show_avatar' => [
                'condition' => $bTmplVarsShowAvatar,
                'content' => $aTmplVarsShowAvatar
            ],
            'bx_if:show_avatar_placeholder' => [
                'condition' => !$bTmplVarsShowAvatar,
                'content' => [true]
            ],
            'bx_if:show_badge' => [
                'condition' => $bTmplVarsShowBadge,
                'content' => $aTmplVarsShowBadge
            ],
            'badges' => $oModule->serviceGetBadges($aData[$CNF['FIELD_ID']]),
            'action_menu' => $sActionsMenu,
            'meta' => $sMetaMenu,
            'show_data' => $sShowData,
            'picture_popup' => $sPicturePopup,
            'additional_code' => $sAddCode,
            'cover_tweak' => $sCoverTweak,
        ];
        
        $bShowClickable = !isset($aParams['show_clickable']) || $aParams['show_clickable'] === true; //--- Is available for UseAsBlock appearance only.
        
        if($bUseAsBlock && $bShowClickable)
            $sClass .= ' bx-clickable';

        if($bUseAsBlock)
            $aTmplVars = array_merge($aTmplVars, [
                'bx_if:show_clickable' => [
                    'condition' => $bShowClickable,
                    'content' => [
                        'content_url' => $sUrl
                    ]
                ],
                'bx_if:show_cover' => [
                    'condition' => $bTmplVarsShowCover,
                    'content' => $aTmplVarsShowCover
                ],
                'bx_if:show_text' => [
                    'condition' => !isset($aParams['show_text']) || $aParams['show_text'] === true,
                    'content' => [
                        'text' => isset($CNF['FIELD_TEXT']) ? strmaxtextlen(strip_tags($aData[$CNF['FIELD_TEXT']]), 150) : ''
                    ]
                ]
            ]);
        else
            $aTmplVars = array_merge($aTmplVars, $aTmplVarsShowCover, [
                'bx_if:show_cover' => [
                    'condition' => $bUrlCover,
                    'content' => [true]
                ],
                // Preload only a visible page cover, after the module's image permissions.
                'bx_if:preload_cover' => [
                    'condition' => !empty($bUrlCover) && !isLogged() && isset($aParams['page'])
                        && $aParams['page'] instanceof BxBasePage && !$aParams['page']->getPageCoverHiddenOn(),
                    'content' => ['preload_url' => htmlspecialchars_adv($sUrlCover ?? '')]
                ],
                'bx_if:show_cover_placeholder' => [
                    'condition' => !$bUrlCover,
                    'content' => [true]
                ],
            ]);

        return $aTmplVars;
    }
    /**
     * Get profile cover
     */
    function setCover ($oPage, $aData, $sTemplateName = 'cover.html')
    {
        BxDolCover::getInstance($this)->set(bx_is_api() ? $this->prepareCoverApi($aData) : $this->prepareCover($aData, ['page' => $oPage]), $sTemplateName);
    }

    /**
     * Cover of an API page. The page builds its cover block itself (BxBasePage) from the profile,
     * the entry's actions menu and its meta menu, so the HTML cover isn't built: only those menus
     * get the entry, as prepareCover gives it to them.
     */
    public function prepareCoverApi($aData)
    {
        $CNF = &$this->_oConfig->CNF;
        $iContentId = $aData[$CNF['FIELD_ID']];

        $this->getModule()->serviceEntityAllActions([$iContentId, $aData]);

        if(!empty($CNF['OBJECT_MENU_VIEW_ENTRY_META']) && ($oMetaMenu = BxTemplMenu::getObjectInstance($CNF['OBJECT_MENU_VIEW_ENTRY_META'])) !== false) {
            $oMetaMenu->setContentId($iContentId);
            $oMetaMenu->setContentPublic($this->isProfilePublic($aData));
        }

        return [
            'module' => $this->_oConfig->getName(),
            'id' => $iContentId,
        ];
    }

    /**
     * Get profile picture thumb url
     * @deprecated since 11.0.0 use BxBaseModProfileTemplate::urlAvatar instead.
     */
    function avatar ($aData, $bSubstituteNoImage = true)
    {
        return $this->urlAvatar($aData, $bSubstituteNoImage);
    }

    /**
     * Get profile picture thumb url
     * @deprecated since 11.0.0 use BxBaseModProfileTemplate::urlThumb instead.
     */
    function thumb ($aData, $bSubstituteNoImage = true)
    {
        return $this->urlThumb($aData, $bSubstituteNoImage);
    }

    /**
     * Get profile picture thumb url
     * @deprecated since 11.0.0 use BxBaseModProfileTemplate::urlIcon instead.
     */
    function icon ($aData, $bSubstituteNoImage = true)
    {
        return $this->urlIcon($aData, $bSubstituteNoImage);
    }

    /**
     * Get profile picture icon url
     */
    function urlIcon ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;
        return $this->_image ($CNF['FIELD_PICTURE'], $CNF['OBJECT_IMAGES_TRANSCODER_ICON'], 'no-picture-icon.png', $aData, $bSubstituteNoImage);
    }

    /**
     * Get profile thumb url
     */
    function urlThumb ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;
        return $this->_image ($CNF['FIELD_PICTURE'], $CNF['OBJECT_IMAGES_TRANSCODER_THUMB'], 'no-picture-thumb.png', $aData, $bSubstituteNoImage);
    }

    /**
     * Get profile avatar url
     */
    function urlAvatar ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;
        $sDefault = bx_is_api() ? '' : 'no-picture-preview.png';
        return $this->_image ($CNF['FIELD_PICTURE'], $CNF['OBJECT_IMAGES_TRANSCODER_AVATAR'], $sDefault, $aData, $bSubstituteNoImage);
    }

    /**
     * Get profile avatar big url
     */
    function urlAvatarBig ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;
        return $this->_image ($CNF['FIELD_PICTURE'], $CNF['OBJECT_IMAGES_TRANSCODER_AVATAR_BIG'], 'no-picture-preview.png', $aData, $bSubstituteNoImage);
    }

    /**
     * Get profile picture url
     */
    function urlPicture ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;
        return $this->_image ($CNF['FIELD_PICTURE'], $CNF['OBJECT_IMAGES_TRANSCODER_PICTURE'], 'no-picture-preview.png', $aData, $bSubstituteNoImage);
    }

    /**
     * Get profile cover image url
     */
    function urlCover ($aData, $bSubstituteNoImage = false)
    {
        $CNF = &$this->_oConfig->CNF;

        $sImageUrl = $this->_image($CNF['FIELD_COVER'], $CNF['OBJECT_IMAGES_TRANSCODER_COVER'], '', $aData, $bSubstituteNoImage);

        return $sImageUrl;
    }

    /**
     * Get profile cover image url for browse unit
     */
    function urlCoverUnit ($aData, $bSubstituteNoImage = true)
    {
        $CNF = &$this->_oConfig->CNF;
        $sImageUrl = $this->_image ($CNF['FIELD_COVER'], $CNF['OBJECT_IMAGES_TRANSCODER_GALLERY'], '', $aData, false);

        if(!$bSubstituteNoImage || $sImageUrl)
            return $sImageUrl;

        $iImageId = (int)getParam('sys_unit_cover_profile');
        $oImageTranscoder = BxDolTranscoderImage::getObjectInstance(BX_DOL_TRANSCODER_OBJ_COVER_UNIT_PROFILE);
        if($oImageTranscoder && $iImageId != 0)
            $sImageUrl = $oImageTranscoder->getFileUrl($iImageId);

        if(!$sImageUrl)
            $sImageUrl = $this->getImageUrl('cover.svg');

        return $sImageUrl;
    }

    /**
     * Get profile picture icon url
     */
    function _image ($sField, $sTranscodeObject, $sNoImage, $aData, $bSubstituteNoImage = true)
    {
        $sImageUrl = false;
        if (isset($aData[$sField]) && $aData[$sField]) {
            $oImagesTranscoder = BxDolTranscoderImage::getObjectInstance($sTranscodeObject);
            if ($oImagesTranscoder) {
                $CNF = &$this->_oConfig->CNF;
                if ($sField === ($CNF['FIELD_COVER'] ?? null) && $sTranscodeObject === ($CNF['OBJECT_IMAGES_TRANSCODER_COVER'] ?? null)
                    && $oImagesTranscoder instanceof BxDolTranscoderImage)
                    $oImagesTranscoder = $oImagesTranscoder->forCoverImage();

                $sImageUrl = $oImagesTranscoder->getFileUrl($aData[$sField]);
            }
        }

        if(!$bSubstituteNoImage || $sImageUrl)
            return $sImageUrl;

        // a profile without a picture: its name's first letter on its colour, as its unit shows it (the apps draw their own)
        $CNF = &$this->_oConfig->CNF;
        if(!bx_is_api() && !empty($CNF['FIELD_PICTURE']) && $sField == $CNF['FIELD_PICTURE'] && !empty($aData[$CNF['FIELD_ID']])) {
            $iContentId = (int)$aData[$CNF['FIELD_ID']];
            $oProfile = BxDolProfile::getInstanceByContentAndType($iContentId, $this->MODULE);
            if($oProfile) {
                return BxDolTemplate::getLetterAvatarUrl($this->getModule()->serviceProfileName($iContentId), $oProfile->id());
            }
        }

        $sImageUrl = $this->getImageUrl($sNoImage);
        if(!$sImageUrl)
            $sImageUrl = bx_is_api() ? '' : $this->getImageUrl(substr($sNoImage, 0, strrpos($sNoImage, '-')) . '.svg');

        return $sImageUrl;
    }

    function _getImageSettings($sField, $sSettings, $sUsage = '')
    {
        $CNF = &$this->_oConfig->CNF;

        if(isset($CNF['FIELD_COVER']) && $sField == $CNF['FIELD_COVER']) {
            if($sUsage == 'unit_cover')
                return '';

            // Earlier editors saved a placeholder X. Only an explicit focal point can move the cover horizontally.
            $aPosition = json_decode($sSettings ?? '', true);
            if(($aPosition['focus'] ?? false) === true) {
                $fX = $aPosition['x'] ?? null;
                $fY = $aPosition['y'] ?? null;
                if(!is_numeric($fY) || $fY < 0 || $fY > 100)
                    return '';
                if(!is_numeric($fX) || $fX < 0 || $fX > 100)
                    $fX = 50;
                return 'background-position: ' . (float)$fX . '% ' . (float)$fY . '%';
            }
        }

        return parent::_getImageSettings($sField, $sSettings, $sUsage);
    }

    protected function _isTemplateWithMeta(string $sTemplateName = 'unit.html'): bool
    {
        $sResult = '';
        switch($sTemplateName) {
            case 'unit_ext.html':
            case 'unit_with_cover.html':
                $sResult = true;
                break;
            default:
                $sResult = false;
                break;
        }
        return $sResult;        
    }

    protected function _getUnitClass($aData, $sTemplateName = 'unit.html')
    {
        $sResult = '';

        switch($sTemplateName) {
            default:
            case 'unit.html':
                $sResult = $this->_sUnitClass;
                break;

            case 'unit_with_cover.html':
                $sResult = $this->_sUnitClassWithCover;
                break;

            case 'unit_wo_info.html':
            case 'unit_wo_info_links.html':
                $sResult = $this->_sUnitClassWoInfo;
                break;
                
            case 'unit_with_cover_showcase.html':
                $sResult = $this->_sUnitClassShowCase;
                break;

            case 'unit_wo_info_showcase.html':
                $sResult = $this->_sUnitClassWoInfoShowCase;
                break;
        }

        if($this->_isUnitCard($sTemplateName)) {
            $sBase = $sTemplateName == 'unit_with_cover_showcase.html' ? $this->_sUnitClassShowCase : $this->_sUnitClassWithCover;
            $sResult = $sBase . ' bx-base-pofile-card';
        }

        return $sResult;
    }

    protected function _getUnitSize($aData, $sTemplateName = 'unit.html')
    {
        $sResult = '';

        if($this->_isUnitCard($sTemplateName)) {
            return 'card';
        }

        switch($sTemplateName) {
            case 'unit_with_cover.html':
            case 'unit_with_cover_showcase.html':
                $sResult = 'ava';
                break;

            default:
                $sResult = $this->_sUnitSizeDefault;
                break;
        }

        return $sResult;
    }

    protected function _isUnitThumb($aData, $sTemplateName = 'unit.html')
    {
        return true;
    }

    protected function _isAuthorThumb($sTemplate, $sSize)
    {
        return $sTemplate === 'unit_wo_info.html' && $sSize === 'thumb' && !$this->_bIsApi;
    }

    protected function _isCounterIcon($sTemplate, $sSize)
    {
        return $sTemplate === 'unit_wo_info_links.html' && $sSize === 'icon' && !$this->_bIsApi;
    }

    protected function _getUnitThumbUrl($sSize, $aData, $bSubstituteNoImage = true)
    {
        $sMethod = 'url' . bx_gen_method_name(str_replace('ava', 'avatar', $sSize), array('_', '-'));

        if(method_exists($this, $sMethod))
            return $this->$sMethod($aData, $bSubstituteNoImage);
        else
            return $this->_getUnitThumbUrl($this->_sUnitSizeDefault, $aData, $bSubstituteNoImage);
    }
}

/** @} */
