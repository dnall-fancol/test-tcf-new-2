<?php
set_time_limit(0);
ini_set("memory_limit", "3G");
ini_set("max_execution_time", "0");

function createSLVerificationLogFile()
{
    $fileName = date('Y-m-d_H-i-s');
    $unq = uniqid("", true);
    return fopen(PATH_APPLICATION_BASE . "logs\\sl\\ver_{$fileName}_{$unq}.log", 'w');
}

function addToSLVerificationLogFile($fp, $msg)
{
    if ($fp) {
        $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
        fwrite($fp, $line);
    }
}

include('../includes/doctype.php');

/*if (isset($_REQUEST['auto_upload_sl_drop'])) {
    require_once("class.AutoUploadSLDrop.php");
    $auto_upload_sl_drop = AutoUploadSLDrop::get_object_from_json($_REQUEST['auto_upload_sl_drop']);
    $form_map_ = json_decode($_REQUEST['form_map_json'], true);
    $_REQUEST = array_merge($_REQUEST, $form_map_);
    $_POST = array_merge($_POST, $form_map_);
    $userIdUploading = $auto_upload_sl_drop->user_uploading['id'];
    //$auto_upload_sl_drop->debug_email_error($_REQUEST); exit();
} else {*/
    $auto_upload_sl_drop = null;
    require_once('../includes/header.php');
    require_once('../includes/menu.php');

    set_time_limit(0);
    ini_set("memory_limit", "3G");
    ini_set("max_execution_time", "0");

    $auto_upload_sl_drop = null;
    @session_start();
    $userIdUploading = $_SESSION['Login']['UserID'];

    /*if ($userIdUploading == 24) {
        ini_set('display_startup_errors', 1);
        ini_set('display_errors', 1);
        error_reporting(-1);
    }*/
//}

$logFp = null;

/*
    $logFp = createSLVerificationLogFile();
*/

addToSLVerificationLogFile($logFp, "Script start execution.");

require_once("includes/getExcelInfo.php");
require_once("includes/SLVerification.php");
require_once("includes/uploadDoc.php");
require_once("../includes/class.LicensingBlacklistSubjects.php");

addToSLVerificationLogFile($logFp, "Setup ready");

if (isset($_FILES["file"]["tmp_name"]) && !empty($_FILES["file"]["tmp_name"])) {

    if (file_exists("excel-files/" . $_FILES["file"]["name"])) {
        chmod("excel-files/" . $_FILES["file"]["name"], 0755);
        unlink("excel-files/" . $_FILES["file"]["name"]);
    }

    $fileInfo = str_replace(' ', '', $_FILES["file"]["name"]);
    move_uploaded_file($_FILES["file"]["tmp_name"], "excel-files/" . $fileInfo);
    chmod("excel-files/" . $fileInfo, 0755);
    $excelFileName = "excel-files/" . $fileInfo;
    $new_file_upload = true;
} else {
    $excelFileName = $_REQUEST['excelFileName'];
    $new_file_upload = false;
}
$sheetsToUseComma = $_REQUEST['sheetsToUseComma'];
$sheetsToUseCommaExp = explode(',', $sheetsToUseComma);
$sheet_column_map_assoc = array();
$sheet_to_use_index = array();
$sheet_i = 0;

foreach ($_REQUEST as $req_k => $req_v) {
    $replaced_req_k = str_replace('_', ' ', $req_k);
    if (in_array($replaced_req_k, $sheetsToUseCommaExp)) {
        $req_k_ = $replaced_req_k;
    } else {
        $req_k_ = $req_k;
    }

    if (in_array($req_k_, $sheetsToUseCommaExp)) {
        $sheet_column_map_assoc[$req_k_] = $req_v;
        $sheet_to_use_index[$sheet_i] = $req_v;
        unset($_REQUEST[$req_k]);
    }

    $sheet_i++;
}

addToSLVerificationLogFile($logFp, "Done sheet column map {$excelFileName}");

$_REQUEST = array_merge($sheet_column_map_assoc, $_REQUEST);

$excelFileProperties = $_REQUEST['excelFileProperties'];
$theExcelDoc = new GetExcelInfo($excelFileName);

addToSLVerificationLogFile($logFp, "Done excel file properties");

