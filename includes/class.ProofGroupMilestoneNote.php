<?php

require_once('class.Users.php');

class ProofGroupMilestoneNote extends Zend_Db_Table_Row_Abstract {
    public $note_display = '';
    public $username = '';
    public $date_display = '';

    private static $usersClass = null;

    public function init() {
        if(!self::$usersClass)
            self::$usersClass = new Users();

        $this->date_display = date("m-d-y", strtotime($this->dt_added));
        $this->username = self::$usersClass->fetchById($this->user_id)->username;
        $this->note_display = "<span class='proofgroup_milestone_note_date'>{$this->date_display}</span> <span class='proofgroup_milestone_note_username'>{$this->username}</span> {$this->note}";
    }

    public function get_ajax_array() {
        $arr = $this->toArray();
        $arr['note_display'] = $this->note_display;
        $arr['date_display'] = $this->date_display;
        return $arr;
    }
}

?>