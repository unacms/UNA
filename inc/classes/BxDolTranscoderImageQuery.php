<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * @see BxDolTranscoderVideo
 */
class BxDolTranscoderImageQuery extends BxDolTranscoderQuery
{
    /** Indexed prefix on the object and the original numeric storage id. */
    public function getCardCopyIds($iOriginal)
    {
        return $this->getColumn("SELECT `file_id` FROM {$this->_sTableFiles} WHERE `transcoder_object` = :object AND `handler` LIKE :prefix", [
            'object' => $this->_aObject['object'],
            'prefix' => (int)$iOriginal . '@w%',
        ]);
    }

    public function __construct($aObject)
    {
        parent::__construct($aObject, false);
        $this->_sTableFiles = '`sys_transcoder_images_files`';
        $this->_sHandlerPrefix = 'sys_image_transcoder_';
    }
}

/** @} */

