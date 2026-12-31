<?php defined('BX_DOL') or die('hack attempt');
/**
 * Copyright (c) UNA, Inc - https://una.io
 * MIT License - https://opensource.org/licenses/MIT
 *
 * @defgroup    Photos Photos
 * @ingroup     UnaModules
 *
 * @{
 */

/**
 * Create/Edit entry form
 */
class BxPhotosFormEntry extends BxBaseModFilesFormEntry
{
    public function __construct($aInfo, $oTemplate = false)
    {
        $this->MODULE = 'bx_photos';
        parent::__construct($aInfo, $oTemplate);
    }

    public function initChecker($aValues = [], $aSpecificValues = [])
    {
        $CNF = &$this->_oModule->_oConfig->CNF;
        $sField = $CNF['FIELD_LOCATION'];
        $sPrefix = $CNF['FIELD_LOCATION_PREFIX'] . '_';
        unset($this->aInputs['remove_coordinates']);

        // A coordinate-only location otherwise looks like an empty address.
        // Keep removal available after the site turns off future imports.
        if (!$this->_bIsApi && $this->aParams['display'] === $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']
            && isset($this->aInputs[$sField]) && BxDolForm::isVisible($this->aInputs[$sField])
            && empty($aSpecificValues[$sPrefix . 'country']) && empty($aSpecificValues[$sPrefix . 'city'])
            && is_numeric($aSpecificValues[$sPrefix . 'lat'] ?? null) && is_numeric($aSpecificValues[$sPrefix . 'lng'] ?? null)) {
            $iPosition = array_search($sField, array_keys($this->aInputs), true);
            $aRemove = [
                'type' => 'checkbox', 'name' => 'remove_coordinates', 'value' => '1',
                'caption' => _t('_bx_photos_remove_coordinates', (float)$aSpecificValues[$sPrefix . 'lat'], (float)$aSpecificValues[$sPrefix . 'lng']),
            ];
            $this->aInputs = array_slice($this->aInputs, 0, $iPosition, true) + ['remove_coordinates' => $aRemove]
                + array_slice($this->aInputs, $iPosition, null, true);
        }

        return parent::initChecker($aValues, $aSpecificValues);
    }

    protected function _processMetas(&$aValsToAdd)
    {
        parent::_processMetas($aValsToAdd);
        if (isset($this->aInputs['remove_coordinates']) && $this->getCleanValue('remove_coordinates') === '1') {
            $CNF = &$this->_oModule->_oConfig->CNF;
            $aLocation = BxDolMetatags::locationsRetrieveFromForm($CNF['FIELD_LOCATION_PREFIX'], $this);
            $aLocation[0] = $aLocation[1] = '';
            $aValsToAdd[$CNF['FIELD_LOCATION']] = serialize(BxDolMetatags::locationsParseComponents($aLocation));
        }
    }
}

/** @} */
