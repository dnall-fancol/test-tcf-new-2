<?php

require_once('../includes/config.inc.php');
require_once('../includes/class.Projects.php');
require_once('../includes/class.Components.php');
require_once('../includes/class.Subsets.php');
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');
require_once('CreateChecklist_output_excel.php');
require_once('CreateChecklist_output_excel_licensing.php');
require_once('CreateChecklist_output_csv.php');

if(!isset($_REQUEST['project_id']) || empty($_REQUEST['project_id']))
    die('Cannot find project id');

$username = $_REQUEST['username'];
$project_id = $_REQUEST['project_id'];

if(isset($_REQUEST['csv']))
    $type = 'csv';
else if(isset($_REQUEST['licensing']))
    $type = 'licensing';
else
    $type = 'excel';

$preview = (isset($_REQUEST['preview'])) ? true : false;
$send_to_topps = (isset($_REQUEST['send_to_topps'])) ? true : false;

$results = array();

class CreateChecklistOutput {
    public $current_row = 1;

    public static $projectsTable = null;
    public static $componentsTable;
    public static $subsetsTable;

    public static $project;
    public static $components;

    public static function get_subjects_res($subset_id) {

        return mysql_query("SELECT
                                TRIM(CONCAT(cs.first_name, ' ', cs.last_name)) as player_name,
                                TRIM(cs.first_name) AS first_name,
                                TRIM(cs.last_name) AS last_name,
                                TRIM(cs.team) AS team,
                                TRIM(cs.card_number) AS card_number,
                                TRIM(cs.legal) AS legal,
                                TRIM(cs.card_title) AS card_title,
                                cp.card_id,
                                cs.alternate,
                                cs.plate_number
                            FROM cards ca
                            INNER JOIN card_panels cp ON ca.id = cp.card_id
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                ca.subset_id={$subset_id}
                                AND ca.active=1
                                AND LENGTH(TRIM(cs.exclude_from_checklist)) = 0
                                AND LENGTH(TRIM(cs.alternate)) = 0
                            ORDER BY cp.id, cs.subject_number");
    }

    public static function get_checklist_name($project_code, $ext, $pre = "templates/") {
        $version = 1;

        do {
            $file_name = "{$pre}CheckList_{$project_code}_VERSION{$version}{$ext}";
            $version++;
        } while(file_exists($file_name));

        return $file_name;
    }

    public static function create_csv($project_id) {
        self::setup_required_vars($project_id);
        $new_file_name = self::get_checklist_name(self::$project['code'], '.csv');
        $new_f = new CreateChecklistOutputCSV($new_file_name);

        return $new_file_name;
    }

    public static function create_excel($project_id) {
        CreateChecklistOutputExcel::setup_required_vars($project_id);
        $new_file_name = self::get_checklist_name(self::$project['code'], '.xls');
        $new_f = new CreateChecklistOutputExcel($new_file_name);

        return $new_file_name;
    }

    public static function create_licensing($project_id) {
        CreateChecklistOutputExcelLicensing::setup_required_vars($project_id);
        $new_file_name = self::get_checklist_name(self::$project['code'].'_licensing', '.xls');
        $new_f = new CreateChecklistOutputExcelLicensing($new_file_name);

        return $new_file_name;
    }

    public static function setup_required_vars($project_id) {
        if(empty(self::$projectsTable)) {
            self::$projectsTable = new Projects();
            self::$componentsTable = new Components();
            self::$subsetsTable = new Subsets();

            self::$project = self::$projectsTable->fetchById($project_id);
            self::$components = self::$componentsTable->fetchByProject(self::$project, 'name');
        }
    }

    public static function find_card_number($card_id, $plate_num = 1) {
        $res = mysql_query("SELECT TRIM(cs.card_number) card_number
                            FROM card_panels cp
                            INNER JOIN card_subjects cs ON cp.id = cs.card_panel_id
                            WHERE
                                cp.card_id = {$card_id}
                                AND cs.plate_number = {$plate_num}
                                AND TRIM(cs.card_number) != ''");
        $row = mysql_fetch_assoc($res);
        return ($row) ? $row['card_number'] : '';
    }

    public static function sort_subjects_card_num($a, $b) {
        return strnatcmp($a['card_number'], $b['card_number']);
        /*if ($a == $b) {
            return 0;
        }
        return ($a < $b) ? -1 : 1;*/
    }
}

if($send_to_topps) {
    $new_file_name_excel = CreateChecklistOutput::create_excel($project_id);
    $new_file_name_csv = CreateChecklistOutput::create_csv($project_id);
} else {
    if($type == 'excel') {
        $new_file_name_excel = CreateChecklistOutput::create_excel($project_id);
    } else if($type == 'licensing') {
        $new_file_name_licensing = CreateChecklistOutput::create_licensing($project_id);
    } else if($type == 'csv') {
        $new_file_name_csv = CreateChecklistOutput::create_csv($project_id);
    }
}

if($preview) {
    if($type == 'excel') {
        $results['to_dl_file'] = $new_file_name_excel;
    } else if($type == 'licensing') {
        $results['to_dl_file'] = $new_file_name_licensing;
    } else if($type == 'csv') {
        $results['to_dl_file'] = $new_file_name_csv;
    }
}

if($send_to_topps) {
    $project_code = CreateChecklistOutput::$project['code'];

    $message = "<html><head></head><body>";

    $message .= "{$username} has just sent you a checklist for {$project_code}.
                 Please add the correct nodeReferenceId to the CSV file, then visit
                 http://www.topps.com/import/checklist_cards_nodereference to upload the checklist.";

    $message .= "<br/><br/>\nThanks, <br/><br/>\n";
    $message .= "The Card Factory.";

    $message .= "</body></html>";
    $transport = new Zend_Mail_Transport_Smtp('192.168.14.244');
    Zend_Mail::setDefaultTransport($transport);

    $mail = new Zend_Mail();
    if(TCF_APP_ENV == 'PROD' || TCF_APP_ENV == 'STAGE') {
        $mail->addTo("vsita@collectfanatics.com", "Vince Sita");
        $mail->addTo("digital@topps.com", "Topps.com");
        $mail->addTo("dnall@collectfanatics.com", "Dan Nall");
    }

    $mail->addTo("krio@collectfanatics.com", "Kevin Rio");
    $mail->setFrom("noreply@rex3.com", "Checklist");
    $mail->setSubject("{$username} has just sent you a checklist for {$project_code}");

    $mail->setBodyHtml($message);

    $at = new Zend_Mime_Part(file_get_contents($new_file_name_excel));
    $at->type        = 'application/csv';
    $at->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
    $at->encoding    = Zend_Mime::ENCODING_BASE64;
    $e = explode("/", $new_file_name_excel);
    array_shift($e);
    $at->filename = implode("", $e);
    $mail->addAttachment($at);

    $at2 = new Zend_Mime_Part(file_get_contents($new_file_name_csv));
    $at2->type        = 'application/csv';
    $at2->disposition = Zend_Mime::DISPOSITION_ATTACHMENT;
    $at2->encoding    = Zend_Mime::ENCODING_BASE64;
    $e = explode("/", $new_file_name_csv);
    array_shift($e);
    $at2->filename = implode("", $e);
    $mail->addAttachment($at2);

    try {
        $mail->send();
    } catch (Exception $e) {
        error_log($e);
        //$notT = new Notifications();
        //$notT->createFromZendMail($mail);
    }

    $results['email_sent'] = true;
}

echo json_encode($results);

?>