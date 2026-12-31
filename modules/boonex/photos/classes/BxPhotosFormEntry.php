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

        if ($this->_bIsApi || $this->aParams['display'] !== $CNF['OBJECT_FORM_ENTRY_DISPLAY_EDIT']
            || !isset($this->aInputs[$sField]) || !BxDolForm::isVisible($this->aInputs[$sField]))
            return parent::initChecker($aValues, $aSpecificValues);

        // Pending photos have no entry in the public location index yet.
        $aSpecificValues = (array)$aSpecificValues;
        if (!isset($aSpecificValues[$sPrefix . 'lat'], $aSpecificValues[$sPrefix . 'lng'])
            && !empty($aValues[$sField]) && is_string($aValues[$sField])
            && (($aValues[$CNF['FIELD_STATUS']] ?? 'active') !== 'active'
                || ($aValues[$CNF['FIELD_STATUS_ADMIN']] ?? 'active') !== 'active')) {
            $aLocation = unserialize($aValues[$sField], ['allowed_classes' => false]);
            if (is_array($aLocation) && $this->hasCoordinatesOnly($aLocation)) {
                $aSpecificValues[$sPrefix . 'lat'] = (string)$aLocation['lat'];
                $aSpecificValues[$sPrefix . 'lng'] = (string)$aLocation['lng'];
            }
        }

        // Keep removal available after the site turns off future imports.
        if ($this->hasCoordinatesOnly($aSpecificValues, $sPrefix)) {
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

    private function hasCoordinatesOnly($aValues, $sPrefix = '')
    {
        return empty($aValues[$sPrefix . 'country']) && empty($aValues[$sPrefix . 'city'])
            && is_numeric($aValues[$sPrefix . 'lat'] ?? null) && is_numeric($aValues[$sPrefix . 'lng'] ?? null);
    }

    protected function _processMetas(&$aValsToAdd)
    {
        parent::_processMetas($aValsToAdd);
        if (isset($this->aInputs['remove_coordinates']) && $this->getCleanValue('remove_coordinates') === '1') {
            $CNF = &$this->_oModule->_oConfig->CNF;
            $aLocation = BxDolMetatags::locationsRetrieveFromForm($CNF['FIELD_LOCATION_PREFIX'], $this);
            // A newly geocoded address replaces the old point in this same edit.
            $sPrefix = $CNF['FIELD_LOCATION_PREFIX'] . '_';
            if ((float)$aLocation[0] !== (float)$this->_aSpecificValues[$sPrefix . 'lat']
                || (float)$aLocation[1] !== (float)$this->_aSpecificValues[$sPrefix . 'lng'])
                return;

            $aLocation[0] = $aLocation[1] = '';
            $aValsToAdd[$CNF['FIELD_LOCATION']] = serialize(BxDolMetatags::locationsParseComponents($aLocation));
        }
    }
}

/** @} */
