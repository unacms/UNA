<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Notifications Notifications
 * @ingroup     UnaModules
 *
 * @{
 */

require_once(BX_DIRECTORY_PATH_INC . "design.inc.php");

class BxNtfsTemplate extends BxBaseModNotificationsTemplate
{
    function __construct(&$oConfig, &$oDb)
    {
        parent::__construct($oConfig, $oDb);
    }

    public function getInclude($bIncludeCss = true, $mixedIncludeJs = false)
    {
        if($bIncludeCss)
            $this->getAddedCss();

        $sResult = '';
        if(is_string($mixedIncludeJs) && !empty($mixedIncludeJs)) {
            $this->getAddedJs();
            
            $sResult = $this->getJsCode($mixedIncludeJs);
        }
            
        return $sResult;
    }

    public function getViewBlock($aParams)
    {
        return $this->parseHtmlByName('block_view.html', array(
            'html_id_view_block' => $this->_oConfig->getHtmlIds('view', 'block'),
            'html_id_events' => $this->_oConfig->getHtmlIds('view', 'events'),
            'style_prefix' => $this->_oConfig->getPrefix('style'),
            'content' => $this->getPosts($aParams),
            'js_content' => $this->getJsCode('view', array(
                'oRequestParams' => array(
                    'type' => $aParams['type'],
                    'owner_id' => $aParams['owner_id'],
                    'start' => $aParams['start'],
                    'per_page' => $aParams['per_page'],
                    'modules' => $aParams['modules']
                )
            ))
        ));
    }

    public function getSettingsBlock($sDeliveryType, $aParams = array())
    {
        $CNF = &$this->_oConfig->CNF;

        $iUserId = !empty($aParams['user_id']) ? (int)$aParams['user_id'] : bx_get_logged_profile_id();
        $sGrid = !empty($aParams['grid']) ? $aParams['grid'] : $CNF['OBJECT_GRID_SETTINGS_COMMON'];
        $oTemplate = !empty($aParams['template']) ? $aParams['template'] : $this;

        $oGrid = BxDolGrid::getObjectInstance($sGrid, $oTemplate);
        if(!$oGrid)
            return '';

        $oGrid->setDeliveryType($sDeliveryType);
        if(method_exists($oGrid, 'setUserId'))
            $oGrid->setUserId($iUserId);

        /**
         * The member's own email frequency (email digests), for the member only, not for an admin's grid.
         * The apps get it with the settings, the site shows it in a block of its own, @see BxNtfsModule::serviceGetBlockDigest.
         */
        $bDigest = $sGrid == $CNF['OBJECT_GRID_SETTINGS_COMMON'] && $iUserId && $iUserId == bx_get_logged_profile_id();

        if($this->_bIsApi) {
            $aExt = ['request_url' => '/api.php?r=' . $this->_oConfig->getName() . '/enable_setting/&params[]='];
            if($bDigest) {
                $aExt['digest'] = $this->getModule()->getDigestApi($iUserId, BX_NTFS_DTYPE_EMAIL);
                $aExt['digest_push'] = $this->getModule()->getDigestApi($iUserId, BX_NTFS_DTYPE_PUSH);
            }

            return [
                bx_api_get_block('notifications_settings', $oGrid->getCodeApi(true), ['ext' => $aExt])
            ];
        }

        return $oGrid->getCode();
    }

    public function getPosts($aParams)
    {
    	$sJsObject = $this->_oConfig->getJsObject('view');

    	$aParamsDb = $aParams;
    	$aParamsDb['per_page'] = 3 * $aParamsDb['per_page'];

        $aEvents = $this->_oDb->getEvents($aParamsDb);
        if(empty($aEvents))
            return bx_is_api() ? [] : $this->getEmpty();

        if($this->_oConfig->isEventsGrouped())
            $this->_oModule->groupEvents($aEvents);

        $aTmplVarsEvents = array();

        foreach($aEvents as $aEvent) {
            $sEvent = $this->getPost($aEvent, $aParams);
            if(empty($sEvent))
                continue;

            if($this->_bIsApi)
                $aTmplVarsEvents[] = $sEvent;
            else
                $aTmplVarsEvents[] = ['event' => $sEvent];

            if(count($aTmplVarsEvents) >= ($aParams['per_page'] + 1))
            	break;
        }

        if($this->_bIsApi)
            return $aTmplVarsEvents;

        $oPaginate = new BxTemplPaginate([
            'start' => $aParams['start'],
            'per_page' => $aParams['per_page'],
            'page_url' => $this->_oConfig->getViewUrl(),
            'on_change_page' => $sJsObject . ".changePage(this, {start}, {per_page})"
        ]);
        $oPaginate->setNumFromDataArray($aTmplVarsEvents);

        return $this->parseHtmlByName('events.html', [
            'style_prefix' => $this->_oConfig->getPrefix('style'),
            'bx_repeat:events' => $aTmplVarsEvents,
            'paginate' => $oPaginate->getSimplePaginate()
        ]);
    }

    /**
     * Enter description here ...
     * @example Available keys are:
     * 1. owner_name and owner_link
     * 2. entry_caption and entry_url
     * 3. subentry_url and subentry_sample
     * 
     */
    public function getPost(&$aEvent, $aBrowseParams = array())
    {
    	$oModule = $this->getModule();

        if(!empty($aEvent['content']) && is_string($aEvent['content']))
            $aEvent['content'] = unserialize($aEvent['content']);

    	if((int)$aEvent['processed'] == 0)
            $this->_processContent($aEvent);

        if((int)$aEvent['processed'] == 0 || empty($aEvent['content']))
            return '';

        $sParamCheck = 'perform_privacy_check';
        if(!isset($aBrowseParams[$sParamCheck]) || $aBrowseParams[$sParamCheck] === true) {
            $sParamCheckFor = 'perform_privacy_check_for';
            $iViewerId = !empty($aBrowseParams[$sParamCheckFor]) ? (int)$aBrowseParams[$sParamCheckFor] : 0;

            $oPrivacyInt = BxDolPrivacy::getObjectInstance($this->_oConfig->getObject('privacy_view'));
            if(!$oPrivacyInt->check($aEvent['id'], $iViewerId))
                return '';

            $oPrivacyExt = $this->_oConfig->getPrivacyObject($aEvent['type'] . '_' . $aEvent['action']);
            if($oPrivacyExt !== false && !$oPrivacyExt->check($aEvent['id'], $iViewerId))
                return '';

            $sSrvModule = $this->_oConfig->getContentModule($aEvent);
            $sSrvMethod = 'check_allowed_with_content_for_profile';
            if($sSrvModule && bx_is_srv($sSrvModule, $sSrvMethod) && bx_srv($sSrvModule, $sSrvMethod, ['view', $this->_oConfig->getContentObjectId($aEvent), $iViewerId]) !== CHECK_ACTION_RESULT_ALLOWED)
                return '';
        }

        $bShowRealProfile = !isset($aBrowseParams['show_real_profile']) || $aBrowseParams['show_real_profile'] === true;

        $oAuthor = $oModule->getObjectUser($aEvent['author_id'] ?? 0);
        if(!$bShowRealProfile && $oAuthor instanceof BxDolProfileAnonymous)
            $oAuthor->setShowRealProfile($bShowRealProfile);

        $aEvent['content']['author_name'] = strmaxtextlen($oAuthor->getDisplayName(), $this->_oConfig->getOwnerNameMaxLen());
        $aEvent['content']['author_link'] = $oAuthor->getUrl();
        $aEvent['content']['author_icon'] = $oAuthor->getThumb();

        $oOwner = $oModule->getObjectUser($aEvent['owner_id']);
        if(!$bShowRealProfile && $oOwner instanceof BxDolProfileAnonymous)
            $oOwner->setShowRealProfile($bShowRealProfile);

        $aEvent['content']['owner_name'] = strmaxtextlen($oOwner->getDisplayName(), $this->_oConfig->getOwnerNameMaxLen());
        $aEvent['content']['owner_link'] = $oOwner->getUrl();
        $aEvent['content']['owner_icon'] = $oOwner->getThumb();

        $sFullCaption = $sShortCaption = '';
        if(!empty($aEvent['content']['entry_caption'])) {
            $sEntryCaption = bx_process_output($aEvent['content']['entry_caption'], BX_DATA_TEXT);
            if(get_mb_substr($sEntryCaption, 0, 1) == '_')
                $sEntryCaption = _t($sEntryCaption);

            // Count displayed characters before escaping so an ellipsis cannot split an entity.
            $sPlainCaption = html_entity_decode(trim(strip_tags($sEntryCaption)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $iLimit = $this->_oConfig->getContentMaxLen();
            $sFullCaption = htmlspecialchars($sPlainCaption, ENT_COMPAT, 'UTF-8');
            $sShortCaption = get_mb_len($sPlainCaption) > $iLimit
                ? htmlspecialchars(get_mb_substr($sPlainCaption, 0, $iLimit), ENT_COMPAT, 'UTF-8') . '&#8230;'
                : $sFullCaption;
            $aEvent['content']['entry_caption'] = $sShortCaption;
        }

        $iObjectOwner = (int)$aEvent['object_owner_id'];
        if(empty($iObjectOwner) && !empty($aEvent['content']['entry_author']))
            $iObjectOwner = (int)$aEvent['content']['entry_author'];

        $oObjectOwner = $oModule->getObjectUser($iObjectOwner);
        if($oObjectOwner) {
            if(!$bShowRealProfile && $oObjectOwner instanceof BxDolProfileAnonymous)
                $oObjectOwner->setShowRealProfile($bShowRealProfile);

            $aEvent['content']['object_owner_name'] = strmaxtextlen($oObjectOwner->getDisplayName(), $this->_oConfig->getOwnerNameMaxLen());
            $aEvent['content']['object_owner_link'] = $oObjectOwner->getUrl();
            $aEvent['content']['object_owner_icon'] = $oObjectOwner->getThumb();
        }

        foreach($aEvent['content'] as $sKey => $sValue) {
            if(!is_string($sValue) || substr($sValue, 0, 1) != '_') 
                continue;

            $aCallParams = array($sValue);

            $sKeyParams = $sKey . '_params';
            if(isset($aEvent['content'][$sKeyParams]) && is_array($aEvent['content'][$sKeyParams])) {
                foreach($aEvent['content'][$sKeyParams] as $iParamIndex => $sParamValue)
                    if(is_string($sParamValue) && substr($sParamValue, 0, 1) == '_')
                        $aEvent['content'][$sKeyParams][$iParamIndex] = _t($sParamValue);

                $aCallParams = array_merge($aCallParams, $aEvent['content'][$sKeyParams]);
                unset($aEvent['content'][$sKeyParams]);
            }

            $aEvent['content'][$sKey] = call_user_func_array('_t', $aCallParams);
        }

        $sAuthorUnit = '';
        if(($o = !($oAuthor instanceof BxDolProfileUndefined) ? $oAuthor : $oOwner) !== false)
            $sAuthorUnit = $o->getUnit(0, ['template' => 'unit_wo_info_links']);

        $bEventParsed = false;
        $bEventCanceled = false;

        /**
         * @hooks
         * @hookdef hook-bx_notifications-get_notification 'bx_notifications', 'get_notification' - hook to override notification or even cancel it
         * - $unit_name - equals `bx_notifications`
         * - $action - equals `get_notification`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `browse_params` - [array] browse params array as key&value pairs
         *      - `event` - [array] by ref, event data array, can be overridden in hook processing        
         *      - `event_parsed` - [boolean] by ref, if event was already parsed (ready to display), can be overridden in hook processing
         *      - `event_canceled` - [boolean] by ref, if event was canceled, can be overridden in hook processing
         *      - `owner` - [object] by ref, an instance of owner profile, @see BxDolProfile, can be overridden in hook processing
         *      - `owner_unit` - [string] by ref, profile unit HTML code, can be overridden in hook processing
         * @hook @ref hook-bx_notifications-get_notification
         */
        bx_alert($this->_oConfig->getName(), 'get_notification', 0, 0, [
            'browse_params' => $aBrowseParams,

            'event' => &$aEvent, 
            'event_parsed' => &$bEventParsed, 
            'event_canceled' => &$bEventCanceled,
            'author' => &$oAuthor, 
            'owner' => &$oOwner, 
            'owner_unit' => &$sAuthorUnit,

            'event_ref' => &$aEvent, 
            'event_parsed_ref' => &$bEventParsed, 
            'event_canceled_ref' => &$bEventCanceled,
            'author_ref' => &$oAuthor,
            'owner_ref' => &$oOwner,
            'owner_unit_ref' => &$sAuthorUnit,
        ]);

        if($bEventCanceled)
            return '';

        if(($sGroupedByMac = $aEvent['grouped_by_mac'] ?? false) && strpos($sGroupedByMac, ',') !== false) {
            $aGroupedByMac = explode(',', $sGroupedByMac);

            $sContentParsed = '';
            foreach($aGroupedByMac as $iSubEventId) {
                $aSubEvent = $this->_oDb->getEntriesBy(['type' => 'id', 'id' => $iSubEventId]);
                if(!$aSubEvent || !is_array($aSubEvent))
                    continue;

                if($sContentParsed && ($sK = 'content') && ($sEc = $aSubEvent[$sK] ?? '') && is_string($sEc)) {
                    $aSubEvent[$sK] = unserialize($sEc);
                    $aSubEvent[$sK]['author_name_wrapped'] = _t('_bx_ntfs_txt_and');
                }

                $this->getPost($aSubEvent, $aBrowseParams);

                if(($sCp = $aSubEvent['content_parsed'] ?? false))
                    $sContentParsed .= ' ' . $sCp;
            }

            if($sContentParsed) {
                $aEvent['content_parsed'] = $sContentParsed;
                $bEventParsed = true;
            }
        }

        if(!$bEventParsed) {
            $mLk = '';
            if(!empty($aEvent['content']['lang_key'])) {
                $mLk = $aEvent['content']['lang_key'];
                if(!is_string($mLk) && !(is_array($mLk) && isset($mLk['site'], $mLk['email'], $mLk['push'])))
                    $mLk = '';
            }

            if(empty($mLk))
                $mLk = $this->_getContentLangKey($aEvent);

            if(is_array($mLk))
                foreach($mLk as $sDeliveryType => $sLangKey)
                    $aEvent['content_parsed'][$sDeliveryType] = $this->_parseContentLangKey($sLangKey, $aEvent);
            else
                $aEvent['content_parsed'] = $this->_parseContentLangKey($mLk, $aEvent);
        }

        // returns parsed content for React Jot
        if(isset($aBrowseParams['return_parsed_content']))
            return $aEvent;

        $bClickedIndicator = $this->_oConfig->isClickedIndicator();
        $sJsObject = $this->_oConfig->getJsObject('view');

        if($this->_bIsApi) {
            $aEvent['author_data'] = BxDolProfile::getData($aEvent['author_id']);

            $aLinks = [
                'author_link' => $aEvent['content']['author_link'],
                'owner_link' => $aEvent['content']['owner_link'],
                'object_owner_link' => $aEvent['content']['object_owner_link']
            ];

            foreach(['entry_url', 'entry_url_api', 'subentry_url', 'subentry_url_api'] as $sKey)
                if(!empty($aEvent['content'][$sKey]))
                    $aLinks[$sKey] = $this->_getLink($aEvent['content'][$sKey]);

            array_walk($aLinks, function(&$sValue, $sKey) {
                $sValue = bx_api_get_relative_url($sValue);
            });

            $aEvent['module'] = $aEvent['type'];
            if(!$this->_oDb->isModuleByName($aEvent['module'])) {
                if(!isset($aEvent['content']['module'])) {
                    if(($s = $aEvent['source'] ?: '') || ($s = $aEvent['type']))
                        $aEvent['module'] = substr($s, 0, strrpos($s, '_'));
                }
                else
                    $aEvent['module'] = $aEvent['content']['module'];
            }

            $aEvent['content'] = array_merge($aEvent['content'], $aLinks);
            $aEvent['content'] = array_intersect_key($aEvent['content'], array_flip([
                'entry_url', 'entry_url_api', 'subentry_url', 'subentry_url_api'
            ]));

            if(($sKey = 'content_parsed') && is_array($aEvent[$sKey])) {
                foreach($aEvent[$sKey] as $sDeliveryType => $sContentParsed)
                    $aEvent[$sKey][$sDeliveryType] = html_entity_decode($sContentParsed);
            }
            else    
                $aEvent[$sKey] = html_entity_decode($aEvent[$sKey]);

            return array_intersect_key($aEvent, array_flip([
                'id', 'author_id', 'author_data', 'owner_id', 'module', 'type', 'content', 'content_parsed', 'date'
            ]));
        }

        $sContent = is_array($aEvent['content_parsed']) && isset($aEvent['content_parsed']['site']) ? $aEvent['content_parsed']['site'] : $aEvent['content_parsed'];
        // A custom template, grouped event or hook can omit or replace the caption.
        $bShowFullTitle = !$bEventParsed && $sShortCaption !== '' && $sShortCaption !== '&#8230;'
            && $sShortCaption !== $sFullCaption
            && ($aEvent['content']['entry_caption'] ?? '') === $sShortCaption
            && is_string($sContent) && bx_mb_strpos(strip_tags($sContent), $sShortCaption) !== false;

        return $this->parseHtmlByName('event.html', [
            'html_id' => $this->_oConfig->getHtmlIds('view', 'event') . $aEvent['id'],
            'style_prefix' => $this->_oConfig->getPrefix('style'),
            'js_object' => $sJsObject,
            'class' => !empty($aBrowseParams['last_read']) && $aEvent['id'] > $aBrowseParams['last_read'] ? ' bx-def-color-bg-box-active' : '', 
            'id' => $aEvent['id'],
            'author_unit' => $sAuthorUnit,
            'link' => $this->_getContentLink($aEvent),
            'content' => $sContent,
            'bx_if:show_full_title' => [
                'condition' => $bShowFullTitle,
                'content' => ['title' => $sFullCaption]
            ],
            'date' => bx_time_js($aEvent['date']),
            'bx_if:show_onclick' => [
                'condition' => $bClickedIndicator,
                'content' => [
                    'js_object' => $sJsObject,
                    'id' => $aEvent['id']
                ]
            ],
            'bx_if:show_clicked_indicator' => [
                'condition' => $bClickedIndicator && (!isset($aEvent['clicked']) || (int)$aEvent['clicked'] == 0),
                'content' => []
            ],
        ]);
    }

    public function getNotificationEmail($iRecipient, &$aEvent)
    {
        $aContent = &$aEvent['content'];

        list($sIconUrl, $sIconLetter) = $this->_getEmailIcon($aEvent);

        $sContentUrl = bx_absolute_url($this->_getContentLink($aEvent, getParam('sys_api_url_root_email') != ''));
        $sContent = is_array($aEvent['content_parsed']) && isset($aEvent['content_parsed']['email']) ? $aEvent['content_parsed']['email'] : $aEvent['content_parsed'];
        $sSummary = (($sK = 'subentry_summary') && ($sV = $aContent[$sK] ?? false)) || (($sK = 'entry_summary') && ($sV = $aContent[$sK] ?? false)) ? $sV : '';
        $sDate = bx_process_output($aEvent['date'], BX_DATA_DATE_TS);

        $aEtemplate = $this->_oDb->getEtemplates([
            'sample' => 'type_action', 
            'type' => $aEvent['type'], 
            'action' => $aEvent['action'], 
            'active' => 1
        ]);

        $sSubject = $sBody = '';
        if(!empty($aEtemplate) && is_array($aEtemplate)) {
            $aEtParams = array_diff_key($aContent, array_flip(['lang_key', 'settings']));
            $aEtParams = array_merge($aEtParams, [
                'icon_url' => $sIconUrl,
                'content_url' => $sContentUrl,
                'content' => $sContent,
                'summary' => $sSummary,
                'date' => $sDate
            ]);

            $sSubject = bx_replace_markers($aEtemplate['subject'], $aEtParams);
            $sBody = bx_replace_markers($aEtemplate['body'], $aEtParams);
        }
        else {
            $sSubject = $sContent;
            $sQuote = '';

            /**
             * The email's own wording for the kind of notification: who did what to whose content,
             * a subject and a button of its own, the recipient's content as a quote.
             */
            $sButton = '';
            if(($aWording = $this->_getEmailWording($iRecipient, $aEvent)) !== false) {
                if($aWording['content'] !== '') {
                    $sContent = $aWording['content'];
                    $sSubject = $aWording['subject'];
                }

                $sButton = $aWording['button'];
                $sQuote = $aWording['quote'];
                $sSummary = $aWording['summary'];
            }

            /**
             * The button's label: a module can name its action in the email settings
             * of the notification content (Messenger: Reply), else the kind's, else View.
             */
            if(!empty($aContent['settings']['email']['button']))
                $sButton = $aContent['settings']['email']['button'];
            if(!$sButton)
                $sButton = _t('_View');

            $sBody = $this->parseHtmlByName('et_new_event.html', [
                'bx_if:show_icon_image' => [
                    'condition' => !$sIconLetter,
                    'content' => [
                        'icon_url' => $sIconUrl
                    ]
                ],
                'bx_if:show_icon_letter' => [
                    'condition' => (bool)$sIconLetter,
                    'content' => [
                        'icon_letter' => $sIconLetter
                    ]
                ],
                'content_url' => $sContentUrl,
                'content' => $sContent,
                'date' => $sDate,
                'bx_if:show_quote' => [
                    'condition' => !empty($sQuote),
                    'content' => [
                        'quote' => nl2br($sQuote)
                    ]
                ],
                // plain escaped text, cropped when the notification was saved; keep its line breaks
                'bx_if:show_summary' => [
                    'condition' => !empty($sSummary) && empty($sQuote),
                    'content' => [
                        'summary' => nl2br($sSummary)
                    ]
                ],
                // a reply follows the quoted comment closer than the notification
                'bx_if:show_summary_after_quote' => [
                    'condition' => !empty($sSummary) && !empty($sQuote),
                    'content' => [
                        'summary' => nl2br($sSummary)
                    ]
                ],
                'button' => $sButton
            ]);
        }

        if(($iEmailSubjectMaxLen = $this->_oConfig->getEmailSubjectMaxLen()) !== 0)
            $sSubject = strmaxtextlen($sSubject, $iEmailSubjectMaxLen);
        else
            $sSubject = trim(strip_tags($sSubject));

        // a subject is plain text: a title with "&" or quotes shows them, not their entities
        $sSubject = html_entity_decode($sSubject, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return [
            'subject' => $sSubject,
            'content' => $sBody,
            'settings' => !empty($aContent['settings']['email']) ? $aContent['settings']['email'] : []
        ];
    }

    /**
     * The email's wording for a kind of notification, or false to keep the notification's own.
     * - content: the sentence, which says "your" when the recipient owns the content, or '' to keep the notification's;
     * - subject: plain text;
     * - button: the label, '' for View;
     * - quote: the recipient's content (the comment replied to, the post reacted to), shown muted;
     * - summary: the new text (the comment, the reply, the post).
     * A module that gives its own email sentence (lang_key with an 'email' key) keeps it, and so does
     * a notification grouped with others: its sentence names them all.
     */
    protected function _getEmailWording($iRecipient, &$aEvent)
    {
        $aContent = &$aEvent['content'];
        if(is_array($aContent['lang_key'] ?? ''))
            return false;

        if(($sGroupedByMac = $aEvent['grouped_by_mac'] ?? false) && strpos($sGroupedByMac, ',') !== false)
            return false;

        $sKind = $this->_getEmailKind($aEvent);
        if(!$sKind)
            return false;

        $aKinds = [
            'comment' => ['own' => true, 'button' => '_bx_ntfs_email_btn_reply', 'summary' => 'subentry_summary'],
            'reply' => ['own' => true, 'button' => '_bx_ntfs_email_btn_reply', 'quote' => 'entry_summary', 'summary' => 'subentry_summary'],
            'reaction' => ['own' => true, 'button' => '_bx_ntfs_email_btn_view_entry', 'quote' => 'entry_summary'],
            'like' => ['own' => true, 'button' => '_bx_ntfs_email_btn_view_entry', 'quote' => 'entry_summary'],
            'upvote' => ['own' => true, 'button' => '_bx_ntfs_email_btn_view_entry', 'quote' => 'entry_summary'],
            'downvote' => ['own' => true, 'button' => '_bx_ntfs_email_btn_view_entry', 'quote' => 'entry_summary'],
            'post' => ['button' => '_bx_ntfs_email_btn_view_entry', 'summary' => 'entry_summary'],
            'post_untitled' => ['button' => '_bx_ntfs_email_btn_view_post', 'summary' => 'entry_summary'],
            'mention' => ['button' => '_bx_ntfs_email_btn_reply', 'summary' => 'subentry_summary'],
            'friend_request' => ['sentence' => false, 'button' => '_bx_ntfs_email_btn_see_request'],
            'friendship' => ['sentence' => false, 'button' => '_bx_ntfs_email_btn_view_profile'],
            'follow' => ['sentence' => false, 'button' => '_bx_ntfs_email_btn_view_profile'],
            'join_request' => ['button' => '_bx_ntfs_email_btn_review_request'],
            'join_invitation' => ['button' => '_bx_ntfs_email_btn_see_invitation'],
            'fan_added' => ['button' => '_bx_ntfs_email_btn_view_members'],
            'reminder_1' => ['button' => '_bx_ntfs_email_btn_view_entry', 'quote' => 'entry_summary'],
            'reminder_24' => ['button' => '_bx_ntfs_email_btn_view_entry', 'quote' => 'entry_summary'],
        ];
        $aKind = $aKinds[$sKind];

        $aMarkers = [
            'author_name' => $aContent['author_name'] ?? '',
            // the reaction's emoji, after a space, or nothing
            'reaction' => !empty($aContent['subentry_emoji']) ? ' ' . $aContent['subentry_emoji'] : '',
        ];

        // the content of a profile module is a profile: "your profile", not "your person"
        if(($sModule = $this->_oConfig->getContentModule($aEvent)) && bx_is_srv($sModule, 'act_as_profile') && bx_srv($sModule, 'act_as_profile'))
            $aMarkers['entry_sample'] = _t('_bx_ntfs_email_sample_profile');

        /**
         * "your" for the content's owner. A comment notification of the 'comment' unit goes to the
         * members who commented on the content before: they don't own it, the module tells its owner.
         */
        $sKey = '_bx_ntfs_email_' . $sKind;
        if(!empty($aKind['own']) && $aEvent['type'] != 'comment' && (int)$aEvent['object_owner_id'] == (int)$iRecipient)
            $sKey .= '_own';
        // a mention whose content is gone or unknown doesn't say what it was in
        if($sKind == 'mention' && empty($aContent['subentry_sample']))
            $sKey .= '_bare';

        $bSentence = !isset($aKind['sentence']) || $aKind['sentence'];

        return [
            'content' => $bSentence ? $this->_parseContentLangKey($sKey, $aEvent, $aMarkers) : '',
            'subject' => $bSentence ? $this->_parseContentLangKey($sKey . '_subject', $aEvent, $aMarkers) : '',
            'button' => !empty($aKind['button']) ? bx_replace_markers(_t($aKind['button']), array_merge($aContent, $aMarkers)) : '',
            'quote' => !empty($aKind['quote']) ? ($aContent[$aKind['quote']] ?? '') : '',
            'summary' => !empty($aKind['summary']) ? ($aContent[$aKind['summary']] ?? '') : '',
        ];
    }

    /**
     * The kind of a notification for its email, by the alert it came from, or '' for none.
     * A module's own sentence (a non-empty lang_key) keeps the content kinds away:
     * they are for the notifications in the default words ("added a comment to post").
     */
    protected function _getEmailKind(&$aEvent)
    {
        $sType = $aEvent['type'];
        $bDefault = empty($aEvent['content']['lang_key']);

        switch($aEvent['action']) {
            case 'commentPost':
                return $bDefault ? 'comment' : '';

            case 'replyPost':
                return $bDefault ? 'reply' : '';

            case 'doVoteUp':
                return $bDefault ? 'upvote' : '';

            case 'doVoteDown':
                return $bDefault ? 'downvote' : '';

            case 'doVote':
                if(!$bDefault)
                    return '';

                if(substr($sType, -strlen('_reactions')) == '_reactions')
                    return 'reaction';

                // likes, not stars or poll answers: the vote object is named after the alert unit
                return BxDolVote::getObjectInstance($sType, 0, false) instanceof BxDolVoteLikes ? 'like' : '';

            case 'post_common':
                return $sType == 'bx_timeline' && $bDefault ? 'post_untitled' : '';

            case 'added':
                if($sType == 'comment')
                    return $bDefault ? 'comment' : '';
                if($sType == 'meta_mention')
                    return 'mention';
                // content modules use the default words; a profile module has its own ("joined")
                return $bDefault ? 'post' : '';

            case 'connection_added':
                if($sType == 'sys_profiles_subscriptions')
                    return 'follow';
                if($sType == 'sys_profiles_friends')
                    return (int)($aEvent['content']['request'] ?? 0) == 1 ? 'friend_request' : 'friendship';
                return '';

            case 'join_request':
                return 'join_request';

            case 'join_invitation_notif':
                return 'join_invitation';

            case 'fan_added':
                return 'fan_added';

            case 'reminder':
                $iHours = (int)($aEvent['content']['reminder'] ?? 0);
                return in_array($iHours, [1, 24]) ? 'reminder_' . $iHours : '';
        }

        return '';
    }

    public function getNotificationPush($iRecipient, &$aEvent)
    {
        $sMessage = is_array($aEvent['content_parsed']) && isset($aEvent['content_parsed']['push']) ? $aEvent['content_parsed']['push'] : $aEvent['content_parsed'];
        $sMessage = preg_replace('/<\/?[a-zA-Z0-9=\'":;\(\)\s_-]+>/i', ($sChar = getParam("bx_ntfs_option_tag_to_char_push")) !== false ? $sChar : '"', $sMessage);
        if($sMessage)
            $sMessage = BxTemplFunctions::getInstance()->getStringWithLimitedLength(html_entity_decode($sMessage), $this->_oConfig->getPushMaxLen());

        if(empty($sMessage))
            return false;

        $aContent = &$aEvent['content'];
        return [
            'content' => [
                'url' => bx_absolute_url($this->_getContentLink($aEvent, getParam('sys_api_url_root_push') != '')),
                'message' => $sMessage,
                'icon' => !empty($aContent['owner_icon']) ? $aContent['owner_icon'] : ''
            ],
            'settings' => !empty($aContent['settings']['push']) ? $aContent['settings']['push'] : []
        ];
    }

    /**
     * One push notification for many: how many came in its title, the newest one's text, and a link to the member's
     * notifications instead of one content.
     * @param $aEvents the events, oldest first, each passed through getPost
     * @param $iTotal how many notifications there are, the older ones which aren't in $aEvents too
     */
    public function getNotificationPushDigest($iRecipient, $aEvents, $iTotal = 0)
    {
        $aEvent = end($aEvents);
        $iCount = max(count($aEvents), (int)$iTotal);

        $aNotification = $this->getNotificationPush($iRecipient, $aEvent);
        if($aNotification === false)
            return false;

        $aNotification['content']['url'] = $this->_oConfig->getViewUrl();
        $aNotification['settings']['subject'] = _t('_bx_ntfs_push_digest_subject', $iCount);

        return $aNotification;
    }

    public function getEmpty($bVisible = true)
    {
        return $this->parseHtmlByName('empty.html', array(
            'style_prefix' => $this->_oConfig->getPrefix('style'),
            'visible' => $bVisible ? 'block' : 'none',
            'content' => MsgBox(_t('_bx_ntfs_txt_msg_no_results'))
        ));
    }

    public function getSelectActions($aActions)
    {
        $aTmplVarsActions = [
            ['value' => '', 'title' => _t('_sys_please_select')]
        ];

        foreach($aActions as $sAction)
            $aTmplVarsActions[] = ['value' => $sAction, 'title' => $this->getActionTitle($sAction)];

        return $this->parseHtmlByName('field_actions.html', [
            'bx_repeat:actions' => $aTmplVarsActions
        ]);
    }

    public function getTypeTitle($sType)
    {
        $sResult = '';
        if(($sKey = '_bx_ntfs_alert_module_' . $sType) && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) != 0)
            $sResult = $_sKey;
        else if(($sKey = '_' . $sType) && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) != 0)
            $sResult = $_sKey;
        else if(($aModule = $this->_oDb->getModuleByName($sType)) && is_array($aModule) && ($_sKey = $aModule['title'] ?? false))
            $sResult = $_sKey;
        else
            $sResult = $sType;

        return $sResult;
    }

    public function getActionTitle($sAction)
    {
        $sResult = '';
        if(($sKey = '_bx_ntfs_alert_action_' . $sAction) && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) != 0)
            $sResult = $_sKey;
        else if(($sKey .= '_personal') && ($_sKey = _t($sKey)) && strcmp($sKey, $_sKey) != 0)
            $sResult = $_sKey;
        else
            $sResult = $sAction;

        return $sResult;
    }

    protected function _processContent(&$aEvent)
    {
    	$aContent = $this->_getContent($aEvent);
        if(empty($aContent) || !is_array($aContent)) 
            return;

        /**
         * @hooks
         * @hookdef hook-bx_notifications-get_content 'bx_notifications', 'get_content' - hook to override notification content
         * - $unit_name - equals `bx_notifications`
         * - $action - equals `get_content`
         * - $object_id - not used
         * - $sender_id - not used
         * - $extra_params - array of additional params with the following array keys:
         *      - `event` - [array] by ref, event data array, can be overridden in hook processing        
         *      - `override_result` - [array] by ref, event content array, can be overridden in hook processing
         * @hook @ref hook-bx_notifications-get_content
         */
        bx_alert($this->_oConfig->getName(), 'get_content', 0, 0, [
            'event' => $aEvent,
            'override_result' => &$aContent
        ]);

        $aSet = array();
        if(!empty($aContent['entry_author'])) {
            $aSet['object_owner_id'] = (int)$aContent['entry_author'];
            unset($aContent['entry_author']);
        }

        if(!empty($aContent['entry_privacy'])) {
            $aSet['allow_view_event_to'] = $aContent['entry_privacy'];
            $aEvent['allow_view_event_to'] = $aContent['entry_privacy'];
            unset($aContent['entry_privacy']);
        }

        foreach(['entry_summary', 'subentry_summary'] as $sKey) {
            if(empty($aContent[$sKey]))
                continue;

            $aContent[$sKey] = strmaxtextlen($this->_getSummaryText($aContent[$sKey]), $this->_oConfig->getSummaryMaxLen());
        }

        if(!empty($aEvent['content'])) {
            if(is_string($aEvent['content']))
                $aEvent['content'] = unserialize($aEvent['content']);

            if(is_array($aEvent['content']))
                $aEvent['content'] = array_merge($aEvent['content'], $aContent);
        }
        else
            $aEvent['content'] = $aContent;

        $aEvent['processed'] = 1;

        $aSet = array_merge($aSet, array(
            'content' => serialize($aEvent['content']), 
            'processed' => 1
        ));

        $this->_oDb->updateEvent($aSet, array('id' => $aEvent['id']));
        return;
    }

    /**
     * A summary's HTML as text: a line break where a paragraph, heading or list item ends,
     * so a heading doesn't run into the text after it ("SummarySecurity issue").
     */
    protected function _getSummaryText($sHtml)
    {
        $sText = preg_replace('#<br\s*/?>|</(?:p|div|h[1-6]|li|blockquote|pre|tr)>#i', "\n", $sHtml);

        // the email shows the line breaks (nl2br), the site list shows them as spaces
        return trim(preg_replace("#[ \t]*\n\s*#", "\n", strip_tags($sText)));
    }

    protected function _getContent(&$aEvent)
    {
        $sHandler = $aEvent['type'] . '_' . $aEvent['action'];
        if(!$this->_oConfig->isHandler($sHandler))
            return array();

        $aHandler = $this->_oConfig->getHandlers($sHandler);
        if(!empty($aHandler['module_name']) && !empty($aHandler['module_class']) && !empty($aHandler['module_method']))
            return BxDolService::call($aHandler['module_name'], $aHandler['module_method'], array($aEvent), $aHandler['module_class']);

        $sMethod = 'display' . bx_gen_method_name($aHandler['alert_unit'] . '_' . $aHandler['alert_action']);
        if(!method_exists($this, $sMethod))
            return array();

        return $this->$sMethod($aEvent);
    }

    protected function _getContentLangKey(&$aEvent)
    {
        $bInContext = $this->_isInContext($aEvent);

        if(!empty($aEvent['subobject_id']))
            return '_bx_ntfs_txt_subobject_added' . ($bInContext ? '_in_context' : '');

        $sKey = '';
        switch($aEvent['action']) {
            case 'pending_approval':
                $sKey = '_bx_ntfs_txt_object_pending_approval';
                break;

            case 'reported_content':
                $sKey = '_bx_ntfs_txt_object_reported_content';
                break;

            case 'publish_failed':
                $sKey = '_bx_ntfs_txt_object_publish_failed';
                break;

            case 'publish_succeeded':
                $sKey = '_bx_ntfs_txt_object_publish_succeeded';
                break;

            default:
                $sKey = '_bx_ntfs_txt_object_' . $aEvent['action'] . ($bInContext ? '_in_context' : '');
        }

    	return $sKey;
    }

    protected function _parseContentLangKey($sLangKey, &$aEvent, $aMarkersExtra = [])
    {
        // Only texts can stand in for a marker: a list (the parameters of a sample its module has no text for) is left out.
        $aMarkers = array_filter(array_diff_key($aEvent['content'], array_flip([
            'lang_key', 'settings'
        ])), fn($mValue) => !is_array($mValue));
        if($aMarkersExtra)
            $aMarkers = array_merge($aMarkers, $aMarkersExtra);

        $aPreparsed = [];
        if(($sK = 'author_name_wrapped') && !isset($aMarkers[$sK]))
            $aPreparsed[$sK] = _t('_bx_ntfs_txt_author_name_wrapped');
        if(($sK = 'owner_name_wrapped') && !isset($aMarkers[$sK]))
            $aPreparsed[$sK] = _t('_bx_ntfs_txt_owner_name_wrapped');

        if($aPreparsed)
            $aMarkers = array_merge($aMarkers, bx_replace_markers($aPreparsed, $aMarkers));

        return bx_replace_markers(_t($sLangKey), $aMarkers);
    }

    /**
     * One email for several notifications (email digest): grouped by the content they are about, the newest first,
     * each with a line saying what it is and what happened ("Post · Comments: 2") and what was written, with the authors.
     *
     * @param $iRecipient profile id
     * @param $aEvents events which getPost has prepared for the recipient (content_parsed is set)
     * @param $iTotal how many notifications there are, the older ones which aren't in $aEvents too
     * @return array the notification for BxNtfsModule::sendNotificationEmail
     */
    public function getNotificationEmailDigest($iRecipient, $aEvents, $iTotal = 0)
    {
        $aGroups = [];
        foreach($aEvents as $aEvent) {
            $sKey = $this->_getDigestKey($aEvent);
            if(!isset($aGroups[$sKey]))
                $aGroups[$sKey] = ['events' => [], 'counts' => [], 'last' => 0];

            $aGroups[$sKey]['events'][] = $aEvent;
            $aGroups[$sKey]['last'] = max($aGroups[$sKey]['last'], (int)$aEvent['id']);

            $sCount = $this->_getDigestCountKey($aEvent);
            $aGroups[$sKey]['counts'][$sCount] = ($aGroups[$sKey]['counts'][$sCount] ?? 0) + 1;
        }

        uasort($aGroups, function($aA, $aB) {
            return $aB['last'] <=> $aA['last'];
        });

        $iMax = $this->_oConfig->getDigestMaxObjects();
        $aTmplVarsGroups = [];
        foreach(array_slice($aGroups, 0, $iMax, true) as $aGroup) {
            $aEventLast = $this->_getDigestLead($aGroup['events']);

            $aCounts = [];
            foreach($aGroup['counts'] as $sCount => $iCount)
                $aCounts[] = _t('_bx_ntfs_digest_cnt_' . $sCount, $iCount);

            /**
             * What was said: the newest comments, replies, mentions and posts, oldest first, with their authors.
             * Reactions and the like are only counted. Without any, the newest notification's own words.
             */
            $aItems = [];
            foreach($aGroup['events'] as $aEvent)
                if(($sItem = $this->_getDigestItem($aEvent)) !== '')
                    $aItems[] = ['item' => $sItem];

            $iItemsMax = $this->_oConfig->getDigestMaxItems();
            $iItemsMore = max(0, count($aItems) - $iItemsMax);
            if($iItemsMore)
                $aItems = array_slice($aItems, -$iItemsMax);

            /**
             * Notifications about people (new followers, friend requests) are about the member's own profile: the card
             * names the people instead, its line has only the counts and nothing is repeated below it.
             */
            $bPeople = $this->_isDigestPeople($aEventLast);

            // one line under the title: what the content is and what happened to it ("Post · Comments: 2")
            if(!$bPeople && ($sType = $this->_getDigestType($aEventLast)) !== '')
                array_unshift($aCounts, $sType);

            $aTmplVarsGroups[] = [
                'title' => $bPeople ? $this->_getDigestPeople($aGroup['events']) : $this->_getDigestTitle($aEventLast),
                'url' => bx_absolute_url($this->_getContentLink($aEventLast)),
                'meta' => bx_process_output(implode(' · ', $aCounts)),
                'bx_if:show_items' => [
                    'condition' => !empty($aItems),
                    'content' => [
                        'bx_repeat:items' => $aItems,
                        'bx_if:show_items_more' => [
                            'condition' => $iItemsMore > 0,
                            'content' => [
                                'items_more' => _t('_bx_ntfs_digest_more', $iItemsMore)
                            ]
                        ]
                    ]
                ],
                'bx_if:show_last' => [
                    'condition' => empty($aItems) && !$bPeople,
                    'content' => [
                        'last' => $this->_getDigestSentence($aEventLast)
                    ]
                ]
            ];
        }

        $iMore = count($aGroups) - count($aTmplVarsGroups);
        // older notifications are only counted
        $iTotal = max(count($aEvents), (int)$iTotal);

        $sContent = $this->parseHtmlByName('et_digest.html', [
            'title' => _t('_bx_ntfs_digest_title', $iTotal),
            'text' => _t('_bx_ntfs_digest_text'),
            'bx_repeat:groups' => $aTmplVarsGroups,
            'bx_if:show_more' => [
                'condition' => $iMore > 0,
                'content' => [
                    'more' => _t('_bx_ntfs_digest_more', $iMore)
                ]
            ],
            'view_url' => $this->_oConfig->getViewUrl(),
            'view_button' => _t('_bx_ntfs_digest_btn_all'),
            'footer' => _t('_bx_ntfs_digest_footer', bx_absolute_url(BxDolPermalinks::getInstance()->permalink('page.php?i=notifications-settings&delivery=email')))
        ]);

        return [
            'subject' => html_entity_decode(_t('_bx_ntfs_digest_subject', $iTotal, getParam('site_title')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
            'content' => $sContent,
            'settings' => []
        ];
    }

    /**
     * The notification a card takes its title, type and link from: the newest one which isn't a mention (a mention
     * names the member), else the newest one.
     */
    protected function _getDigestLead($aEvents)
    {
        for($i = count($aEvents) - 1; $i >= 0; $i--)
            if($aEvents[$i]['type'] != 'meta_mention')
                return $aEvents[$i];

        return end($aEvents);
    }

    /**
     * Notifications about the same content go together: a post and its comments, reactions and mentions.
     * A mention is about the content it was made in, or the content of the comment it was made in.
     */
    protected function _getDigestKey(&$aEvent)
    {
        if($aEvent['type'] == 'meta_mention' && ($sKey = $this->_getDigestKeyMention($aEvent)) !== '')
            return $sKey;

        $sModule = $this->_oConfig->getContentModule($aEvent);
        $mixedObjectId = $this->_oConfig->getContentObjectId($aEvent);
        if($mixedObjectId === false)
            $mixedObjectId = (int)$aEvent['object_id'];

        return ($sModule ? $sModule : $aEvent['type']) . '_' . $mixedObjectId;
    }

    protected function _getDigestKeyMention(&$aEvent)
    {
        $sModule = $aEvent['content']['module'] ?? '';
        $iContentId = (int)($aEvent['content']['content_id'] ?? 0);
        if($sModule === '' || !$iContentId)
            return '';

        if($sModule != 'sys_cmts')
            return $sModule . '_' . $iContentId;

        $oCmts = BxDolCmts::getObjectInstanceByUniqId($iContentId);
        $aCmt = BxDolCmtsQuery::getCommentExtendedByUniqId($iContentId);
        if(!$oCmts || empty($aCmt['cmt_object_id']))
            return '';

        return $oCmts->getModule() . '_' . (int)$aCmt['cmt_object_id'];
    }

    protected function _getDigestCountKey(&$aEvent)
    {
        switch($aEvent['action']) {
            case 'commentPost':
                return 'comments';
            case 'replyPost':
                return 'replies';
            case 'doVote':
            case 'doVoteUp':
            case 'doVoteDown':
                return 'reactions';
        }

        if($aEvent['type'] == 'meta_mention')
            return 'mentions';
        if($aEvent['type'] == 'comment' && $aEvent['action'] == 'added')
            return 'comments';

        $aKinds = [
            'post' => 'posts',
            'post_untitled' => 'posts',
            'friend_request' => 'friend_requests',
            'friendship' => 'friends',
            'follow' => 'followers',
            'join_request' => 'join_requests',
            'join_invitation' => 'invitations',
            'fan_added' => 'members',
            'reminder_1' => 'reminders',
            'reminder_24' => 'reminders',
        ];

        $sKind = $this->_getEmailKind($aEvent);
        return $sKind && isset($aKinds[$sKind]) ? $aKinds[$sKind] : 'other';
    }

    /**
     * The content's title in full, else the notification's own words: escaped text. A mention's title is the content
     * it was made in, not the member's name.
     */
    protected function _getDigestTitle(&$aEvent)
    {
        $sCaption = !empty($aEvent['digest_caption']) ? $aEvent['digest_caption'] : ($aEvent['content']['entry_caption'] ?? '');
        if($aEvent['type'] == 'meta_mention')
            $sCaption = $aEvent['content']['subentry_caption'] ?? '';

        $sTitle = trim(strip_tags($sCaption));
        if($sTitle === '')
            $sTitle = trim(strip_tags($this->_getDigestSentence($aEvent)));

        return bx_process_output(html_entity_decode($sTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * The picture of a notification in an email: the author's (else the owner's) picture, and a letter avatar
     * (HTML) for a profile without a picture, or '' when there is a picture.
     * Email clients block SVG, so the no-picture image of a profile without a picture shows as broken: the letter
     * avatar is drawn instead. getPost has already set up anonymous authors for the email, BxDolProfileAnonymous
     * keeps one instance per profile.
     * @return array [url, letter avatar]
     */
    protected function _getEmailIcon(&$aEvent)
    {
        $aContent = &$aEvent['content'];

        $iIconProfile = 0;
        if(($_sIconUrl = $aContent['author_icon'] ?? false))
            $iIconProfile = (int)($aEvent['author_id'] ?? 0);
        else if(($_sIconUrl = $aContent['owner_icon'] ?? false))
            $iIconProfile = (int)($aEvent['owner_id'] ?? 0);
        $sIconUrl = $_sIconUrl ? $_sIconUrl : $this->getIconUrl('std-icon.svg');

        $sIconLetter = '';
        if($_sIconUrl && ($oIconProfile = $this->getModule()->getObjectUser($iIconProfile)) && !$oIconProfile->hasImage())
            $sIconLetter = BxTemplFunctions::getInstance()->getEmailLetterAvatar($oIconProfile);

        return [$sIconUrl, $sIconLetter];
    }

    /**
     * A notification about a connection to the member's profile: a follower, a friend request or a friend.
     */
    protected function _isDigestPeople(&$aEvent)
    {
        return in_array($this->_getDigestCountKey($aEvent), ['followers', 'friends', 'friend_requests']) && get_mb_substr($aEvent['type'], 0, 13) == 'sys_profiles_';
    }

    /**
     * The people of a card: their names, the first three and how many more (escaped text).
     */
    protected function _getDigestPeople($aEvents)
    {
        $aNames = [];
        foreach(array_reverse($aEvents) as $aEvent)
            if(($sName = $aEvent['content']['author_name'] ?? '') !== '')
                $aNames[$sName] = true;

        $aNames = array_keys($aNames);
        $sResult = implode(', ', array_slice($aNames, 0, 3));
        if(count($aNames) > 3)
            $sResult .= ' ' . _t('_bx_ntfs_digest_more', count($aNames) - 3);

        return $sResult;
    }

    /**
     * What the content is ("Post", "Task"), from the word its module gives in notifications, or '' when it gives none.
     */
    protected function _getDigestType(&$aEvent)
    {
        // a mention is about the content it was made in
        $sKey = $aEvent['content'][$aEvent['type'] == 'meta_mention' ? 'subentry_sample' : 'entry_sample'] ?? '';
        if(!is_string($sKey) || $sKey === '')
            return '';

        // a language key, or the word itself once getPost has translated it
        $sType = get_mb_substr($sKey, 0, 1) == '_' ? _t($sKey) : $sKey;
        if($sType === '' || get_mb_substr($sType, 0, 1) == '_')
            return '';

        return mb_strtoupper(get_mb_substr($sType, 0, 1)) . get_mb_substr($sType, 1, get_mb_len($sType));
    }

    /**
     * A comment, reply, mention or post as a line of a digest: its author and its text (escaped, cropped).
     * An empty string for the other notifications, which are only counted.
     */
    protected function _getDigestItem(&$aEvent)
    {
        $sCount = $this->_getDigestCountKey($aEvent);
        if(!in_array($sCount, ['comments', 'replies', 'mentions', 'posts']))
            return '';

        $aContent = &$aEvent['content'];
        $sText = $aContent[$sCount == 'posts' ? 'entry_summary' : 'subentry_summary'] ?? '';
        $sText = trim(strip_tags(html_entity_decode($sText, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if($sText === '')
            return '';

        // a post whose text is its title only is named by the card's title already
        if($sCount == 'posts') {
            $sCaption = !empty($aEvent['digest_caption']) ? $aEvent['digest_caption'] : ($aContent['entry_caption'] ?? '');
            if($sText === trim(strip_tags(html_entity_decode($sCaption, ENT_QUOTES | ENT_HTML5, 'UTF-8'))))
                return '';
        }

        // the author's name is escaped text already (getPost crops it)
        return $this->parseHtmlByName('et_digest_item.html', [
            'author' => $aContent['author_name'] ?? '',
            'text' => strmaxtextlen($sText, 160)
        ]);
    }

    protected function _getDigestSentence(&$aEvent)
    {
        return is_array($aEvent['content_parsed']) && isset($aEvent['content_parsed']['email']) ? $aEvent['content_parsed']['email'] : $aEvent['content_parsed'];
    }

    protected function _getContentLink($aEvent, $bForApi = false)
    {
        $sLink = $aEvent['content']['entry_url' . ($bForApi ? '_api' : '')] ?? $aEvent['content']['entry_url'];
        if(!empty($aEvent['subobject_id']) && !empty($aEvent['content']['subentry_url'])) 
            $sLink = $aEvent['content']['subentry_url' . ($bForApi ? '_api' : '')] ?? $aEvent['content']['subentry_url'];

        return $this->_getLink($sLink);
    }

    protected function _getLink($sLink)
    {
        return bx_replace_markers($sLink, [
            'bx_url_root' => BX_DOL_URL_ROOT
        ]);
    }

    protected function _isInContext(&$aEvent)
    {
        return (int)$aEvent['object_privacy_view'] < 0;
    }
}

/** @} */
