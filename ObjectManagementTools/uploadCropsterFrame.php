<?php

require_once('../login/loginChecker.php');

require_once('../includes/class.Cumulus_Queue_Actions.php');;
require_once('../includes/class.Users.php');
require_once('../includes/class.SubsetPanels.php');
require_once('../includes/class.ImagePlates.php');
require_once('../includes/class.SubsetImagePlates.php');
require_once('../includes/class.DashCronAPI.php');

if (isset($_REQUEST['panelID']))
    $panelId = $_REQUEST['panelID'];
else
    throw new Exception('Missing parameter: panelid');

if (isset($_REQUEST['projectId']))
    $projectId = $_REQUEST['projectId'];
else
    throw new Exception('Missing parameter: projectId');

$imagePlatesClass = new ImagePlates();
$subsetImagePlatesClass = new SubsetImagePlates();
$subsetPanelsClass = new SubsetPanels();
$existing_plates = array('F' => array(), 'B' => array());

if (isset($_POST['save'])) {
    $aName = explode(".", strtolower($_FILES["file"]["name"]));
    if ($aName[1] == 'psd') {
        if ($_FILES["file"]["error"] > 0) {
            $error = "Return Code: " . $_FILES["file"]["error"] . "<br />";
        } else {
            $projInfoRes = mysql_query("SELECT * FROM projects WHERE id='$projectId'");
            $projObj = mysql_fetch_object($projInfoRes);
            if (is_object($projObj)) {
                $projectFramesFolder = $projObj->code;
                $pathToProjFolder = "../CropsterFrames/{$projectFramesFolder}/";
                if (!file_exists($pathToProjFolder)) {//echo "The directory $pathToProjFolder exists";
                    mkdir("$pathToProjFolder", 0777);
                }
                if (file_exists($pathToProjFolder . $_FILES["file"]["name"])) {
                    chmod($pathToProjFolder . $_FILES["file"]["name"], 0755);
                    unlink($pathToProjFolder . $_FILES["file"]["name"]);// delete file from the project folder since it will be replaced
                }
                // move file from tmp folder to cropster temp
                if (move_uploaded_file($_FILES["file"]["tmp_name"], "../CropsterFrames/IncomingFrames/" . $_FILES["file"]["name"])) {

                    $users = new Users();
                    $userRow = $users->fetchById($_SESSION["Login"]["UserID"]);
                    $imageType = $_POST['imageType'];
                    $lastMessage = "projectName=" . $projectFramesFolder;
                    $lastMessage .= "&tableFieldField=" . $_POST['imageType'];
                    $lastMessage .= "&email=" . $userRow->email;
                    $lastMessage .= "&panelID=" . $panelId;

                    $mySql = array(
                        'catalog_name' => 'Topps_Production',
                        'image_name' => $_FILES["file"]["name"],
                        'image_ext' => 'psd',
                        'action' => 'cropster_frame',
                        'last_message' => $lastMessage,
                        'image_record_id' => ''// cumulus record id
                    );
                    $cumulusQueueTable = new Cumulus_Queue_Actions();
                    $cumulusQueueTable->insert($mySql);
                    $closeWindow = "$(document).ready(function() {window.close();});";
                    $si_plates_insert_result = $subsetImagePlatesClass->insertIntoDatabase($_POST);
                    $subsetPanel = $subsetPanelsClass->fetchById($panelId);

                    if ($subsetPanel) {
                        DashCronAPI::create_refresh_queue_entry_by_subset($subsetPanel->subset_id, true, 155);
                    }
                } else {
                    $error = "File Was not uplaoded please try again";
                }
            } else {
                $error = "Error locating project information.";
            }
        }
    } else {
        $error = "Invalid File (Not A PSD)";
    }
}

$subsetImagePlates = $subsetImagePlatesClass->fetchBySubsetPanelId($panelId);
foreach ($subsetImagePlates as $subsetImagePlate) {
    array_push($existing_plates[$subsetImagePlate->subset_panel_side], $subsetImagePlate->image_plate_id);
}

