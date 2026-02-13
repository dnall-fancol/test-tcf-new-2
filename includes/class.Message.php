<?php

require_once('function.NoResponseCurlRequest.php');

class Message extends Zend_Db_Table_Row_Abstract
{
    public $created_by = null;
    private static $usersTable = null;

    private function get_users_table() {
        if(empty(self::$usersTable))
            self::$usersTable = new Users();
    }

    public function get_created_by() {
        if(!empty($created_by)) { return $this->created_by; }
        $this->get_users_table();
        $this->created_by = self::$usersTable->fetchById($this->user_id);
        return $this->created_by;
    }

    public function close_request_for_text_on_click($User) {
        curl_request_no_response(
            URL_APPLICATION_BASE.'Messaging/class.miscMessagingFunctions.php',
            array(
                'changeStatus' => '1',
                'closingNote' => "{$User->getFirstInitialLastName()} closed message by clicking upload link.",
                'messageId' => $this->id,
                'closed_by_user_id' => $User->id
            )
        );
    }
}

?>