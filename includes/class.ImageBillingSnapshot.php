<?php
require_once('class.Users.php');
require_once('class.ImageBillingSnapshotNotes.php');

class ImageBillingSnapshot extends Zend_Db_Table_Row_Abstract {
    public $snapshot_decoded = array();
    public $name_disp = '';
    public $date_disp = '';
    public $user_date_disp = '';
    public $user = null;

    protected static $usersClass = null;

    public function init() {
        if(self::$usersClass === null)
            self::$usersClass = new Users();

        $this->name = trim($this->name);

        $this->user = self::$usersClass->fetchById($this->user_id);
        $this->snapshot_decoded = json_decode($this->snapshot, true);
        $this->date_disp = date("m/d/Y g:iA", strtotime($this->dt_snapshot));
        $this->user_date_disp = "{$this->user->getFirstInitialLastName()} - {$this->date_disp}";

        if(empty($this->name))
            $this->name_disp = $this->user_date_disp;
        else
            $this->name_disp = $this->name;
    }

    public function getNotes() {
        $notesT = new ImageBillingSnapshotNotes();
        return $notesT->fetchBySnapshotId($this->id);
    }
}
