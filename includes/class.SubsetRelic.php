<?php
/**
 * @property int $id
 * @property int $subset_id
 * @property int $subset_relic_type_id
 * @property int $alternate_relic_type_id
 * @property float $relic_width
 * @property float $relic_height
 */
class SubsetRelic extends Zend_Db_Table_Row_Abstract {
    private $_relicType = null;
    private $_altRelicType = null;

    public function getRelicType() {
        if($this->_relicType === null) {
            $typeT = new SubsetRelicTypes();
            $this->_relicType = $typeT->fetchById($this->subset_relic_type_id);
        }
        return $this->_relicType;
    }

    public function getAltRelicType() {
        if($this->_altRelicType === null && $this->alternate_relic_type_id) {
            $typeT = new SubsetRelicTypes();
            $this->_altRelicType = $typeT->fetchById($this->alternate_relic_type_id);
        }
        return $this->_altRelicType;
    }
}
