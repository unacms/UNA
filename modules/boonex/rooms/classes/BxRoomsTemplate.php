<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 */

class BxRoomsTemplate extends BxDolModuleTemplate
{
    public function directory($sUrl, $bCreate, $aMine, $aRooms, $bRecent, $iBefore, $iNext)
    {
        $sToken = bx_html_attribute((string)BxDolForm::getCsrfToken());
        $sTarget = bx_html_attribute($sUrl);
        $aForms = ['target' => $sTarget, 'token' => $sToken];
        $aItems = [];
        foreach ($aRooms as $iId => $oHost) {
            $sName = $oHost->getDisplayName();
            $sImage = $oHost->hasImage() ? $oHost->getAvatar() : '';
            $aItems[] = $aForms + [
                'id' => (int)$iId,
                'join' => htmlspecialchars(_t('_bx_rooms_join', $sName), ENT_QUOTES, 'UTF-8'),
                'name' => htmlspecialchars($sName, ENT_QUOTES, 'UTF-8'),
                'bx_if:photo' => ['condition' => (bool)$sImage, 'content' => ['src' => bx_html_attribute($sImage)]],
                'bx_if:initial' => ['condition' => !$sImage, 'content' => [
                    'color' => bx_html_attribute(BxDolTemplate::getColorHex($oHost->id())),
                    'letter' => htmlspecialchars(get_mb_substr($sName, 0, 1), ENT_QUOTES, 'UTF-8'),
                ]],
            ];
        }

        return $this->parseHtmlByName('directory.html', [
            'layout' => $bRecent ? 'overflow-x-auto' : 'flex-wrap',
            'bx_if:create' => ['condition' => $bCreate, 'content' => $aForms + [
                'label' => _t($aMine ? '_bx_rooms_resume' : '_bx_rooms_create'),
            ]],
            'bx_repeat:hosts' => $aItems,
            'bx_if:empty' => ['condition' => !$aItems && !$aMine && !$bRecent && !$iBefore && !$iNext, 'content' => []],
            'bx_if:notice' => ['condition' => $bCreate, 'content' => []],
            'bx_if:footer' => ['condition' => $aMine || $bRecent || $iBefore || $iNext, 'content' => [
                'bx_if:remove' => ['condition' => !empty($aMine), 'content' => $aForms + ['id' => (int)($aMine['id'] ?? 0)]],
                'bx_if:all' => ['condition' => $bRecent || $iBefore, 'content' => [
                    'url' => $sTarget, 'label' => _t($bRecent ? '_bx_rooms_all' : '_bx_rooms_back'),
                ]],
                'bx_if:more' => ['condition' => !$bRecent && $iNext, 'content' => [
                    'url' => bx_html_attribute(bx_append_url_params($sUrl, ['before' => $iNext])),
                ]],
            ]],
        ]);
    }
}