$resSubset = mysql_query("
    SELECT su.*
    FROM subset_panels sp
    INNER JOIN subsets su ON sp.subset_id = su.id
    WHERE sp.id = {$panelId}");

$subsetInfo = mysql_fetch_assoc($resSubset);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
        "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Update Card Variables</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <link rel='stylesheet' href='../css/styles.css' type='text/css' media='all'/>
    <link rel='stylesheet' href='../css/login.css' type='text/css' media='all'/>
    <link rel='stylesheet' href='../css/form.css' type='text/css' media='all'/>
</head>
<body>
<div id="contatiner" style="width: 550px;">
    <div id="header">
        <div id="logo">
            <img src="../images/logo.png" title="Topps Card Factory" width="450" height="75"/>
        </div>
    </div>
    <div id="content" style="width: 550px;">
        <div id="main_content" class="fullwidth">
            <h5 style="margin-bottom: 0px;">Upload A Cropster Frame</h5>
            <a style="position: absolute; top: 25px; right: 25px;" target="_blank"
               href="../ObjectManagementTools/pickupFrames.php">Pickup Frames</a>
            <?php
            if ($subsetInfo) {
                echo "<span style='margin-top: 2px; margin-bottom: 10px; font-size: 13px; display: block;'><b>Subset:</b> {$subsetInfo['name']}</span>";
            }
            ?>
            <form id="form1" name="form1" method="post" action="" enctype="multipart/form-data">
                <input type="hidden" name="panelId" value="<?php echo htmlentities($panelId); ?>"/>
                <input type="hidden" name="projectId" value="<?php echo htmlentities($projectId); ?>"/>
                <input type="hidden" name="userId" value="<?php echo $_SESSION["Login"]["UserID"]; ?>">
                <div>
                    <?php if (isset($error)) {
                        echo "<p style='color: red'>{$error}</p>";
                    } ?>
                    <label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Cropster
                        Frame Type</label>
                    <select name="imageType" id="imageTypeSel">
                        <option value="default_frame_front_vertical">Default Frame Front</option>
                        <option value="default_frame_front_horizontal">Alt Frame Front</option>
                        <option value="default_frame_back_vertical">Default Frame Back</option>
                        <option value="default_frame_back_horizontal">Alt Frame Back</option>
                    </select>
                    <label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Image
                        Upload</label>
                    <input type="file" name="file" id="file"/>
                </div>
                <div>
                    <label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Set
                        Required Image Plates</label>
                    <div style='display: inline; float: left;'>
                        <label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Front</label>
                        <table style='width: auto;'>
                            <?php
                            $imagePlates = $imagePlatesClass->fetchAllImagePlates();
                            $i = 1;
                            foreach ($imagePlates as $imagePlate) {
                                echo "<tr><td><input type=\"checkbox\" name=\"plate_front_" . $i . "\" value=\"" . $imagePlate->id . "\" ";
                                if (in_array($imagePlate->id, $existing_plates['F'])) {
                                    echo "checked";
                                }
                                echo "> " . htmlentities($imagePlate->action_label) . "</td></tr>";
                                $i++;
                            }
                            ?>
                        </table>
                    </div>
                    <div style='display: inline; float: left; margin-left: 35px;'>
                        <label style="padding-top: 2px; padding-bottom: 4px; margin-bottom: 0; text-transform: capitalize;">Back</label>
                        <table style='width: auto;'>
                            <?php
                            $i = 1;
                            foreach ($imagePlates as $imagePlate) {
                                echo "<tr><td><input type=\"checkbox\" name=\"plate_back_" . $i . "\" value=\"" . $imagePlate->id . "\" ";
                                if (in_array($imagePlate->id, $existing_plates['B'])) {
                                    echo "checked";
                                }
                                echo "> " . htmlentities($imagePlate->action_label) . "</td></tr>";
                                $i++;
                            }
                            ?>
                        </table>
                    </div>

                    <input type="hidden" name="rows" value="<?php echo($i - 1); ?>">
                </div>
                <p>
                    <input type="submit" name="save" id="upload_button" class="button2" value="Upload"/>
                </p>
                <br/>
                <div id="status_box"></div>
            </form>
        </div>
    </div>
</div>
<div id="footer" style="width: 550px;"></div>
<script type="text/javascript">

    $(document).ready(function () {

        $("form").submit(function () {
            var file_name = $('#file').val();
            var imageType = $("#imageTypeSel").val();

            if (file_name != "") {
                if (file_name.indexOf(' ') >= 0) {
                    alert("Invalid FILE NAME\nPlease do not use spaces.");
                    return false;
                }
                var fileExt = file_name.substring(file_name.lastIndexOf(".") + 1);
                if (fileExt.toLowerCase() == "psd") {
                    $.ajax({
                        type: "POST",
                        async: false,
                        url: "uploadCropsterFrameCheck.php",
                        data: "file_name=" + file_name + "&projectId=<?php echo $projectId; ?>&imageType=" + imageType + "&panelId=<?php echo $panelId; ?>",
                        dataType: "text",
                        success: function (msg) {
                            if (msg == 'Exists') {
                                canSubmit = false;
                            } else {
                                canSubmit = true;
                            }
                        }
                    });
                    if (canSubmit == true) {
                        return true;
                    } else {// message exists so we must ask to replace
                        var doSubmit = confirm("Frame exists for this panel. Replace it?")
                        if (doSubmit) {
                            return true;
                        } else {
                            $("#status_box").append("File not uploaded");
                            return false;
                        }
                    }
                    return true;
                } else {
                    alert("Invalid File Format Selected\nPlease upload a PSD.");
                    return false;
                }
            }
            alert("Please select a file.");
            return false;
        });
    });

    <?php if (isset($closeWindow) && !empty($closeWindow)) echo $closeWindow; ?>
</script>
</body>
</html>