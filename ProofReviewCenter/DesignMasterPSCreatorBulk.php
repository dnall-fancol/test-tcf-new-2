<?php
require_once('../login/loginChecker.php');
require_once('../includes/class.DocumentTypes.php');
require_once('../includes/class.Document.php');

$documentTypesT = new DocumentTypes();
$documentType = null;
$document_type_id = 1;

if (!empty($_GET['document_type_id'])) {
    $document_type_id = (int)$_GET['document_type_id'];
}

if ($document_type_id) {
    $documentType = $documentTypesT->fetchById($document_type_id);
}

if (!$documentType) {
    throw new Exception('Unable to locate document type.');
}

$dmLogger = Document::getDMLogger($User->username);
Document::writeDMLogger($dmLogger, "Loaded DM Creator {$User->username}");
Document::closeDMLogger($dmLogger);
?>
    <!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
            "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
    <html xmlns="http://www.w3.org/1999/xhtml">
    <head>
        <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
        <title>TCF :: <?php echo $documentType->name; ?> Bulk Proofset Creator</title>
        <script src="../ProofReviewCenter/js/jquery-1.4.2.min.js"></script>
        <script type="text/javascript" src="../script/json2.js"></script>
        <link rel="stylesheet" type="text/css" media="all" href="../css/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../ObjectManagementTools/ui/styles.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="../Dashboard/DashStyle.css"/>
        <link rel="stylesheet" type="text/css" media="all" href="css/dmstyle.css"/>
        <script src="js/jquery-1.4.2.min.js"></script>
        <style type="text/css">
            h4 {
                margin-bottom: 20px;
            }
        </style>
    </head>
<body>
<div id="contatiner">
<?php include('../includes/header.php'); ?>
<?php include('../includes/menu.php'); ?>
    <div id="content">
        <div id="main_content" class="fullwidth">
            <div>
                <h4>Create <?php echo $documentType->name; ?> Proofsets</h4>

                <form id="uploadForm" action="_dm_upload_helper.php" method="post" enctype="multipart/form-data">
                    <div>
                        <input type="file" name="Filedata[]" multiple="multiple"/>
                    </div>

                    <input type="hidden" name="document_type_id" value="<?php echo $documentType->id; ?>">
                    <input type="hidden" name="document_form_loaded_at" value="<?php echo date('Y-m-d H:i:s'); ?>">

                    <div style="margin-top: 35px;">
                        <input type="submit" id="submitButton" name="submit" value="Upload"/>
                    </div>
                </form>

                <script type="text/javascript">
                    document.getElementById('uploadForm').addEventListener('submit', function () {
                        document.getElementById('submitButton').disabled = true
                        document.getElementById('submitButton').value = 'Uploading...'
                    })
                </script>
            </div>
        </div>
    </div>
<?php include('../includes/footer.php'); ?>