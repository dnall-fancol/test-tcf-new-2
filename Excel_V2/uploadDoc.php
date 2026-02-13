<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

define('CLI',PHP_SAPI==='cli');
$time_start = microtime(true);

require_once("includes/getExcelInfo.php");
require_once("includes/SLVerification.php");
require_once("includes/uploadDoc.php");
require_once("includes/RexCellFormatters.php");
require_once('Zend/Mail.php');
require_once('Zend/Mail/Transport/Smtp.php');

//////////////////////////////////////////////////////////////

if(CLI || isset($_REQUEST['force_from_url'])) {
    require_once(PATH_APPLICATION_BASE.'includes\\class.DataQueueSubjectList.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.Snoopy.php');
    require_once(PATH_APPLICATION_BASE.'includes\\function.NoResponseCurlRequest.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.SubjectListChangeDetails.php');
    require_once(PATH_APPLICATION_BASE.'JobJackets\\JobJacketCreator.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.ToppsDailyScheduleRows.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.CardSubjectAutoTypes.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.CardSubjectRelicTypes.php');
    require_once(PATH_APPLICATION_BASE.'includes\\class.ProofSetPageAnnotationCategories.php');
    require_once(PATH_APPLICATION_BASE.'Dashboard\\class.CardPanelsNoZ.php');
    require_once(PATH_APPLICATION_BASE.'api\\dashCrons.php');
    require_once(PATH_APPLICATION_BASE.'DataTools\\syncCardPanelsAndImages.php');
    require_once(PATH_APPLICATION_BASE.'ScheduledTasks\\ERQEventHelpers\\ERQFourAllUpdateCard.php');

    if(isset($_REQUEST['force_from_url'])) {
        $idOfSubjectListRow = $_REQUEST['force_from_url'];
    } else {
        $idOfSubjectListRow = $argv[1];
    }

    mysql_query("UPDATE subject_lists SET started_upload=1 WHERE id={$idOfSubjectListRow}");
    $res_get_sl = mysql_query("SELECT * FROM subject_lists WHERE id={$idOfSubjectListRow}");
    $sl_row = mysql_fetch_assoc($res_get_sl);

    $excelFileName = PATH_APPLICATION_BASE.'Excel_V2\\excel-files\\'.$sl_row['file_name'];
    $onlyFileName = array(1=>$sl_row['file_name']);
    $id = $sl_row['project_id'];
    $sheetsToUseComma = $sl_row['sheets_to_use'];
    $user_id_uploading = $sl_row['user_id'];
    $add_note = $sl_row['notes'];
    $version_num = $sl_row['list_version'];
    $hid_comps = $sl_row['hid_comps_on_verification'];
    $sheet_index_array = json_decode($sl_row['sheet_map'], true);
} else {
    require_once('../includes/class.DataQueueSubjectList.php');
    require_once('../includes/class.Snoopy.php');
    require_once('../includes/class.SubjectListChangeDetails.php');
    require_once('../includes/function.NoResponseCurlRequest.php');
    require_once('../JobJackets/JobJacketCreator.php');
    require_once('../includes/class.ToppsDailyScheduleRows.php');
    require_once('../includes/class.CardSubjectAutoTypes.php');
    require_once('../includes/class.CardSubjectRelicTypes.php');
    require_once('../includes/class.ProofSetPageAnnotationCategories.php');
    require_once('../Dashboard/class.CardPanelsNoZ.php');
    require_once('../api/dashCrons.php');
    require_once('../DataTools/syncCardPanelsAndImages.php');
    require_once('../ScheduledTasks/ERQEventHelpers/ERQFourAllUpdateCard.php');

    $excelFileName = $_REQUEST['excelFileName'];
    $onlyFileName = explode("/", $excelFileName);
    $excelFileProperties = $_REQUEST['excelFileProperties'];
    $id = $_REQUEST['id'];
    $sheetsToUseComma = $_REQUEST['sheetsToUseComma'];
    $idOfSubjectListRow = $_REQUEST['idOfSubjectListRow'];
    $user_id_uploading = $_REQUEST['userUploadingID'];
    $add_note = $_REQUEST['addNote'];
    $version_num = $_REQUEST['versionNumber'];
    $sheet_index_array = json_decode(urldecode($_REQUEST['sheet_index_array']), true);

    if(isset($_REQUEST['hid_comps_on_verification']))
        $hid_comps = $_REQUEST['hid_comps_on_verification'];
    else
        $hid_comps = '';

    @session_start();
}

UploadExcel::$userIdUploading = $user_id_uploading;

/*if ((int)UploadExcel::$userIdUploading === 24) {
    ini_set('display_startup_errors', 1);
    ini_set('display_errors', 1);
    error_reporting(-1);
}*/

//////////////////////////////////////////////////////////////

$subjectListRes = mysql_query("SELECT started_upload, completed_upload, completed_verification FROM subject_lists WHERE id={$idOfSubjectListRow}");
$subjectListRow = mysql_fetch_assoc($subjectListRes);

if (!$subjectListRow) {
    throw new Exception("Subject list not found.");
}

if (!$subjectListRow['started_upload']) {
    throw new Exception("Subject list upload has not started.");
}

if ($subjectListRow['completed_upload']) {
    throw new Exception("Subject list already completed upload.");
}

