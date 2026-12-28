<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaBaseView UNA Base Representation Classes
 * @{
 */

/**
 * System services for 'Views' engine.
 */
class BxBaseViewServices extends BxDol
{
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-views Views
     * @subsubsection bx_system_general-record record
     * 
     * @code bx_srv('system', 'record', [[...]], 'TemplViewServices'); @endcode
     * 
     * Records the views of what a client showed its viewer: a feed card on screen, an opened content page.
     * @param $aParams an array with `items`, each of `s` (view system), `o` (object id) and `k` (the key the
     *        object's `views` data gave this viewer)
     * @return an array with `counted`: the objects whose views went up, with their new `count`
     * 
     * @see BxBaseViewServices::serviceRecord
     */
    /** 
     * @ref bx_system_general-record "record"
     * @api @ref bx_system_general-record "record"
     */
    public function serviceRecord($aParams = [])
    {
        if(is_string($aParams))
            $aParams = json_decode($aParams, true);

        $aItems = is_array($aParams) && isset($aParams['items']) && is_array($aParams['items']) ? $aParams['items'] : [];

        return ['counted' => BxDolView::record($aItems)];
    }

    /**
     * @page service Service Calls
     * @section bx_system_general System Services 
     * @subsection bx_system_general-views Views
     * @subsubsection bx_system_general-get_performed_by get_performed_by
     * 
     * @code bx_srv('system', 'get_performed_by', [[...]], 'TemplViewServices'); @endcode
     * 
     * Gets who viewed an object, for a viewer allowed to see it.
     * @param $aParams an array with `s` (view system) and `o` (object id), and optional `start` and `per_page`
     * 
     * @see BxBaseViewServices::serviceGetPerformedBy
     */
    /** 
     * @ref bx_system_general-get_performed_by "get_performed_by"
     * @api @ref bx_system_general-get_performed_by "get_performed_by"
     */
    public function serviceGetPerformedBy($aParams)
    {
        if(is_string($aParams))
            $aParams = json_decode($aParams, true);

        if(empty($aParams['s']) || empty($aParams['o']))
            return ['code' => BX_DOL_OBJECT_ERR_NOT_AVAILABLE];

        $oView = BxDolView::getObjectInstance($aParams['s'], (int)$aParams['o']);
        if(!$oView || !$oView->isEnabled())
            return ['code' => BX_DOL_OBJECT_ERR_NOT_AVAILABLE];

        return $oView->getPerformedByAPI($aParams);
    }
}

/** @} */
