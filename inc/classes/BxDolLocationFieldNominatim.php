<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    UnaCore UNA Core
 * @{
 */

/**
 * Plain fields with Nomination service geocoding
 */
class BxDolLocationFieldNominatim extends BxDolLocationField
{
    protected $_sEndpoint;

    protected function __construct($aObject)
    {
        parent::__construct($aObject);

        $this->_sEndpoint = bx_append_url_params($this->getNominatimServer() . '/search', [
            'email' => $this->getNominatimEmail(),
            'addressdetails' => 1
        ]);
    }

    public function getLocation($aAddress, $sFormat = 'json', $iLimit = 1) 
    {
        $sEndpoint = bx_append_url_params($this->_sEndpoint, array_merge([
            'format' => $sFormat,
            'limit' => $iLimit
        ], $aAddress));

        $sHttpCode = null;
        $sResults = bx_file_get_contents($sEndpoint, [], 'get', [], $sHttpCode, [], 0, [], true);
        if(empty($sResults))
            return false;
        
        $aResults = json_decode($sResults, true);
        if(empty($aResults) || !is_array($aResults))
            return false;
        
        $aLocations = [];
        foreach($aResults as $aResult) {
            if(empty($aResult) || !is_array($aResult))
                continue;
            
            $aLocations[] = [
                'lat' => $aResult['lat'],
                'lon' => $aResult['lon'],
                'address' => $aResult['address'],
            ];
        }

        if(empty($aLocations))
            return false;

        return $iLimit == 1 ? array_shift($aLocations) : $aLocations;
    }

    public function genInputLocation (&$aInput, $oForm)
    {        
        $isManualInput = (int)(isset($aInput['manual_input']) && $aInput['manual_input']);
        if (!$isManualInput) {
            $aVars = array();
            $aInputField = $aInput;

            $aLocationIndexes = BxDolForm::$LOCATION_INDEXES;
            foreach ($aLocationIndexes as $sKey)
                $aVars[$sKey] = $this->getLocationVal($aInput, $sKey, $oForm);

            $aInputField['caption'] = _t('_sys_location_field_label');

            if ($this->getLocationVal($aInput, 'lat', $oForm) && $this->getLocationVal($aInput, 'lng', $oForm))
                $aInputField['checked'] = true;
            else
                $aInputField['checked'] = $oForm->getCleanValue($aInput['name'] . '_lat') && $oForm->getCleanValue($aInput['name'] . '_lng') ? 1 : 0;

            $sLocationString = _t($aInputField['checked'] ? '_sys_location_undefined' : '_sys_location_field_label');
            if ($aVars['country']) {
                $aCountries = BxDolFormQuery::getDataItems('Country');
                $sLocationString = ($aVars['street_number'] ? $aVars['street_number'] . ', ' : '') . ($aVars['street'] ? $aVars['street'] . ', ' : '') . ($aVars['city'] ? $aVars['city'] . ', ' : '') . ($aVars['state'] ? $aVars['state'] . ', ' : '') . $aCountries[$aVars['country']];
            }
            elseif ($aVars['lat'] || $aVars['lng']) {
                $sLocationString = $aVars['lat'] . ', ' . $aVars['lng'];
            }

            $aVars['form_id'] = $oForm->id;
            $aVars['name'] = $aInput['name'];
            $aVars['input'] = $oForm->genInputSwitcher($aInputField);
            $aVars['id_status'] = $oForm->getInputId($aInput) . '_status';
            $aVars['location_string'] = $sLocationString;
            $aVars['nominatim_server'] = $this->getNominatimServer();
            $aVars['nominatim_email'] = $this->getNominatimEmail();            

            $sRet = $oForm->getTemplate()->parseHtmlByName('location_field_plain_auto.html', $aVars);
        }
        else {
            $bMinimized = isset($aInput['minimized']) && $aInput['minimized'];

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

            $sInputs = '';
            foreach ($aFields as $sKey => $a) {
                $aInputField = $aInput;
                $aInputField['name'] = $aInput['name'] . '_' . $sKey;
                $aInputField['type'] = $a['type'];
                $aInputField['value'] = $this->getLocationVal($aInput, $sKey, $oForm);
                if (!isset($aInputField['attrs']) || !is_array($aInputField['attrs']))
                    $aInputField['attrs'] = [];
                $aInputField['attrs']['placeholder'] = empty($a['ph']) ? '' : _t($a['ph']);
                // each part is named by itself for assistive technologies, not all by the field's caption
                if (!empty($a['ph']) || !empty($a['label']))
                    $aInputField['area_label'] = !empty($a['label']) ? $a['label'] : $a['ph'];
                if (isset($aInputField['attrs']['class']))
                    $aInputField['attrs']['class'] .= ' bx-form-input-location-' . $sKey;
                else
                    $aInputField['attrs']['class'] = 'bx-form-input-location-' . $sKey;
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
            $sRet = $oForm->getTemplate()->parseHtmlByName('location_field_plain.html', $this->getManualLocationVars($aInput, $oForm) + array(
                'form_id' => $oForm->id,
                'name' => $aInput['name'],
                'minimized' => $bMinimized ? 'minimized' : '',
                'nominatim_server' => bx_html_attribute($this->getNominatimServer()),
                'nominatim_email' => bx_html_attribute($this->getNominatimEmail()),
                'inputs' => $sInputs,
                'normalize_names' => getParam('sys_location_normalize_names') ? 1 : 0,
                
            ));
        }
        return $sRet;
    }

    protected function getNominatimServer ()
    {
        return trim(trim(getParam('sys_nominatim_server')), '/');
    }

    protected function getNominatimEmail ()
    {
        return trim(getParam('sys_nominatim_email'));
    }
}

/** @} */
