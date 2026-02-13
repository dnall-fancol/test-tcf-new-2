<?php
/**
 * @property int $id
 * @property int $hidden
 * @property int $hidden_by
 * @property int $created_by
 * @property string $hidden_at
 * @property string $created_at
 * @property string $created_at_display
 * @property string $custom_text_color
 * @property string $custom_background_color
 * @property string $note
 */
class ToppsDailyScheduleProjectNote extends Zend_Db_Table_Row_Abstract {
    public $created_at_display = '';

    public function init() {
        $this->created_at_display = date('n/j/y g:ia', strtotime($this->created_at));
    }

    public function hide_note($user_id) {
        $this->hidden = 1;
        $this->hidden_by = $user_id;
        $this->hidden_at = new Zend_Db_Expr('NOW()');
    }

    public function unhide_note() {
        $this->hidden = 0;
    }

    protected $_created_by = null;

    /**
     * @return null|User
     */
    public function get_created_by() {
        if($this->_created_by === null) {
            $usersT = new Users();
            $this->_created_by = $usersT->fetchById($this->created_by);
        }
        return $this->_created_by;
    }

    public function toArray() {
        $arr = parent::toArray();
        $arr['created_by_name'] = $this->get_created_by()->getFirstInitialLastName();
        $arr['created_at_display'] = $this->created_at_display;
        return $arr;
    }
}
