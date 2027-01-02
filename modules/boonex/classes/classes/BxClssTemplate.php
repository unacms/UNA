<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Classes Classes
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module representation.
 */
class BxClssTemplate extends BxBaseModTextTemplate
{
    public function answerReviews($iContext, $aItems, $bAll, $iPage, $bMore)
    {
        $sBase = BX_DOL_URL_ROOT . 'page.php?i=classes-context&profile_id=' . (int)$iContext;
        $sPage = $sBase . ($bAll ? '&answers=all' : '') . '&answers_page=';
        return $this->parseHtmlByName('answer_reviews.html', [
            'toggle_url' => bx_html_attribute($sBase . ($bAll ? '' : '&answers=all')),
            'toggle_label' => _t($bAll ? '_bx_classes_answers_pending' : '_bx_classes_answers_all'),
            'bx_repeat:answers' => $aItems,
            'bx_if:empty' => ['condition' => !$aItems, 'content' => []],
            'bx_if:prev' => ['condition' => $iPage > 1, 'content' => ['url' => bx_html_attribute($sPage . ($iPage - 1))]],
            'bx_if:next' => ['condition' => $bMore, 'content' => ['url' => bx_html_attribute($sPage . ($iPage + 1))]],
        ]);
    }

    public function answerDecision($aAnswer, $bReview)
    {
        $bForm = $bReview && $aAnswer['cmt_answer'] === 'pending';
        return $this->parseHtmlByName('answer_decision.html', [
            'status' => _t('_bx_classes_answers_' . $aAnswer['cmt_answer']),
            'bx_if:review' => ['condition' => $bForm, 'content' => [
                'action' => bx_html_attribute(BX_DOL_URL_ROOT . 'modules/index.php?r=classes/review_answer/'),
                'token' => $bForm ? bx_html_attribute((string)BxDolForm::getCsrfToken()) : '',
                'lesson' => (int)$aAnswer['cmt_object_id'],
                'answer' => (int)$aAnswer['cmt_id'],
            ]],
        ]);
    }

    function __construct(&$oConfig, &$oDb)
    {
        $this->MODULE = 'bx_classes';

        parent::__construct($oConfig, $oDb);
    }

    /**
     * Use Gallery image for both because currently there is no Unit types with small thumbnails.
     */
    protected function getUnitThumbAndGallery ($aData)
    {
        list($sPhotoThumb, $sPhotoGallery) = parent::getUnitThumbAndGallery($aData);

        return array($sPhotoGallery, $sPhotoGallery);
    }

    public function getTitle($aData, $mixedProcessOutput = BX_DATA_TEXT)
    {
        $sTitle = parent::getTitle($aData, $mixedProcessOutput);

        if ($this->_oModule->serviceIsClassCompleted($aData['id'])) {
            $sStatusClass = 'bx-classes-class-status-completed';
        }
        else {
            $sStatusClass = 'bx-classes-class-status-avail';
        }

        return $this->parseHtmlByName('classes_class_title.html', array(
            'status' => $sStatusClass,
            'bx_if:completed' => array(
                'condition' => 'bx-classes-class-status-completed' == $sStatusClass,
                'content' => array('title' => $sTitle),
            ),
            'bx_if:avail' => array(
                'condition' => 'bx-classes-class-status-avail' == $sStatusClass,
                'content' => array('title' => $sTitle),
            ),
        ));
    }
}

/** @} */
