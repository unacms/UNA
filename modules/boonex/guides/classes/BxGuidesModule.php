<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Guides Guides
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Guides module
 */
class BxGuidesModule extends BxBaseModTextModule
{
    public function __construct(&$aModule)
    {
        parent::__construct($aModule);

        $CNF = &$this->_oConfig->CNF;
        $this->_aSearchableNamesExcept = array_merge($this->_aSearchableNamesExcept, array(
            $CNF['FIELD_PUBLISHED'],
            $CNF['FIELD_ANONYMOUS'],
            $CNF['FIELD_ALLOW_COMMENTS']
        ));
    }

    /**
     * Entry post for Timeline module
     */
    public function serviceGetTimelinePost($aEvent, $aBrowseParams = array())
    {
        $CNF = &$this->_oConfig->CNF;

        $aResult = parent::serviceGetTimelinePost($aEvent, $aBrowseParams);
        if(empty($aResult) || !is_array($aResult) || empty($aResult['date']))
            return $aResult;

        $aContentInfo = $this->_oDb->getContentInfoById($aEvent['object_id']);
        if($aContentInfo[$CNF['FIELD_PUBLISHED']] > $aResult['date'])
            $aResult['date'] = $aContentInfo[$CNF['FIELD_PUBLISHED']];

        return $aResult;
    }

    public function serviceCheckAllowedCommentsPost($iContentId, $sObjectComments)
    {
        $CNF = &$this->_oConfig->CNF;
        $aContentInfo = $this->_oDb->getContentInfoById($iContentId);
        if ($aContentInfo && $aContentInfo[$CNF['FIELD_ALLOW_COMMENTS']] == 0)
            return false;

        return parent::serviceCheckAllowedCommentsPost($iContentId, $sObjectComments);
    }

    public function serviceCheckAllowedCommentsView($iContentId, $sObjectComments)
    {
        $CNF = &$this->_oConfig->CNF;
        $aContentInfo = $this->_oDb->getContentInfoById($iContentId);
        if ($aContentInfo && $aContentInfo[$CNF['FIELD_ALLOW_COMMENTS']] == 0)
            return false;

        return parent::serviceCheckAllowedCommentsView($iContentId, $sObjectComments);
    }

    public function serviceDeleteEntitiesByAuthor($iProfileId)
    {
        $this->_oDb->clearReaderProgress($iProfileId);
        return parent::serviceDeleteEntitiesByAuthor($iProfileId);
    }

    // The embed markup includes the guide title, even before the frame loads.
    public function serviceGetEmbed($iContentId)
    {
        $aEntry = $this->_oDb->getContentInfoById((int)$iContentId);
        if (!$aEntry || $this->checkAllowedView($aEntry) !== CHECK_ACTION_RESULT_ALLOWED)
            return '';

        return parent::serviceGetEmbed((int)$iContentId);
    }

    // Reader state must never enter a shared page or block cache.
    public function actionProgress($iGuide = 0)
    {
        header('Cache-Control: private, no-store');
        header('Content-Type: application/json; charset=utf-8');
        $aResult = $this->readerProgress((int)$iGuide);
        if ($aResult === null)
            http_response_code(403);
        echo json_encode($aResult);
    }

    protected function readerProgress(int $iGuide): ?array
    {
        $aEntry = $this->_oDb->getContentInfoById($iGuide);
        if (!$aEntry || $this->checkAllowedView($aEntry) !== CHECK_ACTION_RESULT_ALLOWED)
            return null;

        $iProfile = bx_get_logged_profile_id();
        $iRevision = (int)$aEntry[$this->_oConfig->CNF['FIELD_CHANGED']];
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if (!$iProfile)
                return ['guest' => true];

            return [
                'profile' => $iProfile,
                'revision' => $iRevision,
                'percent' => $this->_oDb->getProgress($iGuide, $iProfile, $iRevision),
                'token' => BxDolForm::getCsrfToken()
            ];
        }

        $iPercent = filter_var($_POST['percent'] ?? null, FILTER_VALIDATE_INT);
        $sToken = $_POST['csrf_token'] ?? null;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$iProfile ||
            filter_var($_POST['profile'] ?? null, FILTER_VALIDATE_INT) !== (int)$iProfile ||
            filter_var($_POST['revision'] ?? null, FILTER_VALIDATE_INT) !== $iRevision ||
            $iPercent === false || $iPercent < 1 || $iPercent > 100 ||
            !is_string($sToken) || !BxDolForm::isCsrfTokenValid($sToken, false))
            return null;

        return ['saved' => $this->_oDb->saveProgress($iGuide, $iProfile, $iRevision, $iPercent)];
    }
}

/** @} */
