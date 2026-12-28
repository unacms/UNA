<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * This class allow different implementations for location field.
 *
 * Add record to sys_objects_location_field table, like you are doing this for Comments or Voting objects:
 * - object: your object name, usually it is in the following format - vendor prefix, underscore, module prefix;
 * - module: module name
 * - title: translatable title
 * - class_name: user defined class name which is derived from BxDolLocationField.
 * - class_file: the location of the user defined class, leave it empty if class is located in system folders.
 */
class BxDolLocationField extends BxDolFactoryObject
{
    protected function __construct($aObject)
    {
        parent::__construct($aObject, null, 'BxDolLocationFieldQuery');
    }

   /**
     * Get object instance by object name
     * @param $sObject object name
     * @return object instance or false on error
     */
    public static function getObjectInstance($sObject)
    {
        return parent::getObjectInstanceByClassNames($sObject, null, 'BxDolLocationField', 'BxDolLocationFieldQuery');
    }

    public function genInputLocation (&$aInput, $oForm)
    {        
        // override this
        return 'not implemented';
    }

    // Plain address fields with hidden coordinates for geocoding, or editable coordinates without a provider.
    protected function getAddressInputs($aInput, $oForm, $bMinimized, $bCoordinates = false)
    {
        $aFields = array(
            'lat' => array('type' => 'hidden'),
            'lng' => array('type' => 'hidden'),
            'street_number' => array('type' => 'text', 'ph' => '_sys_location_ph_number'),
            'street' => array('type' => 'text', 'ph' => '_sys_location_ph_street'),
            'city' => array('type' => 'text', 'ph' => '_sys_location_ph_city'),
            'state' => array('type' => 'text', 'ph' => '_sys_location_ph_state'),
            'zip' => array('type' => 'text', 'ph' => '_sys_location_ph_zip'),
            'country' => array('type' => 'select', 'label' => '_sys_location_ph_country'),
        );
        if($bMinimized)
            unset($aFields['street_number'], $aFields['street'], $aFields['zip']);

        if ($bCoordinates) {
            $aFields['lat'] = ['type' => 'number', 'ph' => '_sys_location_ph_latitude', 'max' => 90];
            $aFields['lng'] = ['type' => 'number', 'ph' => '_sys_location_ph_longitude', 'max' => 180];
        }

        $sInputs = '';
        foreach ($aFields as $sKey => $a) {
            $aInputField = $aInput;
            $aInputField['name'] = $aInput['name'] . '_' . $sKey;
            $aInputField['type'] = $a['type'];
            $aInputField['value'] = $this->getLocationVal($aInput, $sKey, $oForm);
            if (!isset($aInputField['attrs']) || !is_array($aInputField['attrs']))
                $aInputField['attrs'] = [];
            if (isset($a['max'])) {
                $aInputField['attrs']['min'] = -$a['max'];
                $aInputField['attrs']['max'] = $a['max'];
                $aInputField['attrs']['step'] = 'any';
            }
            $aInputField['attrs']['placeholder'] = empty($a['ph']) ? '' : _t($a['ph']);
            // each part is named by itself for assistive technologies, not all by the field's caption
            if (!empty($a['ph']) || !empty($a['label']))
                $aInputField['area_label'] = !empty($a['label']) ? $a['label'] : $a['ph'];
            if ($bCoordinates) {
                $aInputField['attrs']['id'] = $oForm->getInputId($aInput) . '_' . $sKey;
                $sClass = $sKey === 'country' && $bMinimized ? 'col-span-2' : 'min-w-0';
            } else
                $sClass = 'bx-form-input-location-' . $sKey;
            $aInputField['attrs']['class'] = trim(($aInputField['attrs']['class'] ?? '') . ' ' . $sClass);

            if ('country' == $sKey) {
                $aCountries = BxDolFormQuery::getDataItems('Country');
                array_unshift($aCountries, array('key' => '', 'value' => _t('_sys_please_select')));
                $aInputField['values'] = $aCountries;
                $sInputs .= $oForm->genInputSelect($aInputField);
            }
            else {
                $sInputs .= $oForm->genInputStandard($aInputField);
            }
        }
        return $sInputs;
    }

    public function getLocationVal ($aInput, $sIndex, $oForm) 
    {
        $aSpecificValues = $oForm->getSpecificValues();

        $s = $aInput['name'] . '_' . $sIndex;
        if (isset($aSpecificValues[$s]))
            return $aSpecificValues[$s];

        return $oForm->getCleanValue($s);
    }

    public function setLocationVals ($aInput, $aVals, $oForm)
    {	
        $oForm->setSpecificValue($aInput['name'] . '_lat', $aVals['lat']);
        $oForm->setSpecificValue($aInput['name'] . '_lng', $aVals['lng']);
        $oForm->setSpecificValue($aInput['name'] . '_country', $aVals['country']);
        $oForm->setSpecificValue($aInput['name'] . '_state', $aVals['state']);
        $oForm->setSpecificValue($aInput['name'] . '_city', $aVals['city']);
        $oForm->setSpecificValue($aInput['name'] . '_zip', $aVals['zip']);
        $oForm->setSpecificValue($aInput['name'] . '_street', $aVals['street']);
        $oForm->setSpecificValue($aInput['name'] . '_street_number', $aVals['street_number']);

        return true;
    }

    public function setLocationVal ($aInput, $sIndex, $sVal, $oForm)	
    {	
        $s = $aInput['name'] . '_' . $sIndex;
        $oForm->setSpecificValue($s, $sVal);
        return true;
    }
}

/** @} */
