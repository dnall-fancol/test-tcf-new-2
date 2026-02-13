<?php
require_once('class.Users.php');

class DesignerViewNote extends Zend_Db_Table_Row_Abstract {
    protected $user = null;
    public $createdDisplay = '';

    protected static $usersClass = null;

    public function init() {
        $this->createdDisplay = date("n/j", strtotime($this->created));
    }

    public function getUser() {
        if($this->user !== null) return $this->user;
        if(!self::$usersClass) self::$usersClass = new Users();
        $this->user = self::$usersClass->fetchById($this->user_id);
        return $this->user;
    }

    public function getDisplay() {
        $classes = array('dvNote');
        if($this->hidden_user_id) $classes[] = 'dvNoteHidden';
        $html = "<div id='dvNoteId_{$this->id}' class='".implode(' ', $classes)."'>";
        $html .= "<span class='note_created'>{$this->createdDisplay}</span>";
        $html .= "<span class='note_user'>{$this->getUser()->getFirstInitialLastName()}</span>";
        $html .= "<span class='note_note'>{$this->note}</span>";
        $html .= '</div>';
        return $html;
    }
}
