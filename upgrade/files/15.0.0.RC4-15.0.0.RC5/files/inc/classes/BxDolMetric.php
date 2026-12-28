<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Parent class of a site metric. A metric is a row of the `sys_objects_metrics` table; its class
 * (`class_name`, loaded from `class_file` when it is set) returns the current samples of the metric.
 *
 * A module adds a metric with a row in its `enable.sql` and removes it in `disable.sql`. Metrics a module
 * adds are off until an admin selects them in Studio > Settings > Metrics.
 *
 * Rules for a metric class:
 * - Be cheap: an indexed count or a cheap read, never a full table scan or a join over a large table.
 *   The result is cached, but the first request after the cache expires still pays for it.
 * - Return no personal data, and keep the number of different label values small and bounded.
 *
 * @see BxDolMetrics
 */
class BxDolMetric extends BxDol
{
    protected $_aObject;

    public function __construct($aObject)
    {
        parent::__construct();

        $this->_aObject = $aObject;
    }

    /**
     * Current samples of the metric: a list of arrays with `value` (a number, or null when it
     * cannot be computed) and optional `labels` (name => value). Return an empty list to leave the metric out.
     */
    public function getSamples()
    {
        return [];
    }
}

/** @} */
