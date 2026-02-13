<?php
require_once('../login/loginChecker.php');
require_once("../includes/class.ParallelsInspectionParser.php");

$uploaded = false;
$imported = false;
$errors = array();
$parser = null;

if(isset($_FILES) && isset($_FILES['uploadedfile'])) {
    $uploaded = true;
    $target_path = '../UploadedFiles/ParallelInspections/';
    $uploadedFileName = basename($_FILES['uploadedfile']['name']);
    $exp = explode('.', $uploadedFileName);
    $ext = array_pop($exp);
    $last = array_pop($exp);
    $last .= '_'.rand(1,1000).strtotime('now');
    $exp[] = $last;
    $exp[] = $ext;
    $newFileName = implode('.', $exp);
    $target_path = $target_path . $newFileName;

    if(pathinfo($_FILES['uploadedfile']['name'], PATHINFO_EXTENSION) !== 'xlsx') {
        die('File format not supported.');
    }

    if(move_uploaded_file($_FILES['uploadedfile']['tmp_name'], $target_path)) {
        $parser = new ParallelsInspectionParser($target_path, $User);
        if($parser->hasErrors()) {
            $errors = $parser->getErrors();
        }
    } else{
        die('Problem saving file.');
    }
} else if(isset($_POST['filePath']) && !empty($_POST['filePath'])) {
    $parser = new ParallelsInspectionParser($_POST['filePath'], $User);
    if(!$parser->hasErrors()) {
        $parser->import();
        $imported = true;
    } else {
        throw new Exception('File has errors');
    }
}
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>TCF :: Parallels Inspection Uploader</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <style type="text/css">
            h6 { margin-bottom: 10px; }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <?php if($uploaded) { ?>
                <div style="margin-bottom: 20px;">
                    <?php if($errors && count($errors)) { ?>
                        <h6>Errors</h6>
                        <ul>
                            <?php foreach($errors as $error) {
                                echo "<li>{$error}</li>";
                            } ?>
                        </ul>
                    <?php } else {
                        echo "<h6>New Inspections</h6>";
                        echo "<table><thead><tr><th>Parallel</th><th>Card</th><th>Serial</th><th>Status</th><th>Note</th></tr></thead><tbody>";
                        foreach($parser->getData() as $data)
                        {
                            foreach($data['inspections'] as $rowInspection)
                            {
                                echo "<tr>";

                                echo "<td>{$data['_parallel_type']->name}</td>";
                                echo "<td>{$data['project_code']} - {$data['_parallel_card']->fetchCard()->topps_card_id} - {$data['card_number']}</td>";
                                echo "<td>{$rowInspection['parallel_card_number']}</td>";

                                if($rowInspection['num_approved'])
                                    echo "<td>Approved</td>";
                                else
                                    echo "<td>Rejected</td>";

                                echo "<td>";
                                foreach($rowInspection['rejection_reasons_notes'] as $note_)
                                {
                                   echo $note_['note'];
                                }
                                echo "</td>";

                                echo "</tr>";
                            }
                        }
                        echo "</tbody></table>";

                        echo '<form method="post" action="">';
                        echo '<input type="hidden" name="filePath" value="'.$parser->getFilePath().'"/>';
                        echo '<input type="submit" value="Add Inspections" />';
                        echo '</form>';
                    } ?>
                </div>
            <?php } else if($imported) { ?>
                <div>
                    <h6>File has been imported</h6>
                </div>
            <?php } ?>
            <div>
                <form enctype="multipart/form-data" method="post" action="">
                    <label for="uploadedfile">Select A File</label>
                    <input name="uploadedfile" type="file" />
                    <br/>
                    <br/>
                    <input type="submit" value="Upload" />
                </form>
            </div>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>