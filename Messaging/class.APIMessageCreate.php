<?php

if(!defined('PATH_APPLICATION_BASE')) {
    require_once('../includes/config.inc.php');
}

require_once(PATH_APPLICATION_BASE.'includes\\function.NoResponseCurlRequest.php');

class APIMessageCreate  {
    private $message = null;
    private $recipients = array();

    private static $messagesTable = null;

    public $proof_group_milestone_id = 0;

    public function __construct() {
        if(!self::$messagesTable)
            self::$messagesTable = new Messages();

        $this->message = array();
    }

    public function send() {
        $this->message['recipients'] = implode("__glue__", $this->recipients);

        if(!isset($this->message['message_category_id']))
            $this->message['message_category_id'] = 0;

        if(!isset($this->message['rexOnly']))
            $this->message['rexOnly'] = 0;

        if(!isset($this->message['include_coordinators']))
            $this->message['include_coordinators'] = 0;

        if(!isset($this->message['subsetSelect']))
            $this->message['subsetSelect'] = 0;

        if(!isset($this->message['panelSelect']))
            $this->message['panelSelect'] = 0;

        $this->message['proof_group_milestone_id'] = $this->proof_group_milestone_id;

        if(!empty($this->message['proof_group_milestone_id']) && is_numeric($this->message['proof_group_milestone_id']))
            $this->message['auto_close'] = 1;

        curl_request_no_response(URL_APPLICATION_BASE."Messaging/message_send_process.php", $this->message);
        //echo json_encode($this->message);
    }

    public function add_recipient($user_id) {
        $this->recipients[] = $user_id;
    }

    public function assign_to($user_id) {
        $this->message['assignedTo'] = $user_id;
    }

    public function set_schedule_date($date_str) {
        $this->message['message_category_id'] = $date_str;
    }

    public function from($user_id) {
        $this->message['user_id'] = $user_id;
    }

    public function set_message_type($type_name) {
        $id = null;

        if(is_numeric($type_name)) {
            $id = $type_name;
        } else {
            $res = mysql_query("SELECT id FROM message_types WHERE `name`='{$type_name}'");
            $row = mysql_fetch_assoc($res);

            if($row)
                $id = $row['id'];
            else
                $id = 2;
        }

        $this->message['message_type_id'] = $id;
    }

    public function set($attribute, $value) {
        $this->message[$attribute] = $value;
    }
}

?>
