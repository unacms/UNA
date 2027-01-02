<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * This class allow different implementations for displaying maps.
 *
 * Add record to sys_objects_location_map table, like you are doing this for Comments or Voting objects:
 * - object: your object name, usually it is in the following format - vendor prefix, underscore, module prefix;
 * - module: module name
 * - title: translatable title
 * - class_name: user defined class name which is derived from BxDolLocationField.
 * - class_file: the location of the user defined class, leave it empty if class is located in system folders.
 */
class BxDolLocationMap extends BxDolFactoryObject
{
    protected function __construct($aObject, $oTemplate = null)
    {
        parent::__construct($aObject, $oTemplate, 'BxDolLocationFieldQuery');
    }

   /**
     * Get object instance by object name
     * @param $sObject object name
     * @return object instance or false on error
     */
    public static function getObjectInstance($sObject, $oTemplate = null)
    {
        return parent::getObjectInstanceByClassNames($sObject, $oTemplate, 'BxDolLocationMap', 'BxDolLocationMapQuery');
    }

    /**
     * Get location map for single address
     * @param $aLocation location array with the following indexes: 
     *          lat, lng, country, state, city, zip, street, street_number
     * @param $sLocationHtml formatted address string
     * @param $aParams some specific params
     */
    public function getMapSingle($aLocation, $sLocationHtml = '', $aParams = array())
    {
        // override this method
        return '';
    }

    /**
     * Use only the address detail already stored for this location.
     * A null result keeps the provider's existing default, including on older app clients.
     */
    public static function getLocationZoom(array $aLocation, $mixedOverride = null): ?int
    {
        $iZoom = self::validZoom($mixedOverride) ?? self::validZoom($aLocation['zoom'] ?? null);
        if ($iZoom !== null || getParam('sys_location_map_zoom_auto') !== 'on') {
            return $iZoom;
        }

        foreach (['street', 'zip', 'city', 'state', 'country'] as $sField) {
            if (trim((string)($aLocation[$sField] ?? '')) !== '') {
                return self::validZoom(getParam('sys_location_map_zoom_' . $sField)) ?? self::defaultZoom();
            }
        }
        return self::defaultZoom();
    }

    protected function getSingleMapZoom(array $aLocation, $mixedOverride): int
    {
        return self::getLocationZoom($aLocation, $mixedOverride) ?? self::defaultZoom();
    }

    private static function defaultZoom(): int
    {
        return self::validZoom(getParam('sys_location_map_zoom_default')) ?? 7;
    }

    private static function validZoom($mixedZoom): ?int
    {
        if (!is_int($mixedZoom) && !is_string($mixedZoom)) {
            return null;
        }
        $iZoom = filter_var($mixedZoom, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 22]]);
        return $iZoom === false ? null : $iZoom;
    }

    public function addCssJs()
    {
    }
}

/** @} */
