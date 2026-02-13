<?php

require_once('../includes/doctype.php');

/*if (isset($_REQUEST['auto_upload_sl_drop'])) {
    require_once("class.AutoUploadSLDrop.php");
    $auto_upload_sl_drop = AutoUploadSLDrop::get_object_from_json($_REQUEST['auto_upload_sl_drop']);
    $userUploadingID = $auto_upload_sl_drop->user_uploading['id'];
    //$auto_upload_sl_drop->debug_email_error($_REQUEST);
} else {*/
    $auto_upload_sl_drop = null;
    require_once('../includes/header.php');
    require_once('../includes/menu.php');
    @session_start();
    $userUploadingID = $_SESSION['Login']['UserID'];
/*}*/

$id = $_REQUEST['id'];
$excelFileName = $_REQUEST['excelFileName'];
$excelFileProperties = $_REQUEST['excelFileProperties'];
$versionNumber = $_REQUEST['versionNumber'];
$addNote = $_REQUEST['addNote'];
$sheetsToUseComma = $_REQUEST['sheetsToUseComma'];
$idOfSubjectListRow = $_REQUEST['idOfSubjectListRow'];

if (empty($idOfSubjectListRow)) {
    throw new Exception("No subject list ID specified.");
}

$subjectListRes = mysql_query("SELECT started_upload, completed_upload, completed_verification FROM subject_lists WHERE id={$idOfSubjectListRow}");
$subjectListRow = mysql_fetch_assoc($subjectListRes);

if (!$subjectListRow) {
    throw new Exception("Subject list not found.");
}

if ($subjectListRow['started_upload'] || $subjectListRow['completed_upload']) {
    throw new Exception("Subject list already started or completed upload.");
}

if (!$subjectListRow['completed_verification']) {
    throw new Exception("Subject list not verified.");
}

mysql_query("UPDATE subject_lists SET started_upload='1' WHERE id='{$idOfSubjectListRow}'");

$sheet_index_array = $_REQUEST['sheet_index_array'];

$p_data = array();
$p_data['id'] = $id;
$p_data['excelFileName'] = $excelFileName;
$p_data['excelFileProperties'] = $excelFileProperties;
$p_data['addNote'] = $addNote;
$p_data['sheetsToUseComma'] = $sheetsToUseComma;
$p_data['userUploadingID'] = $userUploadingID;
$p_data['idOfSubjectListRow'] = $idOfSubjectListRow;
$p_data['versionNumber'] = $versionNumber;
$p_data['sheet_index_array'] = $sheet_index_array;

if (isset($_REQUEST['hid_comps_on_verification'])) {
    $p_data['hid_comps_on_verification'] = $_REQUEST['hid_comps_on_verification'];
}

/*if (strpos($excelFileName, '99ZZZZ') !== false) {
    $url = str_replace('http', 'https', URL_APPLICATION_BASE) . 'Excel_V2/uploadDoc.php';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $p_data);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $response = curl_exec($ch);

    if ($response === false) {
        $curlErr = curl_error($ch);
        error_log($curlErr);
        echo "Error sending SL upload request. {$url} {$curlErr}";
    }

    curl_close($ch);
    //echo $response;
} else {*/
    require_once('../includes/class.Snoopy.php');
    $snoopy = new Snoopy();
    $snoopy->read_timeout = 1;
    $snoopyRes = $snoopy->submit(URL_APPLICATION_BASE . 'Excel_V2/uploadDoc.php', $p_data);

    if ($snoopyRes === false) {
        error_log("Error sending SL to uploader. {$excelFileName} {$snoopy->error}");
    }
//}
?>
    <div id="content">
        <div id="main_content" class="fullwidth">

            <h4>The subject list is currently being processed.</h4>
            <p>You can navigate away from this page at any time. <br/>
                Depending on the size of the subject list, please allow between 1 and 10 minutes for changes to be
                reflected in the Card Factory.</p>

        </div>
    </div>
<?php require_once('../includes/footer.php'); ?>