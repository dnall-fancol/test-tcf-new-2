<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Users.php');
require_once('../includes/function.NoResponseCurlRequest.php');
require_once("includes/getExcelInfo.php");
require_once("includes/SLVerification.php");
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

class AutoUploadSLDrop
{
    public $uploaded_file_name;
    public $user_uploading;

    public $project_id;

    public $sl_has_errors = false;
    public $errors_list = array();

    public static $usersClass = null;

    public function __construct($up_fn = null, $u_up = null, $from_array = null)
    {
        if ($up_fn)
            $this->uploaded_file_name = $up_fn;

        if (self::$usersClass === null)
            self::$usersClass = new Users();

        if ($u_up) {
            if ($u_up instanceof User || is_array($u_up))
                $this->user_uploading = $u_up;
            else if (is_numeric($u_up))
                $this->user_uploading = self::$usersClass->fetchById($u_up);
            else
                $this->user_uploading = self::$usersClass->fetchByEmail($u_up);
        }

        if ($from_array && is_array($from_array)) {
            foreach ($from_array as $k => $v) {
                if (property_exists($this, $k))
                    $this->{$k} = $v;
            }
        }
    }

    protected function convert_user_to_array()
    {
        if ($this->user_uploading instanceof User)
            $this->user_uploading = $this->user_uploading->toArray();
    }

    public function start_upload()
    {
        $this->convert_user_to_array();
        $this_json = json_encode($this);
        $params = array();
        $params['auto_upload_sl_drop'] = $this_json;
        $params['excelFileName'] = $this->uploaded_file_name;
        //$this->debug_email_error($params);
        $this->post_to('componentSelector', $params);
    }

    public function start_mapping($params)
    {
        $this->convert_user_to_array();
        $this_json = json_encode($this);
        $params['auto_upload_sl_drop'] = $this_json;
        $this->post_to('mappingForm', $params);
    }

    public function start_verification($params)
    {
        $this->convert_user_to_array();
        $this_json = json_encode($this);
        $params['auto_upload_sl_drop'] = $this_json;
        $this->post_to('verification', $params);
    }

    public function start_confirm($params)
    {
        $this->convert_user_to_array();
        $this_json = json_encode($this);
        $params['auto_upload_sl_drop'] = $this_json;
        $this->post_to('ConfirmUploading', $params);
    }

    protected function post_to($page, $params)
    {
        curl_request_no_response(URL_APPLICATION_BASE . "Excel_V2/{$page}.php", $params);
    }

    public function stop_upload_due_to_errors()
    {
        $this->send_email_error();
    }

    public function send_email_error()
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->addTo('kevinrio@gmail.com', 'Krio');

        if (TCF_APP_ENV == 'PROD') {
            $mail->addCc('vsita@collectfanatics.com', 'Vsita');
            $mail->addCc($this->user_uploading['email'], $this->user_uploading['username']);
        }

        $mail->setFrom("noreply@rex3.com", "SL Importer");
        $mail->setSubject("SL Upload Errors - List not imported - {$this->uploaded_file_name}");

        $message = "<html><head></head><body>";
        $message .= "<b>The following errors prevented your Subject List from being imported.</b> <br/><br/>";

        foreach ($this->errors_list as $error) {
            $message .= "{$error} <br/>";
        }

        $message .= "</body></html>";

        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public static function debug_email_error($msg)
    {
        $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
        Zend_Mail::setDefaultTransport($transport);
        $mail = new Zend_Mail();
        $mail->addTo('kevinrio@gmail.com', 'Krio');

        $mail->setFrom("noreply@rex3.com", "SL Importer");
        $mail->setSubject("Import debug");

        $message = "<html><head></head><body>";
        if (is_array($msg)) $msg = json_encode($msg);
        $message .= $msg;
        $message .= "</body></html>";

        $mail->setBodyHtml($message);

        try {
            $mail->send();
        } catch (Exception $e) {
            error_log($e);
            $notT = new Notifications();
            $notT->createFromZendMail($mail);
        }
    }

    public function add_error($error_str)
    {
        $this->sl_has_errors = true;
        $this->errors_list[] = $error_str;
    }

    public static function get_object_from_json($json)
    {
        $arr = json_decode($json, true);
        return new AutoUploadSLDrop(null, null, $arr);
    }
}
