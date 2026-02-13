<?php
require_once('class.ImageBillingSnapshotNote.php');

class ImageBillingSnapshotNotes extends TableBaseAbstract {
    protected $_name = 'image_billing_snapshot_notes';
    protected $_rowClass = 'ImageBillingSnapshotNote';

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }

    public function fetchBySnapshotId($id) {
        return $this->fetchAll($this->select()->where('image_billing_snapshot_id = ?', $id));
    }
}