if (!$subjectListRow['completed_verification']) {
    throw new Exception("Subject list not verified.");
}

mysql_query("UPDATE projects SET sl_is_current=0 WHERE id={$id}");
$theExcelDoc = new GetExcelInfo($excelFileName);
$sheetsToUseArray = GetExcelInfo::getSheetsToUseArray($sheetsToUseComma);
$objPHPExcel = $theExcelDoc->GenerateExcelObj($sheetsToUseArray, true, $id);
unset($theExcelDoc);
$saveAlteredInfo = null;
$sheetsArrayCleared = GetExcelInfo::createArrayFromSheets($objPHPExcel);
$objPHPExcel->disconnectWorksheets();
unset($objPHPExcel);

$sheetsWithUserDefinedColumns = UploadExcel::getMappedColumnsDb($id);
UploadExcel::$lockedSubjects = UploadExcel::fetchLockedSubjectColumns($id);
UploadExcel::clearEmptyRows($sheetsArrayCleared, null, $id, $sheetsWithUserDefinedColumns);
UploadExcel::InsertToDB($sheetsArrayCleared, $sheetsWithUserDefinedColumns, $excelFileName);
$saveAlteredInfo = GetExcelInfo::checkIfUploadedBefore($id);

if($saveAlteredInfo) {
    $alteredInfoArr['CardSubjects'] = UploadExcel::$changedSubjectsArr;
    $alteredInfoArr['CardInactiveSubjects'] = UploadExcel::$changedInactiveSubjectsArr;
    $alteredInfoArr['PickupImages'] = UploadExcel::$changedPickupImagesArr;
    $alteredInfoArr['PickupImageErrors'] = UploadExcel::$pickupImageErrorArr;
    $alteredInfoArr['SubjectLockedErrors'] = UploadExcel::$subjectLockedErrorArr;
    $alteredInfoArr['generic_errors'] = UploadExcel::$generic_errors;

    $alteredInfoArr['non_image_pickups'] = (isset(UploadExcel::$pickup_changed_email['pickups'])) ? UploadExcel::$pickup_changed_email['pickups'] : array();
    $alteredInfoArr['legal'] = (isset(UploadExcel::$pickup_changed_email['legal'])) ? UploadExcel::$pickup_changed_email['legal'] : array();
    $alteredInfoArr['card_number'] = (isset(UploadExcel::$pickup_changed_email['card number'])) ? UploadExcel::$pickup_changed_email['card number'] : array();
    $alteredInfoArr['rex_vars'] = (isset(UploadExcel::$pickup_changed_email['vars'])) ? UploadExcel::$pickup_changed_email['vars'] : array();

    $alteredInfoJson = json_encode($alteredInfoArr);
} else {
    $alteredInfoJson = null;
}

$subsets_used = array_unique(UploadExcel::$subsets_in_this_subject_list);
$subsets_used = implode(",", $subsets_used);
$subsets_used = trim($subsets_used);

if(empty($subsets_used))
    $subsets_used = '';

$subjectListInfo = GetExcelInfo::getSubjectListInfo($id, $onlyFileName[1], true, $add_note, $alteredInfoJson,
                                                    $user_id_uploading, $idOfSubjectListRow, $subsets_used);

$subjectListInfo['uploadedVersion'] = $version_num;

$snoopy = new Snoopy();
$snoopy->read_timeout = 1;

$p_data['userUploadingID'] = $user_id_uploading;
$p_data['idOfSubjectListRow'] = $idOfSubjectListRow;
$p_data['addNote'] = $add_note;
$p_data['hid_comps_on_verification'] = $hid_comps;

$subjectListsTable = new SubjectLists();
$subject_list_object = $subjectListsTable->fetchById($idOfSubjectListRow);
if($subject_list_object) {
    $subject_list_object['hid_comps_on_verification'] = $hid_comps;
    $subject_list_object->save();
}

if(CLI) {
    $new_ver_ = $sl_row['list_version'] + 1;

    mysql_query("INSERT INTO subject_lists SET project_id={$sl_row['project_id']}, file_name='{$sl_row['file_name']}', updated=NOW(), inserted=NOW(),
                                               list_version={$new_ver_},
                                               sheets_to_use='{$sl_row['sheets_to_use']}', notes='{$sl_row['notes']}', import_log='{$sl_row['import_log']}',
                                               field_mapping='{$sl_row['field_mapping']}', user_id={$sl_row['user_id']}, subsets_used='{$subsets_used}',
                                               error_email_sent=0, started_verification=1, completed_verification=1, started_upload=1, completed_upload=1,
                                               sheet_map='{$sl_row['sheet_map']}'");
}

$snoopy->submit(URL_APPLICATION_BASE . 'Excel_V2/emailCron.php', $p_data);

if (count(UploadExcel::$detailed_change_tracker) > 0) {
    $SLChangeDetailsClass = new SubjectListChangeDetails();

    $sl_change_details = array (
        'subject_list_id' => $idOfSubjectListRow,
        'upload_details' => json_encode(UploadExcel::$detailed_change_tracker)
    );

    $SLChangeDetailsClass->insert($sl_change_details);
}

syncCardPanelsAndImagesForProject($id);

$time_end = microtime(true);
$time = $time_end - $time_start;

echo PHP_EOL . "<br/>\n Time (Total): {$time} <br/>\n" . PHP_EOL;
