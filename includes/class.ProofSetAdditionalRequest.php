<?php

require_once('class.Users.php');

class ProofSetAdditionalRequest extends Zend_Db_Table_Row_Abstract {
    public $dt_updated_str = '';
    public $updated_by_user = null;
    public $request_with_details = '';

    public static $usersClass = null;

    public function init() {
        if(self::$usersClass === null)
            self::$usersClass = new Users();

        $this->updated_by_user = self::$usersClass->fetchById($this->updated_by, true);
        $this->dt_updated_str = date("m-d-Y", strtotime($this->dt_updated));
        $this->get_request_with_details();
    }

    public function get_request_with_details($hide_addressed_info = false, $with_delete_button = false) {
        if($hide_addressed_info) {
            $addressed_disp = '';
        } else {
            $addressed_disp = (empty($this->is_addressed)) ?
                "<input type='checkbox' title='Address this request' class='additional_request_checkbox'/>" :
                "<span style='color: red'>Addressed</span>";
        }

        if($with_delete_button) {
            $delete_button = "<img src='../images/red_x.png' class='delete_add_request' title='Delete request'/>";
        } else {
            $delete_button = '';
        }

        $updatedByUsername = '';

        if ($this->updated_by_user) {
            $updatedByUsername = $this->updated_by_user->username;
        }

        $this->request_with_details = "
            <span class=\"additional_request\" id=\"additionalRequest_{$this->id}\">
                {$this->request}
                <span style=\"color: green;\">{$this->dt_updated_str}</span>
                <span style=\"color: #067EBD;\">{$updatedByUsername}</span>
                {$addressed_disp}
                {$delete_button}
            </span>
        ";

        return $this->request_with_details;
    }

    public function toArray() {
        $arr = parent::toArray();
        $arr['updated_by_user'] = $this->updated_by_user->toArray();
        $arr['dt_updated_str'] = $this->dt_updated_str;
        $arr['request_with_details'] = $this->request_with_details;
        return $arr;
    }
}

?>