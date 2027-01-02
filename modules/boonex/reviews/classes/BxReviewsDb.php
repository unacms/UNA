<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Reviews Reviews
 * @ingroup     UnaModules
 *
 * @{
 */

/*
 * Module database queries
 */
class BxReviewsDb extends BxBaseModTextDb
{
    function __construct(&$oConfig)
    {
        parent::__construct($oConfig);
    }

    public function getVotingOptionLKey($iOptionId) {
        return $this->getOne("SELECT `lkey` FROM `bx_reviews_voting_options` WHERE `id` = :id", [
            'id' => $iOptionId,
        ]);
    }

    public function getVotingOptions() {
        return $this->getAll("SELECT `id`, `lkey` FROM `bx_reviews_voting_options` ORDER BY `order`");
    }

    public function getReviewedContent($iLimitFrom, $iLimitNum, $sOrderBy = 'avg_rating') {
        $CNF = &$this->_oConfig->CNF;

        if ($sOrderBy != 'avg_rating' && $sOrderBy != 'reviews_num') $sOrderBy = 'avg_rating';

        return $this->getAll("
            SELECT `bx_reviews_reviews`.`{$CNF['FIELD_REVIEWED_PROFILE']}`, AVG(NULLIF(`{$CNF['FIELD_VOTING_AVG']}`, 0)) AS `avg_rating`, COUNT(*) AS `reviews_num`
            FROM `bx_reviews_reviews`
            JOIN `sys_profiles` ON `sys_profiles`.`id` = `bx_reviews_reviews`.`{$CNF['FIELD_REVIEWED_PROFILE']}`
            WHERE `{$CNF['FIELD_REVIEWED_PROFILE']}` > 0 AND `sys_profiles`.`status` = 'active'
              AND `bx_reviews_reviews`.`{$CNF['FIELD_STATUS']}` = 'active'
              AND `bx_reviews_reviews`.`{$CNF['FIELD_STATUS_ADMIN']}` = 'active'
              AND (`{$CNF['FIELD_ALLOW_VIEW_TO']}` = :public OR `{$CNF['FIELD_ALLOW_VIEW_TO']}` = CONCAT('-', `{$CNF['FIELD_REVIEWED_PROFILE']}`))
            GROUP BY `{$CNF['FIELD_REVIEWED_PROFILE']}`
            ORDER BY `{$sOrderBy}` DESC, `{$CNF['FIELD_REVIEWED_PROFILE']}`
            LIMIT :from, :num
        ", [
            'public' => BX_DOL_PG_ALL,
            'from' => $iLimitFrom,
            'num' => $iLimitNum,
        ]);
    }
}

/** @} */
