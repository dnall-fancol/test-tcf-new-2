<?php
set_time_limit(3500);
ini_set("memory_limit", "250M");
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
            .sheet_chk {
                display: none;
            }

            input[readonly] {
                background-color: #eee;
                border: none;
            }

            .clearfix:after {
                content: ".";
                visibility: hidden;
                display: block;
                height: 0;
                clear: both;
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
} else {*/
    $auto_upload_sl_drop = null;
    require_once('../includes/header.php');
    require_once('../includes/menu.php');
/*}*/

require_once("includes/getExcelInfo.php");
require_once("includes/SLVerification.php");
if (isset($_REQUEST['from']) && $_REQUEST['from'] == 'repo') {
    $excelFileName = "excel-files/" . urldecode($_REQUEST['excelFileName']);
    $excelFileProperties = $_REQUEST['excelFileProperties'];
} else {
    $excelFileName = "excel-files/{$_REQUEST['excelFileName']}";
    $excelFileProperties = base64_encode(serialize('asdf'));
}

$theExcelDoc = new GenerateHTML($excelFileName);
$projectCode = SLVerification::checkProjectCode($theExcelDoc->excelFile);

$sheetNamesArray = $theExcelDoc->GenerateExcelObj(null, true, $projectCode, true);

if (is_array($projectCode)) {
    $theExcelDoc->errorHandler($projectCode);
    $cannotFindProject = true;
} else {
    $projectID = $projectCode;

    $subjectListInfo = $theExcelDoc->getSubjectListInfo($projectID, $_REQUEST['excelFileName']);
    $cannotFindProject = false;
}
?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <?php
            if (isset($subjectListInfo['previousVersion']) && $subjectListInfo['previousVersion'] != 0) {
                $versionNumber = $subjectListInfo['previousVersion'] + 1;
            } else {
                $versionNumber = 1;
            }

            if (!$cannotFindProject) {
                $sheetsToUseComma = '';
                $sheetsNotToUseComma = '';
                $comps_in_proj = GetExcelInfo::get_comps_in_project($projectID);
                if ($auto_upload_sl_drop) {
                    $auto_sl_post_arr = array();
                    $auto_sl_post_arr['addNote'] = '';
                    $auto_sl_post_arr['versionNumber'] = $versionNumber;
                    $auto_sl_post_arr['excelFileProperties'] = $excelFileProperties;
                    $auto_sl_post_arr['excelFileName'] = $excelFileName;

                    foreach ($sheetNamesArray as $sheetNameArrVal) {
                        $component_in_project = (in_array($sheetNameArrVal, $comps_in_proj));

                        if (!empty($sheetNameArrVal)) {
                            $sheetsToUseComma = $sheetsToUseComma . $sheetNameArrVal . ',';
                            if (!$component_in_project)
                                $sheetsNotToUseComma = $sheetsNotToUseComma . $sheetNameArrVal . '/';
                        }
                    }

                    if (!empty($sheetsNotToUseComma)) $sheetsNotToUseComma = substr($sheetsNotToUseComma, 0, -1);
                    $auto_sl_post_arr['sheetsToUse'] = $sheetsNotToUseComma;
                    $auto_sl_post_arr['sheetsToUseComma'] = $sheetsToUseComma;
                    //$auto_upload_sl_drop->debug_email_error($auto_sl_post_arr);
                    $auto_upload_sl_drop->start_mapping($auto_sl_post_arr);
                } else {

                    ?>
                    <form name="mappedItems" action="mappingForm.php" method="post" id="selectorForm">

                        <div style="float: left;">
                            <h4>Sheets in this Subject List</h4>
                            <?php
                            foreach ($sheetNamesArray as $sheetNameArrVal) {
                                if (in_array($sheetNameArrVal, $comps_in_proj)) {
                                    $component_in_project = true;
                                } else {
                                    $component_in_project = false;
                                }
                                ?>
                                <input name="sheetsToUse[]" <?php if (!$component_in_project) {
                                    echo 'checked';
                                    echo " class='not_in_proj sheet_chk' ";
                                } else {
                                    echo " class='sheet_chk' ";
                                } ?> <?php if ($component_in_project) echo 'disabled'; ?> type="checkbox"
                                       value="<?php echo $sheetNameArrVal; ?>"/>
                                <?php echo $sheetNameArrVal;
                                if (!$component_in_project) {
                                    echo " <span style='font-size: 10px; color: #2D9AD3;'>Ignored. Does not exist in TCF.</span>";
                                } ?><br/>
                                <?php if (!empty($sheetNameArrVal)) $sheetsToUseComma = $sheetsToUseComma . $sheetNameArrVal . ','; ?>

                            <?php } ?>
                        </div>

                        <div style="float: left; max-width: 220px; margin-left: 40px; margin-top: 8px;">
                            <label class="componentSelectorTinyLabels">
                                Previous Notes</label> <?php echo isset($subjectListInfo['notes']) ? urldecode($subjectListInfo['notes']) : 'No notes available.'; ?>
                            <br/>
                            <label class="componentSelectorTinyLabels" for="addNote">Add a Note</label>
                            <textarea id="addNote" name="addNote" style="width: 135px; height: 50px;"></textarea>
                        </div>

                        <div style="float: left; max-width: 220px; margin-left: 60px;  margin-top: 8px;">
                            <label class="componentSelectorTinyLabels">Previous SL Name</label> <?php echo isset($subjectListInfo['previousFilename']) ? $subjectListInfo['previousFilename'] : 'No list information available.'; ?>
                            <br/>
                            <label class="componentSelectorTinyLabels">Previous SL
                                Version</label> <?php echo (isset($subjectListInfo['previousVersion']) && $subjectListInfo['previousVersion'] != 0) ? $subjectListInfo['previousVersion'] : 'No version information recorded.'; ?>
                            <br/>
                            <label class="componentSelectorTinyLabels">
                                Your List Name</label> <?php echo isset($subjectListInfo['uploadedFilename']) ? $subjectListInfo['uploadedFilename'] : 'Error - Project name cannot be found.'; ?>
                            <br/>
                            <label class="componentSelectorTinyLabels">
                                Version #</label> <input id="versionNumber" type="type" style="width: 20px;"
                                                         name="versionNumber" readonly
                                                         value="<?php echo $versionNumber; ?>"/>
                            <br/>
                        </div>

                        <input type="hidden" name="sheetsToUseComma" value="<?php echo $sheetsToUseComma; ?>"/>
                        <input type="hidden" name="excelFileProperties" value="<?php echo $excelFileProperties; ?>"/>
                        <input type="hidden" name="excelFileName" value="<?php echo $excelFileName; ?>"/>
                        <input type="hidden" name="uploadedFileName" value="<?php echo $_REQUEST['uploadedFileName']; ?>"/>

                        <div class="clearfix"></div>

                        <input type="submit" style="margin-top: 15px;" class="button2" value="Submit"
                               id="submitButton"/>

                    </form>

                    <div id="showErrors" style="display: block; margin-left: 90px;">

                    </div>

                <?php }
            } else { ?>
                <p>No project with that name can be found. Please rename the file and <a href="index.php">upload it
                        again.</a></p>
                <?php
                if ($auto_upload_sl_drop) {
                    $auto_upload_sl_drop->add_error("Project code not found in TCF. Please place the project code at the beginning on the subject list file name.");
                    $auto_upload_sl_drop->stop_upload_due_to_errors();
                }
            } ?>
        </div>
    </div>
    <script type="text/javascript">
        var shown_errors = [];
        $('#selectorForm').submit(function () {
            $("#showErrors").empty();
            var errors = 0;
            if ($("#versionNumber").val() == 0 || $("#versionNumber").val() == '') {
                alert("Please add a version number before uploading.");
                return false;
            }
            if ($("#versionNumber").val() < <?php echo "{$subjectListInfo['previousVersion']}"; ?> && $.inArray('oldversion', shown_errors) == -1) {
                $("#showErrors").append("<div class=\"warning\">You are uploading an old version of this subject list.</div>");
                shown_errors.push("oldversion");
                errors++;
            }
            if ($("#versionNumber").val() == <?php echo "{$subjectListInfo['previousVersion']}"; ?> && $.inArray('alreadyuploaded', shown_errors) == -1) {
                $("#showErrors").append("<div class=\"warning\">This version of the subject list has already been uploaded.</div>");
                shown_errors.push("alreadyuploaded");
                errors++;
            }
            if ($("#versionNumber").val() > <?php echo "{$subjectListInfo['previousVersion']}"; ?> +1 && $.inArray('skippedversion', shown_errors) == -1) {
                $("#showErrors").append("<div class=\"warning\">You have skipped a version of the subject list. Last version uploaded was: <?php echo $subjectListInfo['previousVersion']; ?>.</div>");
                shown_errors.push("skippedversion");
                errors++;
            }
            if (errors > 0) {
                $("#showErrors").append("<div class=\"submitAgain\">You can ignore this error by pressing submit again.</div>");
                return false;
            }
            $("#submitButton").fadeOut();
            return true;
        });

        function check_ignored_sheets_at_end() {
            var sheets = $('.sheet_chk');
            /*if(sheets.length == 0) {
                $('#submitButton').replaceWith('<div style="margin-top: 15px;"><b style="color: red;">ERROR: </b> This Subject List has no components.</div>');
            }*/
            var ignored_sheet_names = [];
            var previous_sheet_is_ignored = false;
            var error = false;
            var last_non_ignored_sheet = '';

            sheets.each(function () {
                var that = $(this);
                var is_ignored = that.is(':checked');
                var current_sheet_name = that.val();

                if (is_ignored) {
                    ignored_sheet_names.push(current_sheet_name);
                } else {
                    last_non_ignored_sheet = current_sheet_name;
                    if (previous_sheet_is_ignored == true)
                        error = true;
                }

                if (is_ignored)
                    previous_sheet_is_ignored = true;
            });

            if (error) {
                $('#submitButton').replaceWith('<div style="margin-top: 15px;"><b style="color: red;">ERROR: </b> Ignored sheets must come at the end of the Subject List.<br/> Please place the following sheets after <u>' + last_non_ignored_sheet + '</u>: ' + ignored_sheet_names.join(', ') + '</div>');
            }
        }

        $(document).ready(function () {
            $('.not_in_proj').change(function () {
                $(this).attr('checked', true);
            });

            //check_ignored_sheets_at_end();
        });
    </script>

<?php require_once('../includes/footer.php'); ?>