<?php
require_once('class.ParallelsInactiveDeletion.php');

class ParallelsInactiveDeletions extends TableBaseAbstract {
    protected $_name = 'parallels_inactive_deletions';
    protected $_rowClass = 'ParallelsInactiveDeletion';

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
