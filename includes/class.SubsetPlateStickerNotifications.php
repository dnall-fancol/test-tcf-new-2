<?php
require_once('class.SubsetPlateStickerNotification.php');
require_once('class.Subsets.php');
require_once('class.Users.php');

class SubsetPlateStickerNotifications extends Zend_Db_Table_Abstract {
    protected $_name = 'subset_plate_sticker_notifications';
    protected $_rowClass = 'SubsetPlateStickerNotification';

    protected $_referenceMap    = array(
        'Subset' => array(
            'columns'           => 'subset_id',
            'refTableClass'     => 'Subsets',
            'refColumns'        => 'id'
        ),
        'CreatedUser' => array(
            'columns'           => 'created_by_user_id',
            'refTableClass'     => 'Users',
            'refColumns'        => 'id'
        )
    );

    public function fetchById($id) {
        return $this->fetchRow($this->select()->where('id = ?', $id));
    }
}