if (isset($_REQUEST['sheet_index_array']))
    $sheet_map_json = urldecode($_REQUEST['sheet_index_array']);
else
    $sheet_map_json = json_encode(array());

$sheet_map = json_decode($sheet_map_json, true);
$reencoded_sheet_map = urlencode($sheet_map_json);

addToSLVerificationLogFile($logFp, "Done decoding sheets");

unset($_REQUEST['sheetsToUseComma']);
$sheetsToUseArray = GetExcelInfo::getSheetsToUseArray($sheetsToUseComma);

addToSLVerificationLogFile($logFp, "Done getting sheets to use");

$project = SLVerification::checkProjectCode($excelFileName, true);

if (!$project) {
    throw new Exception("Project not found.");
}

$projectID = $project['id'];
$objPHPExcel = $theExcelDoc->GenerateExcelObj($sheetsToUseArray, true, $projectID);
addToSLVerificationLogFile($logFp, "Done generating excel object");
$user_defed_columns = $sheet_column_map_assoc;
$clearedRowsArray = array();
$sheetsArray = GetExcelInfo::createArrayFromSheets($objPHPExcel, 'toArraySLVerification', $projectID, $clearedRowsArray, $user_defed_columns, 1);
addToSLVerificationLogFile($logFp, "Done creating array from sheets");
$objPHPExcel->disconnectWorksheets();
addToSLVerificationLogFile($logFp, "Done disconnecting worksheets");
unset($theExcelDoc);
unset($objPHPExcel);

if (isset($_REQUEST['posted_arr'])) {
    $posted_orig = unserialize(base64_decode($_REQUEST['posted_arr']));
    $posted_new = $_REQUEST;
    $posted_new = array_merge($posted_orig, $posted_new);
    if ($new_file_upload) {
        $posted_new['excelFileName'] = $excelFileName;
    }
} else {
    $posted_new = $_REQUEST;
}

$posted_new_for_save = $posted_new;
$hid_comps_ = null;

if (isset($_REQUEST['hid_comps_on_verification'])) {
    $posted_refresh = true;
    $hid_comps_ = $_REQUEST['hid_comps_on_verification'];
    GetExcelInfo::slice_field_mapping($posted_new, $sheet_map, $hid_comps_);
} else {
    $posted_refresh = false;
}

addToSLVerificationLogFile($logFp, "Done slice field mapping");

$verify = new SLVerification($posted_new, $project);

addToSLVerificationLogFile($logFp, "Done SLVerification");

if ($posted_refresh) {
    $comps___ = mysql_real_escape_string($_REQUEST['comps__']);
    mysql_query("UPDATE projects SET sheetsToUse = CONCAT(sheetsToUse, '{$comps___}') WHERE id={$project->id}");
}

addToSLVerificationLogFile($logFp, "Done updating projects");

if (isset($_REQUEST['addNote']))
    $addNote = $_REQUEST['addNote'];
else
    $addNote = '';

$versionNumber = $_REQUEST['versionNumber'];
$onlyFileName = explode("/", $excelFileName);

$newCombinedForSave = $verify->mergeOldColumnMappingWithNew($posted_new_for_save);
$serializedArray = json_encode($newCombinedForSave);
$sheet_column_map_assoc_json = json_encode($sheet_column_map_assoc);

addToSLVerificationLogFile($logFp, "Done merging old column mapping with new");

