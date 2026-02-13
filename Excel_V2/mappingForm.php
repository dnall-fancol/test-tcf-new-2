<?php
function createSLMapLogFile()
{
    $fileName = date('Y-m-d_H-i-s');
    $unq = uniqid("", true);
    return fopen(PATH_APPLICATION_BASE . "logs\\sl\\map_{$fileName}_{$unq}.log", 'w');
}

function addToSLMapLogFile($fp, $msg)
{
    if ($fp) {
        $line = "[" . date("Y-m-d H:i:s") . "] {$msg}\n";
        fwrite($fp, $line);
    }
}

$logFp = null;
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
        <title>Topps Card Factory</title>
        <link href="../css/styles.css" rel="stylesheet" type="text/css"/>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <style type="text/css">
            select {
                clear: left;
            }

            .hide-map-col {
                display: none;
            }

            h6 {
                text-transform: none !important;
            }
        </style>
    </head>
    <body>
    <div id="contatiner">
        <?php
        /*if (isset($_REQUEST['auto_upload_sl_drop'])) {
            require_once("class.AutoUploadSLDrop.php");
            $auto_upload_sl_drop = AutoUploadSLDrop::get_object_from_json($_REQUEST['auto_upload_sl_drop']);
            //$auto_upload_sl_drop->debug_email_error($_REQUEST);
            $userIdUploading = null;
        } else {*/
            $auto_upload_sl_drop = null;
            require_once('../includes/header.php');
            require_once('../includes/menu.php');
            $userIdUploading = (int)$_SESSION['Login']['UserID'];
        /*}*/

        set_time_limit(0);
        ini_set("memory_limit", "3G");
        ini_set("max_execution_time", "0");

        /*
        $logFp = createSLMapLogFile();
        */

        addToSLMapLogFile($logFp, "Script start execution.");

        require_once("includes/getExcelInfo.php");
        require_once("includes/SLVerification.php");

        $excelFileName = $_REQUEST['excelFileName'];
        $excelFileProperties = $_REQUEST['excelFileProperties'];

        addToSLMapLogFile($logFp, "Excel file name: {$excelFileName}");

        $projectsTab1 = new Projects();
        $project = SLVerification::checkProjectCode($excelFileName, true);

        if (!$project) {
            die("Project code not found " . basename($excelFileName) . ".");
        }

        addToSLMapLogFile($logFp, "Finished fetching project.");

        if (isset($_POST['sheetsToUse'])) {
            if (is_array($_POST['sheetsToUse'])) {
                $sheetsToUseString = implode("/", $_POST['sheetsToUse']);
            } else {
                $sheetsToUseString = $_POST['sheetsToUse'];
                $_POST['sheetsToUse'] = explode("/", $_POST['sheetsToUse']);
            }

            $project->sheetsToUse = $sheetsToUseString;
        } else {
            $project->sheetsToUse = '';
            $_POST['sheetsToUse'] = null;
        }

        $project->save();

        addToSLMapLogFile($logFp, "Finished updating project.");

        $sheetsToUseArray = GetExcelInfo::getSheetsToUseArray($_POST['sheetsToUseComma'], $_POST['sheetsToUse']);

        addToSLMapLogFile($logFp, "Finished getting sheets to use.");

        $insertData = null;
        $where = null;

        $theExcelDoc = new GenerateHTML($excelFileName);

        addToSLMapLogFile($logFp, "Finished creating new GenerateHTML.");

        $objPHPExcel = $theExcelDoc->GenerateExcelObj($sheetsToUseArray, true, $project->id, false, $logFp);

        addToSLMapLogFile($logFp, "Finished generating excel.");

        $sheetsArray = $theExcelDoc->createSheetsColumnArray($objPHPExcel, $type = 'index', null, $project->id);
        $sheet_map_json = json_encode(GetExcelInfo::$sheet_index_arr);
        //echo "<pre>"; print_r($sheet_map_json); exit();
        $objPHPExcel->disconnectWorksheets();
        unset($objPHPExcel);

        addToSLMapLogFile($logFp, "Finished creating sheets.");

        $componentsCheck = SLVerification::checkComponent($sheetsArray, $project->id);

        if (is_array($componentsCheck)) {
            $theExcelDoc->errorHandler($componentsCheck);
        }

        addToSLMapLogFile($logFp, "Finished checking error handler.");

        $to_use_map_key = 'sheetKey';
        $mappedDBArray = $theExcelDoc->getMappedDBArray($project, $to_use_map_key);

        if ($auto_upload_sl_drop)
            $sheets_return_type = 'array';
        else
            $sheets_return_type = 'html';

        $html = $theExcelDoc->generateSheetForms($sheetsArray, null, $mappedDBArray, $project->id, $to_use_map_key, $sheets_return_type);

        $excelFileName = "{$theExcelDoc->excelFile}";

        unset($sheetsArray);

        addToSLMapLogFile($logFp, "Finished generating sheet forms.");
        ?>
        <div id="content">
            <div id="main_content" class="fullwidth">
                <?php if (count($theExcelDoc->errors) != 0) { ?>
                    <div class="fail">
                        <ul>
                            <?php
                            foreach ($theExcelDoc->errors as $keyErr => $ValErr) {
                                echo "<li>{$ValErr}</li>";
                                if ($auto_upload_sl_drop)
                                    $auto_upload_sl_drop->add_error($ValErr);
                            }
                            if ($auto_upload_sl_drop) {
                                $auto_upload_sl_drop->stop_upload_due_to_errors();
                            }
                            ?>
                        </ul>
                    </div>
                <?php } ?>
                <?php
                if (count($theExcelDoc->errors) == 0) {
                    $sheets_to_use_comma_imploded = implode(',', $sheetsToUseArray);

                    if (isset($_REQUEST['addNote']) && !empty($_REQUEST['addNote'])) {
                        $note_ = trim($_REQUEST['addNote']);
                    } else {
                        $note_ = "";
                    }

                    if ($auto_upload_sl_drop) {
                        $auto_sl_post_arr = array();
                        $auto_sl_post_arr['excelFileProperties'] = $excelFileProperties;
                        $auto_sl_post_arr['sheetsToUseComma'] = $sheets_to_use_comma_imploded;
                        $auto_sl_post_arr['excelFileName'] = $excelFileName;
                        $auto_sl_post_arr['versionNumber'] = $_REQUEST['versionNumber'];
                        $auto_sl_post_arr['sheet_index_array'] = $sheet_map_json;
                        $auto_sl_post_arr['addNote'] = $note_;
                        $auto_sl_post_arr['form_map_json'] = json_encode($html);
                        $auto_upload_sl_drop->start_verification($auto_sl_post_arr);
                    } else {

                        ?>
                        <form class="mapping" name="mappedItems" action="verification.php" method="post">
                            <?php echo $html; ?>
                            <br/><br/>
                            <input type="hidden" name="excelFileProperties"
                                   value="<?php echo $excelFileProperties; ?>"/>
                            <input type="hidden" name="sheetsToUseComma"
                                   value="<?php echo $sheets_to_use_comma_imploded; ?>"/>
                            <input type="hidden" name="excelFileName" value="<?php echo $excelFileName; ?>"/>
                            <input type="hidden" name="uploadedFileName" value="<?php echo $_REQUEST['uploadedFileName']; ?>"/>
                            <input type="hidden" name="versionNumber"
                                   value="<?php echo $_REQUEST['versionNumber']; ?>"/>
                            <input type="hidden" name="sheet_index_array"
                                   value="<?php echo urlencode($sheet_map_json); ?>"/>
                            <input type="hidden" name="addNote" value="<?php echo urlencode($note_); ?>"/>

                            <input type="submit" class="button2" value="Check SL for Errors"
                                   style="max-width: 130px; width: 130px; margin-top: 20px; margin-bottom: 10px;"/>
                        </form>
                        <div id="showErrors" style="display: block; margin-left: 90px;">
                            <div class="warning">Please note that this is the verification process. To update the card
                                factory you should click the <b>Upload</b> button on the next page.
                            </div>
                        </div>
                        <script type="text/javascript">
                            var oldValue = '';

                            $(document).ready(function () {
                                var num_rex_var_to_show = <?php echo $project->num_rex_vars; ?>;
                                for (var i = num_rex_var_to_show + 1; i < 26; i++) {
                                    $('.colsel_RexVar' + i).hide();
                                }

                                var num_quantity_parallels_to_show = <?php echo $project->num_quantity_parallels; ?>;
                                for (var i = num_quantity_parallels_to_show + 1; i <= 60; i++) {
                                    $('.colsel_Parallel_' + i).hide();
                                }
                            });

                            $("select").focus(function () {
                                oldValue = $(this).val();
                            });

                            $("select").change(function () {
                                var selectedValue = $(this).val();
                                var divIDOfChange = $(this).parent().parent().attr("id");

                                if (selectedValue != '') {
                                    $("#" + divIDOfChange + " option[value='" + selectedValue + "']").remove();
                                    $(this).append("<option value='" + selectedValue + "' selected>" + selectedValue + "</option>");
                                }

                                if (oldValue != '') {
                                    $("#" + divIDOfChange).find('select').append("<option value='" + oldValue + "'>" + oldValue + "</option>")
                                }
                            });
                        </script>
                    <?php }
                } ?>
            </div>
        </div>
    </div>
    </body>
    </html>
<?php addToSLMapLogFile($logFp, "Completed script."); ?>