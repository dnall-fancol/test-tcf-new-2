<?php
class SubsetPlateStickerNotification extends Zend_Db_Table_Row_Abstract {
    public function getCreatedDisplay() {
        return date("m/d/Y g:i A", strtotime($this->dt_created));
    }
}
