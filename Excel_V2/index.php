<?php

if (isset($_FILES["file"]["tmp_name"]) && !empty($_FILES["file"]["tmp_name"])) {
    require_once('../login/loginChecker.php');
    require_once("includes/SLVerification.php");
    require_once("includes/generateSLSaveFileName.php");

    $uploadFileName = str_replace(' ', '', $_FILES["file"]["name"]);
    $extension = pathinfo($uploadFileName, PATHINFO_EXTENSION);

    if ($extension !== 'xls' && $extension !== 'xlsx') {
        echo "Invalid file type. Please upload a .xls or .xlsx file.";
        exit;
    }

    $project = SLVerification::checkProjectCode($uploadFileName, true);

    if (!$project || empty($project['id'])) {
        echo "Invalid file name. Please upload a file with a valid project code.";
        exit;
    }

    $saveFileName = generateSLSaveFileName($project, $extension);

    if (file_exists("excel-files/" . $saveFileName)) {
        $saveFileName = generateSLSaveFileName($project, $extension, true);
    }

    if (file_exists("excel-files/" . $saveFileName)) {
        echo "File already exists. Please rename the file and try again.";
        exit;
    }

    move_uploaded_file($_FILES["file"]["tmp_name"], "excel-files/" . $saveFileName);
    chmod("excel-files/" . $saveFileName, 0755);

    $fileInfo = urlencode($saveFileName);
    $uploadedFileInfo = urlencode($uploadFileName);
    header("Location: componentSelector.php?excelFileName={$fileInfo}&uploadedFileName={$uploadedFileInfo}");
    exit();
}

$maintenance = false;

include('../includes/doctype.php');
include('../includes/header.php');
include('../includes/menu.php');
?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h2>Subject List Uploader</h2>

            <?php if (!$maintenance || $User['username'] === 'krio') { ?>
                <form action="" method="post" enctype="multipart/form-data">
                    <label for="file">Select A File</label>
                    <input type="file" name="file" id="file"/>
                    <br/>
                    <input type="submit" value="Upload" name="submit" class="button2"/>
                </form>
            <?php } else {
                echo "SL importer is currently being updated.";
            } ?>

            <br/><br/>Latest SL Template: <a href="../info/24Example.xls">Download</a>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>