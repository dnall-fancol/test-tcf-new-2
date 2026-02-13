<?php
exit();
require_once('../login/loginChecker.php');
require_once('../includes/class.Projects.php');

if(!isset($_GET['projectId']) || empty($_GET['projectId'])) die('No projectId provided.');

$projectsTable = new Projects();
$project = $projectsTable->fetchById(intval($_GET['projectId']));
if(!$project) die('Project not found.');
$contentDocs = $project->getAllContentDocuments();
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Project Content Documents</title>
    <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
    <script type="text/javascript" src="../script/json2.js"></script>
    <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="ui/styles.css"/>
    <link rel="stylesheet" type="text/css" media="all" href="../Dashboard/DashStyle.css"/>

    <link href="../script/uploadify/uploadify.css" type="text/css" rel="stylesheet" />
    <script type="text/javascript" src="../script/uploadify/swfobject.js"></script>
    <script type="text/javascript" src="../script/uploadify/jquery.uploadify.v2.1.4.min.js"></script>

    <style type="text/css">
        h5 {
            text-transform: none;
            margin: 0px;
            padding: 0px 0px 10px 0px;
            display: inline;
            float: left;
        }
        #uploadify_wrap {
            float: right;
            display: inline;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
<div id="contatiner">
    <?php include('../includes/header.php'); ?>
    <?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <h5>
                Project Content Documents - <?php echo $project->code; ?>
            </h5>
            <div id='uploadify_wrap'>
                <input type='file' id='file_upload' />
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>File</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                foreach($contentDocs as $contentDoc) {
                    echo "<tr>";
                    echo "<td>{$contentDoc->getCreatedDisplay()}</td>";
                    echo "<td>{$contentDoc->findParentRow('Users')->getFirstInitialLastName()}</td>";
                    echo "<td><a target='_blank' href='{$contentDoc->getFileDownloadHREF()}'>{$contentDoc->name_uploaded}</a></td>";
                    echo "</tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
<script type="text/javascript">
    $(document).ready(function() {
        $('#file_upload').uploadify({
            'uploader'  : '../script/uploadify/uploadify.swf',
            'script'    : '_projectContentDocumentUploader.php',
            'cancelImg' : '../script/uploadify/cancel.png',
            'auto'      : true,
            'onComplete'  : function(event, ID, fileObj, response, data) {
                var contDoc = {};
                contDoc.project_id = <?php echo $project->id; ?>;
                contDoc.name_uploaded = fileObj.name;
                contDoc.name_saved = response;
                contDoc.created_by_user_id = <?php echo $User->id; ?>;
                contDoc.addContentDocument = 1;
                $.ajax({
                    type: "POST",
                    url: "_projectContentDocumentHandler.php",
                    data: contDoc,
                    dataType: "json",
                    success: function(data) {
                        location.reload();
                    }
                });
            }
        });
    });
</script>
<?php include('../includes/footer.php'); ?>