$res = mysql_query("INSERT INTO
							subject_lists
						SET
							project_id='{$projectID}',
							file_name='{$onlyFileName[1]}',
							uploaded_file_name='{$_REQUEST['uploadedFileName']}',
							list_version='{$versionNumber}',
							notes='{$addNote}',
							user_id='{$userIdUploading}',
							started_verification='1',
							field_mapping='{$serializedArray}',
							sheet_map='{$sheet_map_json}',
                            sheet_column_map_assoc='{$sheet_column_map_assoc_json}',
							inserted=NOW()");

$idOfSubjectListRow = mysql_insert_id();

addToSLVerificationLogFile($logFp, "Done inserting into subject_lists");

$project->subject_list_field_mapping = $serializedArray;
$project->sheet_column_map_assoc = $sheet_column_map_assoc_json;
$project->save();

SLVerification::checkComponent($sheetsArray, $projectID);

addToSLVerificationLogFile($logFp, "Done checking components");

$verify->verifySL($sheetsArray, $user_defed_columns, $logFp);

addToSLVerificationLogFile($logFp, "Done verifying SL");

$verifyHasErrors = count($verify->errors) > 0;
?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <?php
            if ($verifyHasErrors) {
                $verify->components_with_errors = array_unique($verify->components_with_errors);
                ?>
                <div class="fail">
                    <ul>
                        <?php
                        foreach ($verify->errors as $keyErr => $ValErr) {
                            echo "<li class='makeLower'>$ValErr</li>";
                            if ($auto_upload_sl_drop)
                                $auto_upload_sl_drop->add_error($ValErr);
                        }

                        if ($auto_upload_sl_drop) {
                            $auto_upload_sl_drop->stop_upload_due_to_errors();
                        }
                        ?>
                    </ul>
                </div> <!-- End Errors -->
                <div id="ignore_sheet">
                    <?php
                    if (count($verify->components_with_errors) > 0) {
                        echo "The following components have errors and should be fixed: ";
                        $comps_ = '';
                        $comps__ = '';
                        foreach ($verify->components_with_errors as $comp_n) {
                            $comps_ .= "{$comp_n}, ";
                            $comps__ .= "/{$comp_n}";
                        }
                        $comps_ = substr($comps_, 0, -2);
                        echo $comps_;

                        $stuc_arr = explode(',', $sheetsToUseComma);
                        foreach ($stuc_arr as $key_s => $stuc) {
                            if (in_array($stuc, $verify->components_with_errors)) {
                                unset($stuc_arr[$key_s]);
                            }
                        }

                        //echo "<br/>You can choose to ignore these components now and the development team will be notified to ensure Subject List integrity. ";
                        ?>
                        <!--<form class="mapping" name="mappedItems" action="verification.php" method="post">
            <input type="hidden" name="comps__" value="<?php echo $comps__; ?>"/>
            <input type="hidden" name="posted_arr" value="<?php echo base64_encode(serialize($posted_new)); ?>"/>
            <input type="hidden" name="sheetsToUseComma" value="<?php echo implode(',', $stuc_arr); ?>"/>
            <input type="hidden" name="hid_comps_on_verification" value="<?php echo $comps_; ?>"/>

            <input type="hidden" name="excelFileProperties" value="<?php echo $_REQUEST['excelFileProperties']; ?>"/>
            <input type="hidden" name="excelFileName" value="<?php echo $excelFileName; ?>"/>
			<input type="hidden" name="versionNumber" value="<?php echo $_REQUEST['versionNumber']; ?>"/>
            <input type="hidden" name="addNote" value="<?php echo $_REQUEST['addNote']; ?>"/>
            <input type="hidden" name="sheet_index_array" value="<?php echo $reencoded_sheet_map; ?>"/>

            <input type="submit" id="submit_n_ignore" class="button2" value="Ignore Errors. Upload anyway." style="max-width: 250px; margin-top: 20px; margin-bottom: 10px;"/>
        </form>-->

                        <!--<br/>
                        <form action="" method="post" enctype="multipart/form-data">
                            You may <b>revise this SL</b> and upload the file again. <br/>Column headings and workbook
                            structure <u><b>must</b></u> remain the same. Otherwise, please <a href='index.php'>begin a
                                new upload</a>.<br/><br/>
                            <input type="file" name="file" id="file"/>
                            <?php
                            foreach ($sheet_column_map_assoc as $sheet_name__ => $sheet_column_map__) {
                                foreach ($sheet_column_map__ as $col_index__ => $col_nm__) {
                                    echo "<input type='hidden' name='{$sheet_name__}[{$col_index__}]' value='{$col_nm__}'/>";
                                }
                            }
                            ?>
                            <input type="hidden" name="posted_arr"
                                   value="<?php echo base64_encode(serialize($posted_new)); ?>"/>
                            <input type="hidden" name="excelFileProperties"
                                   value="<?php echo $_REQUEST['excelFileProperties']; ?>"/>
                            <input type="hidden" name="sheetsToUseComma" value="<?php echo $sheetsToUseComma; ?>"/>
                            <input type="hidden" name="versionNumber"
                                   value="<?php echo $_REQUEST['versionNumber']; ?>"/>
                            <input type="hidden" name="addNote" value="<?php echo $_REQUEST['addNote']; ?>"/>
                            <input type="hidden" name="sheet_index_array" value="<?php echo $reencoded_sheet_map; ?>"/>

                            <br/>
                            <input type="submit" value="Upload SL" name="submit2" class="button2"/>
                        </form>-->
                        <?php
                    }
                    ?>
                </div>
            <?php } ?>
            <?php
            if (!$verifyHasErrors) {
                mysql_query("UPDATE subject_lists SET completed_verification=1, sheets_to_use='{$sheetsToUseComma}' WHERE id={$idOfSubjectListRow}");

                addToSLVerificationLogFile($logFp, "Done updating subject_lists table");

                if ($auto_upload_sl_drop) {
                    $auto_sl_post_arr = array();
                    $auto_sl_post_arr['id'] = $projectID;
                    $auto_sl_post_arr['sheetsToUseComma'] = $sheetsToUseComma;
                    $auto_sl_post_arr['excelFileName'] = $excelFileName;
                    $auto_sl_post_arr['versionNumber'] = $versionNumber;
                    $auto_sl_post_arr['idOfSubjectListRow'] = $idOfSubjectListRow;
                    $auto_sl_post_arr['excelFileProperties'] = $excelFileProperties;
                    $auto_sl_post_arr['addNote'] = $addNote;
                    $auto_sl_post_arr['sheet_index_array'] = $reencoded_sheet_map;
                    if (isset($_REQUEST['hid_comps_on_verification'])) {
                        $auto_sl_post_arr['hid_comps_on_verification'] = $_REQUEST['hid_comps_on_verification'];
                    }
                    //$auto_upload_sl_drop->debug_email_error($auto_sl_post_arr); exit();
                    $auto_upload_sl_drop->start_confirm($auto_sl_post_arr);
                } else {
                    addToSLVerificationLogFile($logFp, "Done at no errors in document");
                    echo 'There are no errors in this document.';

                    echo "<div id=\"showErrors\" style=\"display: block; margin-left: 0px; margin-top: 15px;\">
                        <div class=\"warning\">Click the <b>Upload Spreadsheet</b> button to save the subject list contents to the card factory.</div>
                      </div>";

                    echo "<br />
                <form method='post' action='ConfirmUploading.php?id={$projectID}'/>
                <input name='sheetsToUseComma' type='hidden' value='{$sheetsToUseComma}'/>
                <input name='excelFileName' type='hidden' value='{$excelFileName}'/>
                <input name='versionNumber' type='hidden' value='{$versionNumber}'/>
                <input name='idOfSubjectListRow' type='hidden' value='{$idOfSubjectListRow}'/>
                <input name='excelFileProperties' type='hidden' value='{$excelFileProperties}'/>
                <input type='hidden' name='addNote' value='$addNote'/>
                <input type='hidden' name='sheet_index_array' value='{$reencoded_sheet_map}'/>";

                    if ($hid_comps_) {
                        echo "<input type='hidden' name='hid_comps_on_verification' value='{$hid_comps_}'/>";
                    }

                    echo "<input type='submit' style='max-width: 120px;' class='button2' value='Upload Spreadsheet'/>
                </form>";
                    addToSLVerificationLogFile($logFp, "Done outputting form");
                    addToSLVerificationLogFile($logFp, "Form properties:");
                    addToSLVerificationLogFile($logFp, $projectID);
                    addToSLVerificationLogFile($logFp, $sheetsToUseComma);
                    addToSLVerificationLogFile($logFp, $excelFileName);
                    addToSLVerificationLogFile($logFp, $versionNumber);
                    addToSLVerificationLogFile($logFp, $idOfSubjectListRow);
                    addToSLVerificationLogFile($logFp, $excelFileProperties);
                    addToSLVerificationLogFile($logFp, $addNote);
                    addToSLVerificationLogFile($logFp, $reencoded_sheet_map);
                    addToSLVerificationLogFile($logFp, $hid_comps_);
                }
            }
            ?>
        </div>
    </div>
    <!--<script type="text/javascript">
        $(document).ready(function () {
            $('#submit_n_ignore').click(function () {
                $(this).hide();
            });
        });
    </script>-->
    </div>
    </body>
    </html>
<?php addToSLVerificationLogFile($logFp, "Script complete execution."); ?>